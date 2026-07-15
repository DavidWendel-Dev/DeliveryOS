<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\TotpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function __construct(private readonly TotpService $totp)
    {
    }

    public function showLogin()
    {
        if (session('superadmin_user_id') && session('superadmin_2fa_ok')) {
            return redirect()->route('superadmin.dashboard');
        }
        return view('superadmin.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $key = 'superadmin-login:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['email' => 'Muitas tentativas. Tente novamente em alguns minutos.'])->withInput();
        }

        $user = DB::table('users')
            ->where('email', $data['email'])
            ->where('role', 'super_admin')
            ->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($key, 60);
            return back()->withErrors(['email' => 'Credenciais inválidas.'])->withInput(['email' => $data['email']]);
        }

        RateLimiter::clear($key);
        session()->regenerate();
        session([
            'superadmin_user_id' => $user->id,
            'superadmin_2fa_ok' => false,
        ]);

        // Se ainda não configurou 2FA, força setup
        if (empty($user->two_factor_confirmed_at)) {
            return redirect()->route('superadmin.2fa.setup');
        }

        return redirect()->route('superadmin.2fa.challenge');
    }

    public function showSetup(Request $request)
    {
        $userId = session('superadmin_user_id');
        if (!$userId) return redirect()->route('superadmin.login');

        $user = DB::table('users')->where('id', $userId)->first();

        // Gera secret novo se ainda não existe
        $secret = session('superadmin_2fa_setup_secret');
        if (!$secret || !empty($user->two_factor_confirmed_at)) {
            $secret = $this->totp->generateSecret();
            session(['superadmin_2fa_setup_secret' => $secret]);
        }

        $otpUrl = $this->totp->otpauthUrl($secret, $user->email, 'DeliveryOS');
        $qrUrl = $this->totp->qrCodeUrl($otpUrl);

        return view('superadmin.two-factor-setup', compact('secret', 'otpUrl', 'qrUrl'));
    }

    public function confirmSetup(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'regex:/^\d{6}$/'],
        ]);

        $userId = session('superadmin_user_id');
        $secret = session('superadmin_2fa_setup_secret');

        if (!$userId || !$secret) {
            return redirect()->route('superadmin.login')->with('error', 'Sessão expirada.');
        }

        if (!$this->totp->verify($secret, $data['code'])) {
            return back()->withErrors(['code' => 'Código inválido. Verifique o horário do seu telefone.']);
        }

        $recoveryCodes = $this->totp->generateRecoveryCodes();

        DB::table('users')->where('id', $userId)->update([
            'two_factor_secret' => encrypt($secret),
            'two_factor_recovery_codes' => encrypt(json_encode($recoveryCodes)),
            'two_factor_confirmed_at' => now(),
            'updated_at' => now(),
        ]);

        session()->forget('superadmin_2fa_setup_secret');
        session(['superadmin_2fa_ok' => true, 'superadmin_recovery_codes_flash' => $recoveryCodes]);

        $this->log($userId, '2fa_configured');
        $this->stampLogin($userId, $request);

        return redirect()->route('superadmin.dashboard');
    }

    public function showChallenge(Request $request)
    {
        $userId = session('superadmin_user_id');
        if (!$userId) return redirect()->route('superadmin.login');
        return view('superadmin.two-factor-challenge');
    }

    public function verifyChallenge(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string'],
        ]);

        $userId = session('superadmin_user_id');
        if (!$userId) return redirect()->route('superadmin.login');

        $user = DB::table('users')->where('id', $userId)->first();
        $secret = decrypt($user->two_factor_secret);

        $code = preg_replace('/\s+/', '', $data['code']);

        // 1) Tenta como código TOTP
        if (preg_match('/^\d{6}$/', $code) && $this->totp->verify($secret, $code)) {
            session(['superadmin_2fa_ok' => true]);
            $this->stampLogin($userId, $request);
            $this->log($userId, 'login');
            return redirect()->route('superadmin.dashboard');
        }

        // 2) Tenta como código de recuperação
        $recovery = json_decode(decrypt($user->two_factor_recovery_codes), true) ?: [];
        $upper = strtoupper($code);
        $index = array_search($upper, $recovery, true);
        if ($index !== false) {
            unset($recovery[$index]);
            DB::table('users')->where('id', $userId)->update([
                'two_factor_recovery_codes' => encrypt(json_encode(array_values($recovery))),
            ]);
            session(['superadmin_2fa_ok' => true]);
            $this->stampLogin($userId, $request);
            $this->log($userId, 'login_recovery_code');
            return redirect()->route('superadmin.dashboard');
        }

        return back()->withErrors(['code' => 'Código inválido.']);
    }

    public function logout(Request $request)
    {
        $userId = session('superadmin_user_id');
        if ($userId) $this->log($userId, 'logout');

        session()->forget(['superadmin_user_id', 'superadmin_2fa_ok', 'superadmin_2fa_setup_secret']);
        Auth::guard('web')->logout();
        session()->invalidate();
        session()->regenerateToken();

        return redirect()->route('superadmin.login');
    }

    // ─────── Helpers ───────

    private function log(int $userId, string $action, array $meta = []): void
    {
        DB::table('super_admin_activity_log')->insert([
            'super_admin_id' => $userId,
            'action' => $action,
            'meta' => empty($meta) ? null : json_encode($meta),
            'ip' => request()->ip(),
            'user_agent' => Str::limit(request()->userAgent() ?? '', 500),
            'created_at' => now(),
        ]);
    }

    private function stampLogin(int $userId, Request $request): void
    {
        DB::table('users')->where('id', $userId)->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);
    }
}

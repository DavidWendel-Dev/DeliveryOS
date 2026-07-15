<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\TotpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ConfigController extends Controller
{
    public function __construct(private readonly TotpService $totp)
    {
    }

    public function index()
    {
        $user = DB::table('users')->where('id', session('superadmin_user_id'))->first();
        $recoveryCodes = null;
        try {
            if ($user->two_factor_recovery_codes) {
                $recoveryCodes = json_decode(decrypt($user->two_factor_recovery_codes), true);
            }
        } catch (\Throwable $e) {
            $recoveryCodes = null;
        }
        return view('superadmin.config.index', compact('user', 'recoveryCodes'));
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = DB::table('users')->where('id', session('superadmin_user_id'))->first();

        if (!Hash::check($data['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Senha atual incorreta.']);
        }

        DB::table('users')->where('id', $user->id)->update([
            'password' => Hash::make($data['new_password']),
            'updated_at' => now(),
        ]);

        $this->log('password_changed');
        return back()->with('success', 'Senha atualizada.');
    }

    public function regenerateRecoveryCodes()
    {
        $codes = $this->totp->generateRecoveryCodes();

        DB::table('users')->where('id', session('superadmin_user_id'))->update([
            'two_factor_recovery_codes' => encrypt(json_encode($codes)),
            'updated_at' => now(),
        ]);

        $this->log('recovery_codes_regenerated');
        return back()->with('recovery_codes', $codes);
    }

    private function log(string $action): void
    {
        DB::table('super_admin_activity_log')->insert([
            'super_admin_id' => session('superadmin_user_id'),
            'action' => $action,
            'ip' => request()->ip(),
            'user_agent' => Str::limit(request()->userAgent() ?? '', 500),
            'created_at' => now(),
        ]);
    }
}

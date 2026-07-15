<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $userId = session('superadmin_user_id');

        if (!$userId) {
            return redirect()->route('superadmin.login');
        }

        $user = DB::table('users')->where('id', $userId)->where('role', 'super_admin')->first();
        if (!$user) {
            session()->forget(['superadmin_user_id', 'superadmin_2fa_ok']);
            return redirect()->route('superadmin.login')->with('error', 'Sessão inválida.');
        }

        // 2FA obrigatória: sem confirmação, força setup
        if (empty($user->two_factor_confirmed_at) && !$request->routeIs('superadmin.2fa.*')) {
            return redirect()->route('superadmin.2fa.setup');
        }

        // 2FA confirmada mas ainda não desafiada nesta sessão
        if (!empty($user->two_factor_confirmed_at) && !session('superadmin_2fa_ok') && !$request->routeIs('superadmin.2fa.*') && !$request->routeIs('superadmin.logout')) {
            return redirect()->route('superadmin.2fa.challenge');
        }

        // Autentica no guard web para poder usar Auth::user() e políticas normais
        if (!Auth::check() || Auth::id() !== (int) $user->id) {
            Auth::loginUsingId((int) $user->id);
        }

        // Expõe o usuário para as views
        view()->share('superAdminUser', $user);

        return $next($request);
    }
}

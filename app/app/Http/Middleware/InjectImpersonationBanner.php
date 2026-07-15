<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class InjectImpersonationBanner
{
    public function handle(Request $request, Closure $next): Response
    {
        if (session('impersonated_by_super_admin_id')) {
            $superAdmin = DB::table('users')->where('id', session('impersonated_by_super_admin_id'))->first();
            view()->share('impersonation', [
                'active' => true,
                'super_admin_name' => $superAdmin?->name,
                'target_user_id' => Auth::id(),
                'target_user_name' => Auth::user()?->name,
            ]);
        }

        return $next($request);
    }
}

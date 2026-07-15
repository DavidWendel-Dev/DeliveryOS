<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UsuarioController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $role = $request->query('role', 'all');

        $query = DB::table('users')->select('id', 'name', 'email', 'role', 'restaurant_slug', 'last_login_at', 'created_at');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('restaurant_slug', 'like', "%{$search}%");
            });
        }

        if (in_array($role, ['super_admin', 'restaurant_owner', 'restaurant_staff', 'customer', 'driver'], true)) {
            $query->where('role', $role);
        }

        $users = $query->orderByDesc('created_at')->paginate(25)->withQueryString();

        return view('superadmin.usuarios.index', compact('users', 'search', 'role'));
    }

    public function resetPassword(int $id, Request $request)
    {
        $user = DB::table('users')->where('id', $id)->first();
        abort_unless($user, 404);

        $newPassword = Str::random(12);
        DB::table('users')->where('id', $id)->update([
            'password' => Hash::make($newPassword),
            'updated_at' => now(),
        ]);

        $this->log('reset_password', 'user', (string) $id);

        return back()->with('success', "Senha resetada para: {$newPassword}");
    }

    private function log(string $action, ?string $type = null, ?string $id = null): void
    {
        DB::table('super_admin_activity_log')->insert([
            'super_admin_id' => session('superadmin_user_id'),
            'action' => $action,
            'target_type' => $type,
            'target_id' => $id,
            'ip' => request()->ip(),
            'user_agent' => Str::limit(request()->userAgent() ?? '', 500),
            'created_at' => now(),
        ]);
    }
}

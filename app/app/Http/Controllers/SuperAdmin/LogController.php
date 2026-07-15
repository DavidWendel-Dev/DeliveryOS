<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LogController extends Controller
{
    public function index(Request $request)
    {
        $action = $request->query('action', 'all');
        $adminId = $request->query('admin_id', 'all');

        $query = DB::table('super_admin_activity_log')
            ->leftJoin('users', 'super_admin_activity_log.super_admin_id', '=', 'users.id')
            ->select('super_admin_activity_log.*', 'users.name as admin_name', 'users.email as admin_email');

        if ($action !== 'all') {
            $query->where('super_admin_activity_log.action', $action);
        }

        if ($adminId !== 'all' && is_numeric($adminId)) {
            $query->where('super_admin_activity_log.super_admin_id', $adminId);
        }

        $logs = $query->orderByDesc('super_admin_activity_log.created_at')->paginate(40)->withQueryString();

        $actions = DB::table('super_admin_activity_log')->select('action')->distinct()->orderBy('action')->pluck('action');
        $admins = DB::table('users')->where('role', 'super_admin')->select('id', 'name', 'email')->get();

        return view('superadmin.logs.index', compact('logs', 'actions', 'admins', 'action', 'adminId'));
    }
}

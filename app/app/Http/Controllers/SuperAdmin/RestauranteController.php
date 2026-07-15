<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RestauranteController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $status = $request->query('status', 'all');

        $query = DB::table('restaurants')->select('*');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($status === 'active') {
            $query->where('status', 'ativo');
        } elseif ($status === 'paused') {
            $query->where('status', '!=', 'ativo');
        }

        $restaurants = $query->orderByDesc('created_at')->paginate(20)->withQueryString();

        // Adiciona stats por restaurante
        $slugs = collect($restaurants->items())->pluck('slug')->all();
        $stats = DB::table('orders')
            ->selectRaw("restaurant_slug, COUNT(*) as orders_count, COALESCE(SUM(CASE WHEN status IN ('novo','preparo','saiu','entregue') THEN total ELSE 0 END), 0) as revenue")
            ->whereIn('restaurant_slug', $slugs)
            ->groupBy('restaurant_slug')
            ->get()
            ->keyBy('restaurant_slug');

        foreach ($restaurants as $r) {
            $s = $stats[$r->slug] ?? null;
            $r->orders_count = $s?->orders_count ?? 0;
            $r->revenue = (float) ($s?->revenue ?? 0);
        }

        return view('superadmin.restaurantes.index', compact('restaurants', 'search', 'status'));
    }

    public function show(string $slug)
    {
        $restaurant = DB::table('restaurants')->where('slug', $slug)->first();
        abort_unless($restaurant, 404);

        $owner = DB::table('users')->where('restaurant_slug', $slug)->where('role', 'restaurant_owner')->first();
        $staff = DB::table('users')->where('restaurant_slug', $slug)->where('role', 'restaurant_staff')->get();

        $paidStatuses = ['novo', 'preparo', 'saiu', 'entregue'];
        $ordersTotal = (int) DB::table('orders')->where('restaurant_slug', $slug)->where('status', '!=', 'aguardando_pagamento')->count();
        $revenueTotal = (float) DB::table('orders')->where('restaurant_slug', $slug)->whereIn('status', $paidStatuses)->sum('total');
        $customersCount = (int) DB::table('customers')->where('restaurant_slug', $slug)->count();
        $productsCount = (int) DB::table('products')->where('restaurant_slug', $slug)->count();

        $recentOrders = DB::table('orders')
            ->where('restaurant_slug', $slug)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        return view('superadmin.restaurantes.show', compact(
            'restaurant', 'owner', 'staff',
            'ordersTotal', 'revenueTotal', 'customersCount', 'productsCount',
            'recentOrders'
        ));
    }

    public function pause(string $slug, Request $request)
    {
        DB::table('restaurants')->where('slug', $slug)->update(['status' => 'pausado', 'accepting_orders' => false, 'updated_at' => now()]);
        $this->log('restaurant_paused', 'restaurant', $slug);
        return back()->with('success', 'Loja pausada.');
    }

    public function activate(string $slug, Request $request)
    {
        DB::table('restaurants')->where('slug', $slug)->update(['status' => 'ativo', 'accepting_orders' => true, 'updated_at' => now()]);
        $this->log('restaurant_activated', 'restaurant', $slug);
        return back()->with('success', 'Loja reativada.');
    }

    public function impersonate(string $slug, Request $request)
    {
        $owner = DB::table('users')->where('restaurant_slug', $slug)->where('role', 'restaurant_owner')->first();
        abort_unless($owner, 404, 'Dono não encontrado para este restaurante.');

        $superAdminId = session('superadmin_user_id');
        $this->log('impersonate_start', 'user', (string) $owner->id, ['restaurant_slug' => $slug]);

        // Faz login como dono no guard web (mantém o superadmin_user_id na sessão)
        Auth::guard('web')->loginUsingId($owner->id);
        session([
            'impersonated_by_super_admin_id' => $superAdminId,
            'impersonated_restaurant_slug' => $slug,
        ]);

        return redirect("/admin/{$slug}");
    }

    public function leaveImpersonation(Request $request)
    {
        $superAdminId = session('impersonated_by_super_admin_id');
        $targetUserId = Auth::id();

        if ($superAdminId) {
            DB::table('super_admin_activity_log')->insert([
                'super_admin_id' => $superAdminId,
                'action' => 'impersonate_end',
                'target_type' => 'user',
                'target_id' => (string) $targetUserId,
                'ip' => $request->ip(),
                'user_agent' => Str::limit($request->userAgent() ?? '', 500),
                'created_at' => now(),
            ]);
        }

        Auth::guard('web')->logout();
        session()->forget(['impersonated_by_super_admin_id', 'impersonated_restaurant_slug']);

        return redirect()->route('superadmin.restaurantes.index');
    }

    private function log(string $action, ?string $type = null, ?string $id = null, array $meta = []): void
    {
        DB::table('super_admin_activity_log')->insert([
            'super_admin_id' => session('superadmin_user_id'),
            'action' => $action,
            'target_type' => $type,
            'target_id' => $id,
            'meta' => empty($meta) ? null : json_encode($meta),
            'ip' => request()->ip(),
            'user_agent' => Str::limit(request()->userAgent() ?? '', 500),
            'created_at' => now(),
        ]);
    }
}

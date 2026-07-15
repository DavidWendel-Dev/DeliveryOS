<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $today = today();
        $monthStart = $today->copy()->startOfMonth();
        $sevenDaysAgo = $today->copy()->subDays(6);
        $thirtyDaysAgo = $today->copy()->subDays(29);

        $paidStatuses = ['novo', 'preparo', 'saiu', 'entregue'];

        $revenueToday = (float) DB::table('orders')
            ->whereIn('status', $paidStatuses)
            ->whereDate('created_at', $today)
            ->sum('total');

        $revenueMonth = (float) DB::table('orders')
            ->whereIn('status', $paidStatuses)
            ->where('created_at', '>=', $monthStart)
            ->sum('total');

        $ordersToday = (int) DB::table('orders')
            ->where('status', '!=', 'aguardando_pagamento')
            ->whereDate('created_at', $today)
            ->count();

        $ordersMonth = (int) DB::table('orders')
            ->where('status', '!=', 'aguardando_pagamento')
            ->where('created_at', '>=', $monthStart)
            ->count();

        $restaurantsTotal = (int) DB::table('restaurants')->count();
        $restaurantsActive = (int) DB::table('restaurants')->where('status', 'ativo')->count();
        $restaurantsPaused = $restaurantsTotal - $restaurantsActive;
        $restaurantsNew7d = (int) DB::table('restaurants')
            ->where('created_at', '>=', $sevenDaysAgo)
            ->count();

        $totalUsers = (int) DB::table('users')->count();
        $totalCustomers = (int) DB::table('customers')->count();

        // Top 5 por faturamento no mês
        $topRestaurants = DB::table('orders')
            ->selectRaw('restaurant_slug, COUNT(*) as orders_count, SUM(total) as revenue')
            ->whereIn('status', $paidStatuses)
            ->where('created_at', '>=', $monthStart)
            ->groupBy('restaurant_slug')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get()
            ->map(function ($row) {
                $r = DB::table('restaurants')->where('slug', $row->restaurant_slug)->first();
                return (object) [
                    'slug' => $row->restaurant_slug,
                    'name' => $r->name ?? $row->restaurant_slug,
                    'orders' => (int) $row->orders_count,
                    'revenue' => (float) $row->revenue,
                ];
            });

        // Pedidos por dia (últimos 30 dias)
        $rawDaily = DB::table('orders')
            ->selectRaw("DATE(created_at) as d, COUNT(*) as qty, SUM(total) as revenue")
            ->whereIn('status', $paidStatuses)
            ->where('created_at', '>=', $thirtyDaysAgo)
            ->groupBy('d')
            ->pluck('qty', 'd')
            ->toArray();

        $rawRevenue = DB::table('orders')
            ->selectRaw("DATE(created_at) as d, SUM(total) as revenue")
            ->whereIn('status', $paidStatuses)
            ->where('created_at', '>=', $thirtyDaysAgo)
            ->groupBy('d')
            ->pluck('revenue', 'd')
            ->toArray();

        $dailyOrders = [];
        $dailyRevenue = [];
        $dailyLabels = [];
        for ($i = 29; $i >= 0; $i--) {
            $d = $today->copy()->subDays($i)->toDateString();
            $dailyLabels[] = Carbon::parse($d)->format('d/m');
            $dailyOrders[] = (int) ($rawDaily[$d] ?? 0);
            $dailyRevenue[] = (float) ($rawRevenue[$d] ?? 0);
        }

        // Últimas atividades
        $recentActivity = DB::table('super_admin_activity_log')
            ->leftJoin('users', 'super_admin_activity_log.super_admin_id', '=', 'users.id')
            ->select('super_admin_activity_log.*', 'users.name as admin_name')
            ->orderByDesc('super_admin_activity_log.created_at')
            ->limit(15)
            ->get();

        // Novos restaurantes últimos 7 dias
        $latestRestaurants = DB::table('restaurants')
            ->select('slug', 'name', 'created_at', 'status')
            ->orderByDesc('created_at')
            ->limit(8)
            ->get();

        return view('superadmin.dashboard', compact(
            'revenueToday', 'revenueMonth',
            'ordersToday', 'ordersMonth',
            'restaurantsTotal', 'restaurantsActive', 'restaurantsPaused', 'restaurantsNew7d',
            'totalUsers', 'totalCustomers',
            'topRestaurants',
            'dailyOrders', 'dailyRevenue', 'dailyLabels',
            'recentActivity', 'latestRestaurants'
        ));
    }
}

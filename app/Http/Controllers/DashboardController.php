<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Ingredient;
use App\Models\Order;
use App\Services\AnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request, AnalyticsService $analytics)
    {
        $activeStatuses = ['pending', 'confirmed', 'prepping', 'quality_check', 'ready'];
        $today = now()->toDateString();
        $data = [
            'activeOrders' => Order::whereIn('status', $activeStatuses)->count(),
            'criticalIngredients' => Ingredient::whereColumn('stock_qty', '<', 'min_stock')->count(),
            'futurePortions' => DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->where('orders.event_date', '>=', now()->toDateString())
                ->where('orders.event_date', '<=', now()->addDays(7)->toDateString())
                ->where('orders.status', '!=', 'cancelled')
                ->sum('order_items.quantity'),
            'customerCount' => Customer::count(),
            'activeScheduledOrders' => Order::with(['customer', 'items.menuItem'])->withSum('payments', 'amount')
                ->whereIn('status', $activeStatuses)
                ->orderByRaw('CASE WHEN event_date >= ? THEN 0 ELSE 1 END', [$today])
                ->orderByRaw('CASE WHEN event_date >= ? THEN event_date END ASC', [$today])
                ->orderByRaw('CASE WHEN event_date < ? THEN event_date END DESC', [$today])
                ->orderBy('event_time')
                ->limit(7)
                ->get(),
            'kpi' => $analytics->getKpiSummary(),
            'trend' => $analytics->getRevenueAndProfitTrend(14),
            'statusBreakdown' => $analytics->getOrderStatusBreakdown(),
            'capacityAlerts' => $analytics->getCapacityBottlenecks(7),
            'criticalItems' => $analytics->getCriticalIngredients()->take(8),
            'needsProcessing' => Order::whereIn('status', ['confirmed', 'prepping'])->count(),
        ];

        return view('dashboard', $data);
    }
}

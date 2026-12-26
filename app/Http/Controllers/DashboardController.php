<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Ingredient;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $activeStatuses = ['pending', 'confirmed', 'prepping', 'quality_check', 'ready'];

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
            'upcomingOrders' => Order::with(['customer', 'items.menuItem'])
                ->whereIn('status', $activeStatuses)
                ->where('event_date', '>=', now()->toDateString())
                ->orderBy('event_date')
                ->orderBy('event_time')
                ->limit(5)
                ->get(),
            'capacityAlerts' => DB::table('orders')
                ->join('order_items', 'orders.id', '=', 'order_items.order_id')
                ->select('orders.event_date', DB::raw('SUM(order_items.quantity) as total_portions'))
                ->where('orders.event_date', '>=', now()->toDateString())
                ->where('orders.status', '!=', 'cancelled')
                ->groupBy('orders.event_date')
                ->havingRaw('SUM(order_items.quantity) > ?', [config('dapurflow.daily_capacity_portions')])
                ->orderBy('orders.event_date')
                ->get(),
        ];

        return view('dashboard', $data);
    }
}

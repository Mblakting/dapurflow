<?php

namespace App\Http\Controllers;

use App\Http\Requests\Orders\PreviewBomRequest;
use App\Http\Requests\Orders\StoreOrderRequest;
use App\Models\Customer;
use App\Models\MenuItem;
use App\Models\Order;
use App\Services\BomCalculatorService;
use App\Services\OrderService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(private BomCalculatorService $bomCalculator, private OrderService $orderService) {}

    public function index(Request $request)
    {
        $orders = Order::with('customer')->withCount('items')
            ->when($request->filled('search'), fn ($q) => $q->where('order_code', 'like', '%'.$request->search.'%')->orWhereHas('customer', fn ($c) => $c->where('name', 'like', '%'.$request->search.'%')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('event_date', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('event_date', '<=', $request->to))
            ->latest('event_date')->paginate(15)->withQueryString();

        return view('orders.index', compact('orders'));
    }

    public function create()
    {
        $customers = Customer::orderBy('name')->get(['id', 'name', 'phone']);
        $menus = MenuItem::where('is_active', true)->with('recipeIngredients')->orderBy('name')->get(['id', 'code', 'name', 'selling_price', 'min_order_qty', 'category']);

        return view('orders.create', compact('customers', 'menus'));
    }

    public function store(StoreOrderRequest $request)
    {
        $order = $this->orderService->createOrder($request->validated(), $request->user());

        return redirect()->route('orders.show', $order)->with('success', 'Pesanan '.$order->order_code.' berhasil dibuat.');
    }

    public function show(Order $order)
    {
        $order->load(['customer', 'items.menuItem.recipeIngredients.ingredient']);
        $materials = $this->bomCalculator->explodeItems($order->items->map(fn ($i) => ['menu_item_id' => $i->menu_item_id, 'quantity' => $i->quantity])->all());

        return view('orders.show', compact('order', 'materials'));
    }

    public function previewBom(PreviewBomRequest $request)
    {
        $data = $request->validated();
        $menus = MenuItem::whereIn('id', collect($data['items'])->pluck('menu_item_id'))->get()->keyBy('id');
        $totalAmount = '0.00';
        $totalHpp = '0.00';
        $itemsSummary = [];
        foreach ($data['items'] as $item) {
            $menu = $menus->get((int) $item['menu_item_id']);
            if (! $menu) {
                continue;
            }
            $qty = (int) $item['quantity'];
            $hpp = $this->bomCalculator->calculateMenuHpp($menu);
            $subtotal = bcmul((string) $menu->selling_price, (string) $qty, 2);
            $hppSubtotal = bcmul($hpp, (string) $qty, 2);
            $totalAmount = bcadd($totalAmount, $subtotal, 2);
            $totalHpp = bcadd($totalHpp, $hppSubtotal, 2);
            $itemsSummary[] = ['name' => $menu->name, 'quantity' => $qty, 'subtotal' => number_format((float) $subtotal, 2, '.', '')];
        }
        $payload = [
            'items_summary' => $itemsSummary,
            'capacity' => $this->bomCalculator->checkDailyCapacity($data['event_date'], collect($data['items'])->sum('quantity')),
            'materials' => $this->bomCalculator->explodeItems($data['items']),
        ];
        if ($request->user()->role === 'admin') {
            $payload['total_amount'] = number_format((float) $totalAmount, 2, '.', '');
            $payload['total_hpp'] = number_format((float) $totalHpp, 2, '.', '');
            $payload['margin_pct'] = $totalAmount === '0.00' ? '0.00' : bcmul(bcdiv(bcsub($totalAmount,$totalHpp,6),$totalAmount,6),'100',2);
        }

        return response()->json($payload);
    }
}

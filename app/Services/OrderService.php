<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(private BomCalculatorService $bomCalculator) {}

    public function createOrder(array $validated, User $actor): Order
    {
        return DB::transaction(function () use ($validated, $actor) {
            $menuIds = collect($validated['items'])->pluck('menu_item_id')->unique();
            $menus = MenuItem::whereIn('id', $menuIds)->with('recipeIngredients.ingredient')->lockForUpdate()->get()->keyBy('id');

            foreach ($validated['items'] as $item) {
                $menu = $menus->get((int) $item['menu_item_id']);
                if (! $menu || ! $menu->is_active) {
                    throw ValidationException::withMessages(['items' => 'Salah satu menu tidak aktif atau tidak ditemukan.']);
                }
                if ((int) $item['quantity'] < $menu->min_order_qty) {
                    throw ValidationException::withMessages(['items' => 'Porsi '.$menu->name.' minimal '.$menu->min_order_qty.'.']);
                }
            }

            $totalAmount = '0.00';
            $totalHpp = '0.00';
            $orderCode = $this->generateOrderCode();
            $trackingToken = Str::random(40);

            while (Order::where('tracking_token', $trackingToken)->exists()) {
                $trackingToken = Str::random(40);
            }

            $order = Order::create([
                'order_code' => $orderCode,
                'tracking_token' => $trackingToken,
                'customer_id' => $validated['customer_id'],
                'user_id' => $actor->id,
                'event_date' => $validated['event_date'],
                'event_time' => $validated['event_time'] ?? null,
                'delivery_address' => $validated['delivery_address'] ?? null,
                'status' => 'pending',
                'total_amount' => '0.00',
                'total_hpp' => '0.00',
                'stock_deducted_at' => null,
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($validated['items'] as $item) {
                $menu = $menus->get((int) $item['menu_item_id']);
                $quantity = (int) $item['quantity'];
                $unitPrice = (string) $menu->selling_price;
                $unitHpp = $this->bomCalculator->calculateMenuHpp($menu);
                $subtotal = bcmul($unitPrice, (string) $quantity, 2);
                $subtotalHpp = bcmul($unitHpp, (string) $quantity, 2);

                $order->items()->create([
                    'menu_item_id' => $menu->id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'unit_hpp' => $unitHpp,
                    'subtotal' => $subtotal,
                    'subtotal_hpp' => $subtotalHpp,
                ]);

                $totalAmount = bcadd($totalAmount, $subtotal, 2);
                $totalHpp = bcadd($totalHpp, $subtotalHpp, 2);
            }

            $order->update(['total_amount' => $totalAmount, 'total_hpp' => $totalHpp]);

            AuditLog::create([
                'user_id' => $actor->id,
                'action' => 'order.created',
                'entity_type' => 'order',
                'entity_id' => $order->id,
                'meta' => ['order_code' => $order->order_code],
                'ip_address' => request()->ip(),
                'created_at' => now(),
            ]);

            return $order->fresh(['customer', 'items.menuItem']);
        });
    }

    private function generateOrderCode(): string
    {
        $prefix = 'DF-'.now()->format('Ym').'-';

        do {
            $latest = Order::where('order_code', 'like', $prefix.'%')
                ->lockForUpdate()
                ->orderByDesc('order_code')
                ->value('order_code');
            $number = $latest ? ((int) substr($latest, -4) + 1) : 1;
            $code = $prefix.str_pad((string) $number, 4, '0', STR_PAD_LEFT);
        } while (Order::where('order_code', $code)->exists());

        return $code;
    }
}

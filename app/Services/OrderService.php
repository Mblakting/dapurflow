<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidOrderTransitionException;
use App\Models\AuditLog;
use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\StockMovement;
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

    public function transitionStatus(Order $order, string $targetStatus, User $actor, ?string $note = null): Order
    {
        return DB::transaction(function () use ($order, $targetStatus, $actor, $note) {
            // Lock the order while enforcing the configured state-machine transition.
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $allowed = config("dapurflow.order_transitions.{$locked->status}", []);
            if (! in_array($targetStatus, $allowed, true)) {
                throw new InvalidOrderTransitionException($locked->status, $targetStatus);
            }

            $stockDeducted = false;

            // The locked order and transaction make this stock deduction a one-time atomic operation.
            if ($targetStatus === 'prepping' && $locked->stock_deducted_at === null) {
                $requirements = [];
                $items = $locked->items()->with('menuItem.recipeIngredients')->get();
                foreach ($items as $item) {
                    foreach ($item->menuItem->recipeIngredients as $recipe) {
                        $id = $recipe->ingredient_id;
                        $requirements[$id] = bcadd(
                            (string) ($requirements[$id] ?? '0'),
                            bcmul((string) $item->quantity, (string) $recipe->qty_per_portion, 6),
                            6
                        );
                    }
                }

                $ids = array_keys($requirements);
                $ingredients = Ingredient::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $deficits = [];
                foreach ($requirements as $id => $required) {
                    $ingredient = $ingredients->get($id);
                    $available = (string) ($ingredient?->stock_qty ?? '0');
                    if (bccomp($available, $required, 3) < 0) {
                        $deficit = bcsub($required, $available, 3);
                        $deficits[] = [
                            'ingredient_id' => (int) $id,
                            'code' => $ingredient?->code ?? '',
                            'name' => $ingredient?->name ?? 'Bahan tidak ditemukan',
                            'unit' => $ingredient?->unit ?? '',
                            'required' => number_format((float) $required, 3, '.', ''),
                            'available' => number_format((float) $available, 3, '.', ''),
                            'deficit' => number_format((float) $deficit, 3, '.', ''),
                        ];
                    }
                }
                if ($deficits !== []) {
                    throw new InsufficientStockException($deficits);
                }

                foreach ($requirements as $id => $required) {
                    $ingredient = $ingredients->get($id);
                    $balance = bcsub((string) $ingredient->stock_qty, $required, 3);
                    $ingredient->update(['stock_qty' => $balance]);
                    StockMovement::create([
                        'ingredient_id' => $ingredient->id,
                        'order_id' => $locked->id,
                        'user_id' => $actor->id,
                        'movement_type' => 'out_order',
                        'quantity' => number_format((float) $required, 3, '.', ''),
                        'balance_after' => $balance,
                        'note' => 'Pemotongan stok masuk produksi',
                    ]);
                }
                $locked->stock_deducted_at = now();
                $stockDeducted = true;
            }

            if ($targetStatus === 'cancelled' && $locked->stock_deducted_at !== null) {
                $outMovements = StockMovement::where('order_id', $locked->id)
                    ->where('movement_type', 'out_order')
                    ->orderBy('ingredient_id')
                    ->get();
                $ids = $outMovements->pluck('ingredient_id')->unique()->sort()->values()->all();
                $ingredients = Ingredient::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

                // Pengembalian dari baris gerak stok lama menjaga stok tidak berubah bila resep telah diedit.
                foreach ($outMovements as $movement) {
                    $ingredient = $ingredients->get($movement->ingredient_id);
                    $balance = bcadd((string) $ingredient->stock_qty, (string) $movement->quantity, 3);
                    $ingredient->update(['stock_qty' => $balance]);
                    StockMovement::create([
                        'ingredient_id' => $ingredient->id,
                        'order_id' => $locked->id,
                        'user_id' => $actor->id,
                        'movement_type' => 'return_cancel',
                        'quantity' => (string) $movement->quantity,
                        'balance_after' => $balance,
                        'note' => 'Pengembalian stok karena pesanan dibatalkan',
                    ]);
                }
                $locked->stock_deducted_at = null;
                $stockDeducted = false;
            }

            $from = $locked->status;
            $locked->status = $targetStatus;
            $locked->save();

            AuditLog::create([
                'user_id' => $actor->id,
                'action' => 'order.status_changed',
                'entity_type' => 'order',
                'entity_id' => $locked->id,
                'meta' => ['from' => $from, 'to' => $targetStatus, 'note' => $note, 'stock_deducted' => $stockDeducted],
                'ip_address' => request()->ip(),
                'created_at' => now(),
            ]);

            return $locked->fresh(['customer', 'items.menuItem', 'payments']);
        });
    }

    public function recordPayment(Order $order, array $validated, User $actor): Payment
    {
        return DB::transaction(function () use ($order, $validated, $actor) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'cancelled') {
                throw ValidationException::withMessages(['amount' => 'Pesanan dibatalkan tidak dapat menerima pembayaran.']);
            }

            $amount = number_format((float) $validated['amount'], 2, '.', '');
            $paidSum = $locked->payments()->sum('amount');
            $remaining = bcsub((string) $locked->total_amount, number_format((float) $paidSum, 2, '.', ''), 2);

            if (bccomp($amount, '0.00', 2) <= 0) {
                throw ValidationException::withMessages(['amount' => 'Nominal pembayaran harus lebih dari nol.']);
            }
            if (bccomp($amount, $remaining, 2) > 0) {
                throw ValidationException::withMessages(['amount' => 'Nominal pembayaran melebihi sisa tagihan sebesar Rp '.number_format((float) $remaining, 0, ',', '.')]);
            }

            $payment = $locked->payments()->create([
                'user_id' => $actor->id,
                'amount' => $amount,
                'method' => $validated['method'],
                'paid_at' => $validated['paid_at'] ?? now(),
                'reference_note' => $validated['reference_note'] ?? null,
            ]);

            AuditLog::create([
                'user_id' => $actor->id,
                'action' => 'payment.recorded',
                'entity_type' => 'order',
                'entity_id' => $locked->id,
                'meta' => ['amount' => $amount, 'method' => $validated['method']],
                'ip_address' => request()->ip(),
                'created_at' => now(),
            ]);

            return $payment;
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

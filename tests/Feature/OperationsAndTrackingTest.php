<?php

namespace Tests\Feature;

use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidOrderTransitionException;
use App\Models\Customer;
use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\RecipeIngredient;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OperationsAndTrackingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::create(['name' => 'Admin Operasi', 'email' => 'admin.ops@test', 'password' => Hash::make('password'), 'role' => 'admin']);
        $this->operator = User::create(['name' => 'Operator Operasi', 'email' => 'operator.ops@test', 'password' => Hash::make('password'), 'role' => 'operator']);
    }

    private function makeOrder(int $quantity = 10, float $sellingPrice = 25000, float $unitHpp = 2000): Order
    {
        $customer = Customer::create(['name' => 'Budi Santoso', 'phone' => '081234567890', 'address' => 'Klaten', 'customer_type' => 'personal']);

        return Order::create([
            'order_code' => 'DF-TEST-0001',
            'tracking_token' => Str::random(40),
            'customer_id' => $customer->id,
            'user_id' => $this->admin->id,
            'event_date' => now()->addDay()->toDateString(),
            'event_time' => '10:00',
            'status' => 'pending',
            'total_amount' => $sellingPrice * $quantity,
            'total_hpp' => $unitHpp * $quantity,
        ]);
    }

    private function addMenuItem(Order $order, Ingredient $ingredient, float $qtyPerPortion = 1, int $quantity = 10): void
    {
        $menu = MenuItem::create([
            'code' => 'MENU-'.uniqid(),
            'name' => 'Menu Uji',
            'category' => 'nasi_kotak',
            'selling_price' => 25000,
            'min_order_qty' => 1,
            'prep_lead_hours' => 24,
            'is_active' => true,
        ]);
        RecipeIngredient::create(['menu_item_id' => $menu->id, 'ingredient_id' => $ingredient->id, 'qty_per_portion' => $qtyPerPortion]);
        $order->items()->create([
            'menu_item_id' => $menu->id,
            'quantity' => $quantity,
            'unit_price' => 25000,
            'unit_hpp' => $qtyPerPortion * (float) $ingredient->unit_cost,
            'subtotal' => 25000 * $quantity,
            'subtotal_hpp' => $qtyPerPortion * (float) $ingredient->unit_cost * $quantity,
        ]);
    }

    public function test_valid_transition_chain_is_logged(): void
    {
        $order = $this->makeOrder();
        $service = app(OrderService::class);
        $sequence = ['confirmed', 'prepping', 'quality_check', 'ready', 'delivered'];
        foreach ($sequence as $target) {
            $order = $service->transitionStatus($order, $target, $this->operator);
        }
        $this->assertSame('delivered', $order->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.status_changed', 'entity_id' => $order->id]);
    }

    public function test_invalid_and_terminal_transitions_are_rejected(): void
    {
        $order = $this->makeOrder();
        $service = app(OrderService::class);
        try {
            $service->transitionStatus($order, 'ready', $this->operator);
            $this->fail('Transisi lompat tahap harus ditolak.');
        } catch (InvalidOrderTransitionException) {
            $this->assertSame('pending', $order->fresh()->status);
        }
        $order->update(['status' => 'delivered']);
        try {
            $service->transitionStatus($order, 'cancelled', $this->operator);
            $this->fail('Status terminal harus ditolak.');
        } catch (InvalidOrderTransitionException) {
            $this->assertSame('delivered', $order->fresh()->status);
        }
    }

    public function test_prepping_deducts_aggregate_stock_once(): void
    {
        $ingredient = Ingredient::create(['code' => 'BERAS', 'name' => 'Beras', 'unit' => 'kg', 'stock_qty' => 100, 'min_stock' => 10, 'unit_cost' => 15000]);
        $order = $this->makeOrder(10);
        $this->addMenuItem($order, $ingredient, 0.15, 10);
        $service = app(OrderService::class);
        $order = $service->transitionStatus($order, 'confirmed', $this->operator);
        $order = $service->transitionStatus($order, 'prepping', $this->operator);
        $this->assertSame('98.500', number_format((float) $ingredient->fresh()->stock_qty, 3, '.', ''));
        $this->assertNotNull($order->stock_deducted_at);
        $this->assertDatabaseHas('stock_movements', ['order_id' => $order->id, 'movement_type' => 'out_order']);
        $order = $service->transitionStatus($order, 'quality_check', $this->operator);
        $this->assertSame('98.500', number_format((float) $ingredient->fresh()->stock_qty, 3, '.', ''));
    }

    public function test_prepping_insufficient_stock_rolls_back_and_reports_deficits(): void
    {
        $ingredient = Ingredient::create(['code' => 'BERAS', 'name' => 'Beras', 'unit' => 'kg', 'stock_qty' => 1, 'min_stock' => 0, 'unit_cost' => 15000]);
        $order = $this->makeOrder(10);
        $this->addMenuItem($order, $ingredient, 0.15, 10);
        $order = app(OrderService::class)->transitionStatus($order, 'confirmed', $this->operator);
        try {
            app(OrderService::class)->transitionStatus($order, 'prepping', $this->operator);
            $this->fail('Stok kurang harus ditolak.');
        } catch (InsufficientStockException $exception) {
            $this->assertNotEmpty($exception->deficits);
        }
        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertNull($order->fresh()->stock_deducted_at);
        $this->assertSame('1.000', number_format((float) $ingredient->fresh()->stock_qty, 3, '.', ''));
    }

    public function test_cancel_prepping_returns_original_out_movement_and_confirmed_does_not(): void
    {
        $ingredient = Ingredient::create(['code' => 'BERAS', 'name' => 'Beras', 'unit' => 'kg', 'stock_qty' => 100, 'min_stock' => 10, 'unit_cost' => 15000]);
        $order = $this->makeOrder(10);
        $this->addMenuItem($order, $ingredient, 0.20, 10);
        $service = app(OrderService::class);
        $order = $service->transitionStatus($order, 'confirmed', $this->operator);
        $order = $service->transitionStatus($order, 'prepping', $this->operator);
        $order->items->first()->menuItem->update(['name' => 'Nama Resep Diubah']);
        $order = $service->transitionStatus($order, 'cancelled', $this->operator);
        $this->assertSame('100.000', number_format((float) $ingredient->fresh()->stock_qty, 3, '.', ''));
        $this->assertNull($order->stock_deducted_at);
        $this->assertDatabaseHas('stock_movements', ['order_id' => $order->id, 'movement_type' => 'return_cancel']);
    }

    public function test_payment_partial_full_and_rejections(): void
    {
        $order = $this->makeOrder(10, 25000);
        $service = app(OrderService::class);
        $service->recordPayment($order, ['amount' => 100000, 'method' => 'transfer', 'reference_note' => 'DP'], $this->admin);
        $this->assertSame('partial', $order->fresh()->paymentStatus());
        $service->recordPayment($order, ['amount' => 150000, 'method' => 'qris'], $this->admin);
        $this->assertSame('paid', $order->fresh()->paymentStatus());
        try {
            $service->recordPayment($order, ['amount' => 1, 'method' => 'cash'], $this->admin);
            $this->fail('Overpay harus ditolak.');
        } catch (ValidationException) {
        }
        $order->update(['status' => 'cancelled']);
        try {
            $service->recordPayment($order, ['amount' => 1000, 'method' => 'cash'], $this->admin);
            $this->fail('Pesanan dibatalkan tidak boleh dibayar.');
        } catch (ValidationException) {
        }
    }

    public function test_public_tracking_masks_private_data_and_rejects_bad_token(): void
    {
        $order = $this->makeOrder();
        $this->addMenuItem($order, Ingredient::create(['code' => 'BRS', 'name' => 'Beras', 'unit' => 'kg', 'stock_qty' => 100, 'min_stock' => 10, 'unit_cost' => 15000]), 0.1, 10);
        $response = $this->get('/track/'.$order->tracking_token);
        $response->assertOk()->assertSee($order->order_code)->assertSee('0812****890')->assertDontSee('total_hpp')->assertDontSee('unit_hpp')->assertDontSee('notes');
        $this->get('/track/pendek')->assertNotFound();
    }

    public function test_qr_is_data_uri_and_audit_log_is_role_protected(): void
    {
        $order = $this->makeOrder();
        $this->addMenuItem($order, Ingredient::create(['code' => 'BRS', 'name' => 'Beras', 'unit' => 'kg', 'stock_qty' => 100, 'min_stock' => 10, 'unit_cost' => 15000]), 0.1, 10);
        $showHtml = $this->actingAs($this->admin)->get('/orders/'.$order->id)->getContent();
        $labelHtml = $this->actingAs($this->admin)->get('/orders/'.$order->id.'/label')->getContent();
        foreach ([$showHtml, $labelHtml] as $html) {
            $this->assertSame(1, preg_match('/<img src="(data:image\/svg\+xml;base64,[^"]+)"/', $html, $matches));
            $svg = base64_decode(substr($matches[1], strlen('data:image/svg+xml;base64,')), true);
            $this->assertNotFalse($svg);
            $this->assertStringContainsString('<svg', $svg);
            $this->assertStringNotContainsString('data:image/svg+xml;base64,', $svg);
            $this->assertStringNotContainsString('{!!', $html);
        }
        $this->actingAs($this->operator)->get('/audit-logs')->assertForbidden();
        $this->actingAs($this->admin)->get('/audit-logs')->assertOk();
    }
}

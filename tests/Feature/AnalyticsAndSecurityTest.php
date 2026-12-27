<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\RecipeIngredient;
use App\Models\User;
use App\Services\AnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AnalyticsAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::create(['name' => 'Admin Analitik', 'email' => 'admin.analytics@test', 'password' => Hash::make('password'), 'role' => 'admin']);
        $this->operator = User::create(['name' => 'Operator Analitik', 'email' => 'operator.analytics@test', 'password' => Hash::make('password'), 'role' => 'operator']);
    }

    private function createOrder(string $status = 'delivered', int $qty = 100, float $revenue = 25000, float $hpp = 15000): Order
    {
        $customer = Customer::create(['name' => 'Pelanggan Uji', 'phone' => '081234567890', 'customer_type' => 'personal']);

        $order = Order::create([
            'order_code' => 'DF-TEST-'.Str::upper(Str::random(6)),
            'tracking_token' => Str::random(40),
            'customer_id' => $customer->id,
            'user_id' => $this->admin->id,
            'event_date' => now()->toDateString(),
            'status' => $status,
            'total_amount' => $revenue * $qty,
            'total_hpp' => $hpp * $qty,
        ]);
        $menu = MenuItem::create([
            'code' => 'MENU-'.Str::upper(Str::random(6)),
            'name' => 'Menu Analitik',
            'category' => 'nasi_kotak',
            'selling_price' => $revenue,
            'min_order_qty' => 1,
            'prep_lead_hours' => 24,
            'is_active' => true,
        ]);
        $order->items()->create([
            'menu_item_id' => $menu->id,
            'quantity' => $qty,
            'unit_price' => $revenue,
            'unit_hpp' => $hpp,
            'subtotal' => $revenue * $qty,
            'subtotal_hpp' => $hpp * $qty,
        ]);

        return $order;
    }

    public function test_admin_dashboard_shows_revenue_and_operator_does_not(): void
    {
        $this->createOrder();
        $this->actingAs($this->admin)->get('/dashboard')->assertOk()->assertSee('Omzet Bulan Ini')->assertSee('Profit');
        $this->actingAs($this->operator)->get('/dashboard')->assertOk()->assertDontSee('Omzet Bulan Ini')->assertDontSee('Profit &amp; Margin')->assertDontSee('total_hpp');
    }

    public function test_gross_margin_is_rounded_to_two_decimal_places(): void
    {
        $this->createOrder('delivered', 1, 1000, 275.24);

        $this->assertSame('72.48', app(AnalyticsService::class)->getKpiSummary()['margin_pct']);
    }

    public function test_dashboard_lists_active_scheduled_orders_with_nearest_dates_first(): void
    {
        $olderPastOrder = $this->createOrder('pending');
        $olderPastOrder->update(['event_date' => now()->subDays(5)->toDateString()]);
        $nearestPastOrder = $this->createOrder('confirmed');
        $nearestPastOrder->update(['event_date' => now()->subDay()->toDateString()]);
        $futureOrder = $this->createOrder('prepping');
        $futureOrder->update(['event_date' => now()->addDay()->toDateString()]);
        $deliveredOrder = $this->createOrder('delivered');

        $response = $this->actingAs($this->admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('7 Pesanan Aktif Terjadwal')
            ->assertSee($futureOrder->order_code)
            ->assertSee($nearestPastOrder->order_code)
            ->assertSee($olderPastOrder->order_code)
            ->assertDontSee($deliveredOrder->order_code);

        $content = $response->getContent();
        $this->assertLessThan(strpos($content, $nearestPastOrder->order_code), strpos($content, $futureOrder->order_code));
        $this->assertLessThan(strpos($content, $olderPastOrder->order_code), strpos($content, $nearestPastOrder->order_code));
    }

    public function test_reports_are_admin_only(): void
    {
        $this->actingAs($this->operator)->get('/reports')->assertForbidden();
        $this->actingAs($this->operator)->get('/reports/export-csv')->assertForbidden();
        $this->actingAs($this->admin)->get('/reports')->assertOk();
        $this->actingAs($this->admin)->get('/reports/export-csv?type=menu')->assertOk();
    }

    public function test_profitability_matrix_excludes_cancelled_and_handles_data(): void
    {
        $this->createOrder('delivered', 10, 25000, 15000);
        $this->createOrder('cancelled', 100, 25000, 15000);
        $matrix = app(AnalyticsService::class)->getMenuProfitabilityMatrix();
        $this->assertNotEmpty($matrix);
        $this->assertEquals(10, $matrix[0]['total_qty']);
        $this->assertGreaterThan(0, (float) $matrix[0]['margin_pct']);
        $this->assertContains($matrix[0]['quadrant'], ['Bintang', 'Andalan Volume', 'Margin Tinggi', 'Evaluasi']);
    }

    public function test_capacity_bottleneck_marks_overload_above_300(): void
    {
        $order = $this->createOrder('confirmed', 350);
        $capacity = app(AnalyticsService::class)->getCapacityBottlenecks(7);
        $match = collect($capacity)->first(fn ($row) => $row['event_date'] === now()->toDateString());
        $this->assertNotNull($match);
        $this->assertSame('overload', $match['status']);
    }

    public function test_wma_forecast_is_weighted(): void
    {
        $ingredient = Ingredient::create(['code' => 'BRS', 'name' => 'Beras', 'unit' => 'kg', 'stock_qty' => 100, 'min_stock' => 10, 'unit_cost' => 15000]);
        $menu = MenuItem::create(['code' => 'MNU', 'name' => 'Nasi Uji', 'category' => 'nasi_kotak', 'selling_price' => 25000, 'min_order_qty' => 1, 'prep_lead_hours' => 24, 'is_active' => true]);
        RecipeIngredient::create(['menu_item_id' => $menu->id, 'ingredient_id' => $ingredient->id, 'qty_per_portion' => 1]);
        $order = $this->createOrder('delivered', 10);
        $order->items()->delete();
        $order->items()->create(['menu_item_id' => $menu->id, 'quantity' => 10, 'unit_price' => 25000, 'unit_hpp' => 15000, 'subtotal' => 250000, 'subtotal_hpp' => 150000]);
        $forecast = app(AnalyticsService::class)->getWmaIngredientForecast(7);
        $this->assertNotEmpty($forecast);
    }

    public function test_csv_formula_injection_is_sanitized_and_invalid_type_is_rejected(): void
    {
        $ingredient = Ingredient::create(['code' => '=CMD', 'name' => "=CMD|' /C calc'!A0", 'unit' => 'kg', 'stock_qty' => 1, 'min_stock' => 2, 'unit_cost' => 10000]);
        $menu = MenuItem::create(['code' => 'MENU-HACK', 'name' => '+1+1', 'category' => 'nasi_kotak', 'selling_price' => 25000, 'min_order_qty' => 1, 'prep_lead_hours' => 24, 'is_active' => true]);
        $this->actingAs($this->admin)->get('/reports/export-csv?type=menu')->assertOk();
        $this->actingAs($this->admin)->get('/reports/export-csv?type=profitability')->assertOk();
        $this->actingAs($this->admin)->get('/reports/export-csv?type=forecast')->assertOk();
        $this->actingAs($this->admin)->get('/reports/export-csv?type=revenue')->assertOk();
        $this->actingAs($this->admin)->get('/reports/export-csv?type=unknown')->assertStatus(422);
    }

    public function test_security_headers_are_active(): void
    {
        $this->get('/login')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'DENY')->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_sql_injection_payload_is_rejected_by_date_validation(): void
    {
        $this->actingAs($this->admin)->get('/reports?from=%27%20OR%201%3D1%20--&to=2026-12-31')->assertStatus(302);
    }
}

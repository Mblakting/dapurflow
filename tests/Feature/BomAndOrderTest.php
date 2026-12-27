<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Models\RecipeIngredient;
use App\Models\User;
use App\Services\BomCalculatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BomAndOrderTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@bom.test', 'password' => Hash::make('password'), 'role' => 'admin']);
        $this->operator = User::create(['name' => 'Operator', 'email' => 'operator@bom.test', 'password' => Hash::make('password'), 'role' => 'operator']);
    }

    public function test_bom_calculator_computes_hpp_and_material_aggregation(): void
    {
        $rice = Ingredient::create(['code' => 'BRS', 'name' => 'Beras', 'unit' => 'kg', 'stock_qty' => 5, 'min_stock' => 1, 'unit_cost' => 15000]);
        $menu = MenuItem::create(['code' => 'NAS', 'name' => 'Nasi', 'category' => 'nasi_kotak', 'selling_price' => 25000, 'min_order_qty' => 10, 'prep_lead_hours' => 24, 'is_active' => true]);
        RecipeIngredient::create(['menu_item_id' => $menu->id, 'ingredient_id' => $rice->id, 'qty_per_portion' => 0.15]);

        $bom = app(BomCalculatorService::class);
        $this->assertSame('2250.00', $bom->calculateMenuHpp($menu));
        $materials = $bom->explodeItems([['menu_item_id' => $menu->id, 'quantity' => 100]]);
        $this->assertSame('15.000', $materials[0]['required_qty']);
    }

    public function test_order_create_and_menu_item_alias_routes_are_available_by_role(): void
    {
        $this->actingAs($this->admin)->get('/orders/create')->assertOk();
        $this->actingAs($this->admin)->get('/menu-items')->assertOk();
        $this->actingAs($this->admin)->get('/menu-items/create')->assertOk();
        $this->actingAs($this->operator)->get('/menu-items')->assertOk();
        $this->actingAs($this->operator)->get('/menu-items/create')->assertForbidden();
    }

    public function test_order_creation_ignores_client_price_injection_and_saves_snapshots(): void
    {
        $rice = Ingredient::create(['code' => 'BRS', 'name' => 'Beras', 'unit' => 'kg', 'stock_qty' => 100, 'min_stock' => 10, 'unit_cost' => 15000]);
        $menu = MenuItem::create(['code' => 'NAS', 'name' => 'Nasi', 'category' => 'nasi_kotak', 'selling_price' => 25000, 'min_order_qty' => 10, 'prep_lead_hours' => 24, 'is_active' => true]);
        RecipeIngredient::create(['menu_item_id' => $menu->id, 'ingredient_id' => $rice->id, 'qty_per_portion' => 0.15]);
        $customer = Customer::create(['name' => 'Uji', 'phone' => '0812', 'address' => 'Klaten', 'customer_type' => 'personal']);

        $response = $this->actingAs($this->admin)->post('/orders', [
            'customer_id' => $customer->id,
            'event_date' => now()->addDay()->toDateString(),
            'event_time' => '10:00',
            'items' => [['menu_item_id' => $menu->id, 'quantity' => 20]],
            'unit_price' => 1,
            'total_amount' => 1,
        ]);

        $response->assertRedirect();
        $order = $menu->orderItems()->first()->order;
        $this->assertSame('25000.00', (string) $order->items->first()->unit_price);
        $this->assertSame('2250.00', (string) $order->items->first()->unit_hpp);
        $this->assertSame('500000.00', (string) $order->total_amount);
    }

    public function test_duplicate_recipe_ingredient_is_rejected(): void
    {
        $ingredient = Ingredient::create(['code' => 'BRS', 'name' => 'Beras', 'unit' => 'kg', 'stock_qty' => 100, 'min_stock' => 10, 'unit_cost' => 15000]);
        $response = $this->actingAs($this->admin)->post('/menus', [
            'code' => 'NAS', 'name' => 'Nasi', 'category' => 'nasi_kotak', 'selling_price' => 25000, 'min_order_qty' => 10, 'prep_lead_hours' => 24,
            'recipes' => [
                ['ingredient_id' => $ingredient->id, 'qty_per_portion' => 0.15],
                ['ingredient_id' => $ingredient->id, 'qty_per_portion' => 0.10],
            ],
        ]);
        $response->assertSessionHasErrors();
    }

    public function test_operator_is_blocked_from_admin_mutations_and_preview_hides_hpp(): void
    {
        $ingredient = Ingredient::create(['code' => 'BRS', 'name' => 'Beras', 'unit' => 'kg', 'stock_qty' => 100, 'min_stock' => 10, 'unit_cost' => 15000]);
        $menu = MenuItem::create(['code' => 'NAS', 'name' => 'Nasi', 'category' => 'nasi_kotak', 'selling_price' => 25000, 'min_order_qty' => 10, 'prep_lead_hours' => 24, 'is_active' => true]);
        RecipeIngredient::create(['menu_item_id' => $menu->id, 'ingredient_id' => $ingredient->id, 'qty_per_portion' => 0.15]);

        $this->actingAs($this->operator)->get('/menus/create')->assertForbidden();
        $this->actingAs($this->operator)->get('/ingredients/create')->assertForbidden();
        $response = $this->actingAs($this->operator)->postJson('/orders/preview-bom', [
            'event_date' => now()->addDay()->toDateString(),
            'items' => [['menu_item_id' => $menu->id, 'quantity' => 10]],
        ]);
        $response->assertOk()->assertJsonMissing(['total_hpp'])->assertJsonMissing(['margin_pct'])->assertJsonMissing(['total_amount']);
    }

    public function test_deleting_used_ingredient_is_rejected_without_deleting_data(): void
    {
        $ingredient = Ingredient::create(['code' => 'BRS', 'name' => 'Beras', 'unit' => 'kg', 'stock_qty' => 100, 'min_stock' => 10, 'unit_cost' => 15000]);
        $menu = MenuItem::create(['code' => 'NAS', 'name' => 'Nasi', 'category' => 'nasi_kotak', 'selling_price' => 25000, 'min_order_qty' => 10, 'prep_lead_hours' => 24, 'is_active' => true]);
        RecipeIngredient::create(['menu_item_id' => $menu->id, 'ingredient_id' => $ingredient->id, 'qty_per_portion' => 0.15]);

        $this->actingAs($this->admin)->delete('/ingredients/'.$ingredient->id)
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('ingredients', ['id' => $ingredient->id]);
    }

    public function test_large_preview_reports_capacity_and_material_deficit(): void
    {
        $ingredient = Ingredient::create(['code' => 'BRS', 'name' => 'Beras', 'unit' => 'kg', 'stock_qty' => 5, 'min_stock' => 1, 'unit_cost' => 15000]);
        $menu = MenuItem::create(['code' => 'NAS', 'name' => 'Nasi', 'category' => 'nasi_kotak', 'selling_price' => 25000, 'min_order_qty' => 10, 'prep_lead_hours' => 24, 'is_active' => true]);
        RecipeIngredient::create(['menu_item_id' => $menu->id, 'ingredient_id' => $ingredient->id, 'qty_per_portion' => 0.15]);

        $response = $this->actingAs($this->operator)->postJson('/orders/preview-bom', [
            'event_date' => now()->addDay()->toDateString(),
            'items' => [['menu_item_id' => $menu->id, 'quantity' => 150]],
        ]);

        $response->assertOk();
        $this->assertEquals(150, $response->json('capacity.projected_portions'));
        $this->assertGreaterThan(0, (float) $response->json('materials.0.deficit_qty'));
    }

    public function test_bom_preview_rounds_gross_margin_consistently(): void
    {
        $ingredient = Ingredient::create(['code' => 'AYM', 'name' => 'Ayam', 'unit' => 'kg', 'stock_qty' => 1000, 'min_stock' => 10, 'unit_cost' => 12517]);
        $menu = MenuItem::create(['code' => 'NAS', 'name' => 'Nasi Kotak', 'category' => 'nasi_kotak', 'selling_price' => 28000, 'min_order_qty' => 1, 'prep_lead_hours' => 24, 'is_active' => true]);
        RecipeIngredient::create(['menu_item_id' => $menu->id, 'ingredient_id' => $ingredient->id, 'qty_per_portion' => 1]);

        $response = $this->actingAs($this->admin)->postJson('/orders/preview-bom', [
            'event_date' => now()->addDay()->toDateString(),
            'items' => [['menu_item_id' => $menu->id, 'quantity' => 150]],
        ]);

        $response->assertOk()->assertJsonPath('margin_pct', '55.30');
        $this->assertSame('2322450.00', bcsub('4200000.00', '1877550.00', 2));
    }
}

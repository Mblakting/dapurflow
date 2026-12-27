<?php

namespace App\Http\Controllers;

use App\Http\Requests\Menus\StoreMenuItemRequest;
use App\Http\Requests\Menus\UpdateMenuItemRequest;
use App\Models\AuditLog;
use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Services\BomCalculatorService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MenuItemController extends Controller
{
    public function __construct(private BomCalculatorService $bomCalculator) {}

    public function index(Request $request)
    {
        $menus = MenuItem::query()->withCount('recipeIngredients')
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%'.$request->search.'%')->orWhere('code', 'like', '%'.$request->search.'%'))
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('menus.index', compact('menus'));
    }

    public function show(MenuItem $menuItem)
    {
        $menuItem->load('recipeIngredients.ingredient');
        $hpp = $this->bomCalculator->calculateMenuHpp($menuItem);
        $margin = bcsub((string) $menuItem->selling_price, $hpp, 2);
        $marginPct = (float) $menuItem->selling_price > 0 ? bcmul(bcdiv($margin, (string) $menuItem->selling_price, 6), '100', 2) : '0.00';

        return view('menus.show', compact('menuItem', 'hpp', 'margin', 'marginPct'));
    }

    public function create()
    {
        $ingredients = Ingredient::orderBy('name')->get(['id', 'code', 'name', 'unit', 'unit_cost']);

        return view('menus.form', compact('ingredients'));
    }

    public function store(StoreMenuItemRequest $request)
    {
        $menu = DB::transaction(function () use ($request) {
            $data = $request->validated();
            $menu = MenuItem::create([
                'code' => $data['code'], 'name' => $data['name'], 'category' => $data['category'],
                'selling_price' => $data['selling_price'], 'min_order_qty' => $data['min_order_qty'],
                'prep_lead_hours' => $data['prep_lead_hours'], 'is_active' => $request->boolean('is_active', true),
            ]);
            foreach ($data['recipes'] as $recipe) {
                $menu->recipeIngredients()->create(['ingredient_id' => $recipe['ingredient_id'], 'qty_per_portion' => $recipe['qty_per_portion']]);
            }
            AuditLog::create(['user_id' => $request->user()->id, 'action' => 'menu.created', 'entity_type' => 'menu_item', 'entity_id' => $menu->id, 'meta' => ['recipe_count' => count($data['recipes'])], 'ip_address' => $request->ip(), 'created_at' => now()]);

            return $menu;
        });

        return redirect()->route('menus.index')->with('success', 'Menu dan resep berhasil ditambahkan.');
    }

    public function edit(MenuItem $menuItem)
    {
        $menuItem->load('recipeIngredients');
        $ingredients = Ingredient::orderBy('name')->get(['id', 'code', 'name', 'unit', 'unit_cost']);

        return view('menus.form', compact('menuItem', 'ingredients'));
    }

    public function update(UpdateMenuItemRequest $request, MenuItem $menuItem)
    {
        DB::transaction(function () use ($request, $menuItem) {
            $data = $request->validated();
            $menuItem->update([
                'code' => $data['code'], 'name' => $data['name'], 'category' => $data['category'],
                'selling_price' => $data['selling_price'], 'min_order_qty' => $data['min_order_qty'],
                'prep_lead_hours' => $data['prep_lead_hours'], 'is_active' => $request->boolean('is_active', true),
            ]);
            $menuItem->recipeIngredients()->delete();
            foreach ($data['recipes'] as $recipe) {
                $menuItem->recipeIngredients()->create(['ingredient_id' => $recipe['ingredient_id'], 'qty_per_portion' => $recipe['qty_per_portion']]);
            }
            AuditLog::create(['user_id' => $request->user()->id, 'action' => 'menu.updated', 'entity_type' => 'menu_item', 'entity_id' => $menuItem->id, 'meta' => null, 'ip_address' => $request->ip(), 'created_at' => now()]);
        });

        return redirect()->route('menus.index')->with('success', 'Menu dan resep berhasil diperbarui.');
    }

    public function destroy(MenuItem $menuItem)
    {
        if ($menuItem->orderItems()->exists()) {
            $menuItem->update(['is_active' => false]);

            return back()->with('warning', 'Menu pernah digunakan pada pesanan. Menu dinonaktifkan agar riwayat tetap aman.');
        }
        try {
            $menuItem->delete();

            return back()->with('success', 'Menu berhasil dihapus.');
        } catch (QueryException) {
            $menuItem->update(['is_active' => false]);

            return back()->with('warning', 'Menu tidak dapat dihapus permanen dan telah dinonaktifkan.');
        }
    }
}

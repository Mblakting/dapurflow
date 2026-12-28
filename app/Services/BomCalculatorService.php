<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\MenuItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BomCalculatorService
{
    public function calculateMenuHpp(MenuItem $menu): string
    {
        $menu->loadMissing('recipeIngredients.ingredient');
        $hpp = '0.00';

        foreach ($menu->recipeIngredients as $recipe) {
            $ingredientCost = (string) $recipe->ingredient->unit_cost;
            $quantity = (string) $recipe->qty_per_portion;
            $hpp = bcadd($hpp, bcmul($ingredientCost, $quantity, 6), 6);
        }

        return number_format((float) $hpp, 2, '.', '');
    }

    public function explodeItems(array $items): array
    {
        $requirements = [];

        foreach ($items as $item) {
            $menu = MenuItem::with('recipeIngredients.ingredient')->find((int) $item['menu_item_id']);
            $quantity = max(0, (int) $item['quantity']);
            if (! $menu || $quantity === 0) {
                continue;
            }

            foreach ($menu->recipeIngredients as $recipe) {
                $ingredientId = $recipe->ingredient_id;
                $requirements[$ingredientId] = bcadd(
                    (string) ($requirements[$ingredientId] ?? '0'),
                    bcmul((string) $recipe->qty_per_portion, (string) $quantity, 6),
                    6
                );
            }
        }

        // Pending/confirmed orders without a stock deduction reserve inventory virtually.
        // Subtract those allocations and this preview from current stock to calculate any deficit.
        $allocated = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('menu_items', 'menu_items.id', '=', 'order_items.menu_item_id')
            ->join('recipe_ingredients', 'recipe_ingredients.menu_item_id', '=', 'menu_items.id')
            ->select('recipe_ingredients.ingredient_id')
            ->selectRaw('SUM(order_items.quantity * recipe_ingredients.qty_per_portion) as allocated_qty')
            ->whereIn('orders.status', ['pending', 'confirmed'])
            ->whereNull('orders.stock_deducted_at')
            ->groupBy('recipe_ingredients.ingredient_id')
            ->pluck('allocated_qty', 'ingredient_id');

        $result = [];
        $ingredientIds = array_keys($requirements);
        $ingredients = Ingredient::whereIn('id', $ingredientIds)->get()->keyBy('id');

        foreach ($requirements as $ingredientId => $requiredQty) {
            $ingredient = $ingredients->get($ingredientId);
            if (! $ingredient) {
                continue;
            }

            $virtualAllocated = (string) ($allocated[$ingredientId] ?? '0');
            $currentStock = (string) $ingredient->stock_qty;
            $availableAfter = bcsub(bcsub($currentStock, $requiredQty, 6), $virtualAllocated, 6);
            $deficit = (float) $availableAfter < 0 ? bcsub('0', $availableAfter, 6) : '0.000';
            $status = (float) $deficit > 0 ? 'defisit' : ((float) $currentStock < (float) $ingredient->min_stock ? 'menipis' : 'aman');
            $estimatedCost = bcmul($deficit, (string) $ingredient->unit_cost, 2);

            $result[] = [
                'ingredient_id' => $ingredient->id,
                'code' => $ingredient->code,
                'name' => $ingredient->name,
                'unit' => $ingredient->unit,
                'required_qty' => number_format((float) $requiredQty, 3, '.', ''),
                'current_stock' => number_format((float) $currentStock, 3, '.', ''),
                'virtual_allocated' => number_format((float) $virtualAllocated, 3, '.', ''),
                'available_after' => number_format((float) $availableAfter, 3, '.', ''),
                'deficit_qty' => number_format((float) $deficit, 3, '.', ''),
                'estimated_restock_cost' => number_format((float) $estimatedCost, 2, '.', ''),
                'status' => $status,
            ];
        }

        return $result;
    }

    public function checkDailyCapacity(string $eventDate, int $additionalPortions = 0): array
    {
        $current = (int) DB::table('orders')
            ->join('order_items', 'orders.id', '=', 'order_items.order_id')
            ->whereDate('orders.event_date', $eventDate)
            ->where('orders.status', '!=', 'cancelled')
            ->sum('order_items.quantity');

        $capacity = (int) config('dapurflow.daily_capacity_portions');
        $projected = $current + $additionalPortions;
        $utilization = $capacity > 0 ? round(($projected / $capacity) * 100, 1) : 0;
        $status = $projected > $capacity ? 'overload' : ($projected >= ($capacity * 0.8) ? 'padat' : 'aman');

        return [
            'current_portions' => $current,
            'projected_portions' => $projected,
            'capacity' => $capacity,
            'utilization_pct' => $utilization,
            'status' => $status,
        ];
    }

    public function calculateActiveDemandDeficits(): Collection
    {
        $activeItems = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('recipe_ingredients', 'recipe_ingredients.menu_item_id', '=', 'order_items.menu_item_id')
            ->select('recipe_ingredients.ingredient_id')
            ->selectRaw('SUM(order_items.quantity * recipe_ingredients.qty_per_portion) as required_qty')
            ->whereIn('orders.status', ['pending', 'confirmed'])
            ->whereNull('orders.stock_deducted_at')
            ->groupBy('recipe_ingredients.ingredient_id')
            ->get();

        $deficits = collect();
        foreach ($activeItems as $row) {
            $ingredient = Ingredient::find($row->ingredient_id);
            $deficit = bcsub((string) $row->required_qty, (string) $ingredient->stock_qty, 3);
            if ((float) $deficit > 0) {
                $deficits->push([
                    'ingredient_id' => $ingredient->id,
                    'code' => $ingredient->code,
                    'name' => $ingredient->name,
                    'unit' => $ingredient->unit,
                    'deficit_qty' => number_format((float) $deficit, 3, '.', ''),
                    'estimated_restock_cost' => number_format((float) bcmul($deficit, (string) $ingredient->unit_cost, 2), 2, '.', ''),
                ]);
            }
        }

        return $deficits;
    }
}

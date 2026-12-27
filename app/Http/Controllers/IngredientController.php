<?php

namespace App\Http\Controllers;

use App\Http\Requests\Ingredients\AdjustStockRequest;
use App\Http\Requests\Ingredients\StoreIngredientRequest;
use App\Http\Requests\Ingredients\UpdateIngredientRequest;
use App\Models\AuditLog;
use App\Models\Ingredient;
use App\Models\StockMovement;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class IngredientController extends Controller
{
    public function index(Request $request)
    {
        $ingredients = Ingredient::query()
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($x) => $x->where('code', 'like', '%'.$request->search.'%')->orWhere('name', 'like', '%'.$request->search.'%')))
            ->when($request->boolean('critical'), fn ($q) => $q->whereColumn('stock_qty', '<', 'min_stock'))
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('ingredients.index', compact('ingredients'));
    }

    public function show(Ingredient $ingredient)
    {
        $ingredient->loadCount('recipeIngredients');
        $movements = $ingredient->stockMovements()->latest()->paginate(15);

        return view('ingredients.show', compact('ingredient', 'movements'));
    }

    public function create()
    {
        return view('ingredients.form');
    }

    public function store(StoreIngredientRequest $request)
    {
        return DB::transaction(function () use ($request) {
            $ingredient = Ingredient::create($request->validated());
            StockMovement::create([
                'ingredient_id' => $ingredient->id, 'order_id' => null, 'user_id' => $request->user()->id,
                'movement_type' => 'in', 'quantity' => $ingredient->stock_qty, 'balance_after' => $ingredient->stock_qty,
                'note' => 'Stok awal bahan',
            ]);
            AuditLog::create(['user_id' => $request->user()->id, 'action' => 'ingredient.created', 'entity_type' => 'ingredient', 'entity_id' => $ingredient->id, 'meta' => ['code' => $ingredient->code], 'ip_address' => $request->ip(), 'created_at' => now()]);

            return redirect()->route('ingredients.index')->with('success', 'Bahan baku berhasil ditambahkan.');
        });
    }

    public function edit(Ingredient $ingredient)
    {
        return view('ingredients.form', compact('ingredient'));
    }

    public function update(UpdateIngredientRequest $request, Ingredient $ingredient)
    {
        $ingredient->update($request->validated());
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'ingredient.updated', 'entity_type' => 'ingredient', 'entity_id' => $ingredient->id, 'meta' => null, 'ip_address' => $request->ip(), 'created_at' => now()]);

        return redirect()->route('ingredients.index')->with('success', 'Bahan baku berhasil diperbarui.');
    }

    public function destroy(Ingredient $ingredient)
    {
        if ($ingredient->recipeIngredients()->exists() || $ingredient->stockMovements()->exists()) {
            return back()->with('error', 'Bahan tidak dapat dihapus karena masih digunakan dalam resep atau riwayat stok.');
        }
        try {
            $ingredient->delete();

            return back()->with('success', 'Bahan baku berhasil dihapus.');
        } catch (QueryException) {
            return back()->with('error', 'Bahan tidak dapat dihapus karena masih digunakan oleh data lain.');
        }
    }

    public function adjustStock(AdjustStockRequest $request, Ingredient $ingredient)
    {
        DB::transaction(function () use ($request, $ingredient) {
            $locked = Ingredient::whereKey($ingredient->id)->lockForUpdate()->first();
            $quantity = (string) $request->validated('quantity');
            $direction = $request->validated('direction');
            $newStock = $direction === 'masuk'
                ? bcadd((string) $locked->stock_qty, $quantity, 3)
                : bcsub((string) $locked->stock_qty, $quantity, 3);
            if ((float) $newStock < 0) {
                throw ValidationException::withMessages(['quantity' => 'Stok tidak boleh menjadi negatif.']);
            }
            $locked->update(['stock_qty' => $newStock]);
            StockMovement::create([
                'ingredient_id' => $locked->id, 'order_id' => null, 'user_id' => $request->user()->id,
                'movement_type' => $request->validated('movement_type'), 'quantity' => $direction === 'keluar' ? '-'.$quantity : $quantity,
                'balance_after' => $newStock, 'note' => $request->validated('note'),
            ]);
            AuditLog::create(['user_id' => $request->user()->id, 'action' => 'ingredient.stock_adjusted', 'entity_type' => 'ingredient', 'entity_id' => $locked->id, 'meta' => ['direction' => $direction, 'quantity' => $quantity], 'ip_address' => $request->ip(), 'created_at' => now()]);
        });

        return back()->with('success', 'Stok bahan berhasil disesuaikan.');
    }
}

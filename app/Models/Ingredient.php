<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ingredient extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'name', 'unit', 'stock_qty', 'min_stock', 'unit_cost'];

    protected function casts(): array
    {
        return ['stock_qty' => 'decimal:3', 'min_stock' => 'decimal:3', 'unit_cost' => 'decimal:2'];
    }

    public function recipeIngredients(): HasMany
    {
        return $this->hasMany(RecipeIngredient::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}

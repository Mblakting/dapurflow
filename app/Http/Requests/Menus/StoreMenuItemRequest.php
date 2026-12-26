<?php

namespace App\Http\Requests\Menus;

use Illuminate\Foundation\Http\FormRequest;

class StoreMenuItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50', 'unique:menu_items,code'],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'in:nasi_kotak,snack_box,prasmanan,tumpeng,minuman'],
            'selling_price' => ['required', 'numeric', 'gt:0'],
            'min_order_qty' => ['required', 'integer', 'min:1'],
            'prep_lead_hours' => ['required', 'integer', 'min:1'],
            'is_active' => ['sometimes', 'boolean'],
            'recipes' => ['required', 'array', 'min:1'],
            'recipes.*.ingredient_id' => ['required', 'integer', 'distinct', 'exists:ingredients,id'],
            'recipes.*.qty_per_portion' => ['required', 'numeric', 'gt:0'],
        ];
    }
}

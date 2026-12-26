<?php

namespace App\Http\Requests\Ingredients;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateIngredientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50', Rule::unique('ingredients', 'code')->ignore($this->route('ingredient'))],
            'name' => ['required', 'string', 'max:150'],
            'unit' => ['required', 'in:kg,gram,liter,ml,pcs,ekor'],
            'min_stock' => ['required', 'numeric', 'min:0'],
            'unit_cost' => ['required', 'numeric', 'min:0'],
        ];
    }
}

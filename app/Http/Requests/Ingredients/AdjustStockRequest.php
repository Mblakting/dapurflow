<?php

namespace App\Http\Requests\Ingredients;

use Illuminate\Foundation\Http\FormRequest;

class AdjustStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'movement_type' => ['required', 'in:in,adjustment'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'direction' => ['required', 'in:masuk,keluar'],
            'note' => ['required', 'string', 'max:255'],
        ];
    }
}

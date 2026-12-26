<?php

namespace App\Http\Requests\Orders;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'event_date' => ['required', 'date', 'after_or_equal:today'],
            'event_time' => ['nullable', 'date_format:H:i'],
            'delivery_address' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_item_id' => ['required', 'integer', 'distinct', 'exists:menu_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'total_amount' => ['sometimes'],
            'unit_price' => ['sometimes'],
            'total_hpp' => ['sometimes'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Minimal satu menu harus dipilih.',
            'items.*.menu_item_id.distinct' => 'Setiap menu hanya boleh dipilih sekali.',
        ];
    }
}

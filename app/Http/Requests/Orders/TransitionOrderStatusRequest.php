<?php

namespace App\Http\Requests\Orders;

use Illuminate\Foundation\Http\FormRequest;

class TransitionOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['admin', 'operator'], true);
    }

    public function rules(): array
    {
        return [
            'target_status' => ['required', 'string'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }
}

<?php

namespace App\Http\Requests;

use App\Support\Rules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->role === 'accountant';
    }

    public function rules(): array
    {
        return [
            'amount' => Rules::MONEY,
            'reference' => 'required|string|max:100|unique:payments,reference',
            'method' => ['required', Rule::in(['Bank transfer', 'Card', 'Cash', 'Mobile money'])],
            'paid_on' => 'required|date_format:Y-m-d|before_or_equal:today',
        ];
    }
}

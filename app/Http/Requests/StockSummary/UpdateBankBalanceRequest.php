<?php

namespace App\Http\Requests\StockSummary;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateBankBalanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount' => [
                'required',
                'numeric',
                'min:0',
                'max:999999999999.99',
                'regex:/^\d+(\.\d{1,2})?$/',
            ],
            'remark' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.required' => 'Please enter the bank balance.',
            'amount.numeric' => 'Balance must be a valid number.',
            'amount.min' => 'Balance cannot be negative.',
            'amount.max' => 'Balance exceeds the maximum allowed limit.',
            'amount.regex' => 'Balance may have at most 2 decimal places.',
            'remark.max' => 'Remark cannot exceed 255 characters.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'status' => 'error',
            'message' => $validator->errors()->first() ?: 'Validation failed.',
            'errors' => $validator->errors(),
        ], 422));
    }
}

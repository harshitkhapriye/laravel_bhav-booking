<?php

namespace App\Http\Requests\StockSummary;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateBullionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'fine_weight' => [
                'required',
                'numeric',
                'min:0',
                'max:999999.999',
                'regex:/^\d+(\.\d{1,3})?$/',
            ],
            'remark' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'fine_weight.required' => 'Please enter the fine weight.',
            'fine_weight.numeric' => 'Fine weight must be a valid number.',
            'fine_weight.min' => 'Fine weight cannot be negative.',
            'fine_weight.max' => 'Fine weight cannot exceed 999,999.999 gm.',
            'fine_weight.regex' => 'Fine weight may have at most 3 decimal places.',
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

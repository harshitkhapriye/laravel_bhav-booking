<?php

namespace App\Http\Requests;

use App\Models\Customer;
use App\Models\OrderSetting;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreOrderRequest extends FormRequest
{
    protected bool $invalidItemsJson = false;

    protected bool $invalidOnlineListJson = false;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $numericFields = [
            'metal_rate_global',
            'metal_rate',
            'making_rate',
            'misc_charges',
            'ghat_allowance',
            'cash_adv',
            'online_adv',
            'metal_adv',
            'metal_adv_wt',
            'metal_adv_amount',
            'gold_adv_gross',
            'gold_adv_net',
            'gold_adv_tunch',
            'gold_adv_wt',
            'gold_adv_wt_main',
            'gold_adv_rate',
            'gold_adv_amount',
            'silver_adv_gross',
            'silver_adv_net',
            'silver_adv_tunch',
            'silver_adv_wt',
            'silver_adv_wt_main',
            'silver_adv_rate',
            'silver_adv_amount',
        ];

        $cleaned = [];
        foreach ($numericFields as $field) {
            if ($this->has($field)) {
                $val = $this->input($field);
                if (is_string($val)) {
                    $val = str_replace(',', '', trim($val));
                }
                $cleaned[$field] = ($val === '' || $val === null) ? null : $val;
            }
        }

        if ($this->has('is_urgent')) {
            $cleaned['is_urgent'] = filter_var($this->input('is_urgent'), FILTER_VALIDATE_BOOLEAN);
        }

        // Parse items_json (or direct items array)
        $rawItems = $this->input('items_json');
        if ($rawItems === null && $this->has('items')) {
            $rawItems = $this->input('items');
        }

        $parsedItems = [];
        if (is_string($rawItems)) {
            $trimmed = trim($rawItems);
            if ($trimmed !== '') {
                $decoded = json_decode($trimmed, true);
                if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
                    $this->invalidItemsJson = true;
                } else {
                    $parsedItems = $decoded;
                }
            }
        } elseif (is_array($rawItems)) {
            $parsedItems = $rawItems;
        }

        foreach ($parsedItems as &$item) {
            if (! is_array($item)) {
                continue;
            }
            $metal = strtoupper(trim((string) ($item['metal_type'] ?? $item['metal'] ?? 'GOLD')));
            $item['metal'] = $metal;
            $item['metal_type'] = $metal;

            foreach (['gross', 'gross_wt', 'less', 'less_wt', 'net', 'net_wt', 'touch', 'wastage', 'wastage_gm', 'wastage_per', 'wastage_percent', 'fine', 'fine_wt', 'making', 'making_charge', 'labor', 'labor_charge', 'rate'] as $k) {
                if (array_key_exists($k, $item) && is_string($item[$k])) {
                    $num = str_replace(',', '', trim($item[$k]));
                    $item[$k] = $num === '' ? null : $num;
                }
            }
        }
        unset($item);
        $cleaned['items'] = array_values($parsedItems);

        // Parse online_adv_list (or direct online_payments array)
        $rawOnline = $this->input('online_adv_list');
        if ($rawOnline === null && $this->has('online_payments')) {
            $rawOnline = $this->input('online_payments');
        }

        $parsedOnline = [];
        if (is_string($rawOnline)) {
            $trimmed = trim($rawOnline);
            if ($trimmed !== '') {
                $decoded = json_decode($trimmed, true);
                if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
                    $this->invalidOnlineListJson = true;
                } else {
                    $parsedOnline = $decoded;
                }
            }
        } elseif (is_array($rawOnline)) {
            $parsedOnline = $rawOnline;
        }

        foreach ($parsedOnline as &$pay) {
            if (! is_array($pay)) {
                continue;
            }
            if (isset($pay['amount']) && is_string($pay['amount'])) {
                $pay['amount'] = str_replace(',', '', trim($pay['amount']));
            }
            if (array_key_exists('bank_id', $pay) && ($pay['bank_id'] === '' || $pay['bank_id'] === null)) {
                $pay['bank_id'] = null;
            }
        }
        unset($pay);
        $cleaned['online_payments'] = array_values($parsedOnline);

        if ($this->has('bank_id') && $this->input('bank_id') === '') {
            $cleaned['bank_id'] = null;
        }

        if ($this->has('custo_type') && is_string($this->input('custo_type'))) {
            $cleaned['custo_type'] = strtolower(trim($this->input('custo_type')));
        }

        $this->merge($cleaned);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'custo' => ['required', 'integer', 'exists:customers,id'],
            'request_token' => ['nullable', 'uuid'],
            'custo_type' => ['nullable', 'in:c,s'],
            'order_date' => ['nullable', 'date', 'after_or_equal:2000-01-01', 'before_or_equal:2099-12-31'],
            'delivery_date' => ['nullable', 'date', 'after_or_equal:2000-01-01', 'before_or_equal:2099-12-31'],
            'is_urgent' => ['nullable', 'boolean'],
            'rate_type' => ['nullable', 'in:fixed,delivery'],
            'metal_rate_global' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'metal_rate' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'making_rate' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'misc_charges' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'ghat_allowance' => ['nullable', 'numeric', 'min:0', 'max:99999.99'],
            'cash_adv' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'online_adv' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'bank_id' => ['nullable', 'integer', 'exists:banks,id'],
            'remarks' => ['nullable', 'string', 'max:1000'],

            'metal_adv_type' => ['nullable', 'in:gold,silver,both'],
            'metal_adv_category' => ['nullable', 'in:kacha,bullion,old_jewellery'],
            'metal_adv' => ['nullable', 'numeric', 'min:0'],
            'metal_adv_wt' => ['nullable', 'numeric', 'min:0'],

            'gold_adv_category' => ['nullable', 'in:kacha,bullion,old_jewellery'],
            'gold_adv_jewellery_type' => ['nullable', 'string', 'max:100'],
            'gold_adv_gross' => ['nullable', 'numeric', 'min:0'],
            'gold_adv_net' => ['nullable', 'numeric', 'min:0'],
            'gold_adv_tunch' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'gold_adv_wt' => ['nullable', 'numeric', 'min:0'],
            'gold_adv_wt_main' => ['nullable', 'numeric', 'min:0'],
            'gold_adv_rate' => ['nullable', 'numeric', 'min:0'],
            'gold_adv_amount' => ['nullable', 'numeric', 'min:0'],

            'silver_adv_category' => ['nullable', 'in:kacha,bullion,old_jewellery'],
            'silver_adv_jewellery_type' => ['nullable', 'string', 'max:100'],
            'silver_adv_gross' => ['nullable', 'numeric', 'min:0'],
            'silver_adv_net' => ['nullable', 'numeric', 'min:0'],
            'silver_adv_tunch' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'silver_adv_wt' => ['nullable', 'numeric', 'min:0'],
            'silver_adv_wt_main' => ['nullable', 'numeric', 'min:0'],
            'silver_adv_rate' => ['nullable', 'numeric', 'min:0'],
            'silver_adv_amount' => ['nullable', 'numeric', 'min:0'],

            'items' => ['nullable', 'array', 'max:50'],
            'items.*' => ['array'],
            'items.*.metal' => ['required', 'in:GOLD,SILVER'],
            'items.*.name' => ['nullable', 'string', 'max:150'],
            'items.*.product_name' => ['nullable', 'string', 'max:150'],
            'items.*.type' => ['nullable', 'string', 'max:100'],
            'items.*.jewellery_type' => ['nullable', 'string', 'max:100'],
            'items.*.purity' => ['nullable', 'string', 'max:30'],
            'items.*.size' => ['nullable', 'string', 'max:40'],
            'items.*.qty' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'items.*.touch' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.gross' => ['nullable', 'numeric', 'min:0', 'max:999999.999'],
            'items.*.gross_wt' => ['nullable', 'numeric', 'min:0', 'max:999999.999'],
            'items.*.less' => ['nullable', 'numeric', 'min:0', 'max:999999.999'],
            'items.*.less_wt' => ['nullable', 'numeric', 'min:0', 'max:999999.999'],
            'items.*.wastage' => ['nullable', 'numeric', 'min:0', 'max:999999.999'],
            'items.*.wastage_gm' => ['nullable', 'numeric', 'min:0', 'max:999999.999'],
            'items.*.wastage_per' => ['nullable', 'numeric', 'min:0', 'max:999999.999'],
            'items.*.wastage_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.rate' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'items.*.rate_unit' => ['nullable', 'string', 'max:20'],
            'items.*.making' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'items.*.making_charge' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'items.*.making_type' => ['nullable', 'in:per_gram,fixed,per_piece'],
            'items.*.labor' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'items.*.labor_charge' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'items.*.remark' => ['nullable', 'string', 'max:255'],
            'items.*.item_remarks' => ['nullable', 'string', 'max:255'],

            'online_payments' => ['nullable', 'array', 'max:20'],
            'online_payments.*' => ['array'],
            'online_payments.*.amount' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'online_payments.*.bank_id' => ['nullable', 'integer', 'exists:banks,id'],
            'online_payments.*.bank' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($this->invalidItemsJson) {
                $validator->errors()->add('items_json', 'Items data format is invalid.');
            }
            if ($this->invalidOnlineListJson) {
                $validator->errors()->add('online_adv_list', 'Online advance list format is invalid.');
            }

            foreach ((array) $this->input('items', []) as $idx => $item) {
                if (! is_array($item)) {
                    continue;
                }
                $gross = (float) ($item['gross_wt'] ?? $item['gross'] ?? 0);
                $less = (float) ($item['less_wt'] ?? $item['less'] ?? 0);
                if ($less > $gross) {
                    $validator->errors()->add("items.{$idx}.less", 'Less weight cannot exceed gross weight.');
                }
            }

            $goldGross = (float) ($this->input('gold_adv_gross') ?? 0);
            $goldNet = (float) ($this->input('gold_adv_net') ?? 0);
            if ($goldGross > 0 && $goldNet > $goldGross) {
                $validator->errors()->add('gold_adv_net', 'Gold advance net weight cannot exceed gross weight.');
            }

            $silverGross = (float) ($this->input('silver_adv_gross') ?? 0);
            $silverNet = (float) ($this->input('silver_adv_net') ?? 0);
            if ($silverGross > 0 && $silverNet > $silverGross) {
                $validator->errors()->add('silver_adv_net', 'Silver advance net weight cannot exceed gross weight.');
            }

            if (OrderSetting::get('mobile_required', true) && $this->filled('custo') && ! $validator->errors()->has('custo')) {
                $customer = Customer::find($this->input('custo'));
                $digits = $customer ? preg_replace('/\D/', '', (string) $customer->mobile) : '';
                if ($customer && strlen($digits) < 10) {
                    $validator->errors()->add('custo', 'Customer mobile number is required (10 digits).');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'custo.required' => 'Please select a customer.',
            'custo.exists' => 'Selected customer does not exist.',
            'items.max' => 'A maximum of 50 items is allowed per order.',
        ];
    }
}

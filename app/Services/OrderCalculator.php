<?php

namespace App\Services;

use App\Models\DailyRate;
use App\Models\OrderSetting;

class OrderCalculator
{
    /**
     * Resolve effective calculation settings for a shop, merged with optional overrides.
     *
     * @param  array<string, mixed>  $overrides
     * @return array{making_weight_basis: string, fine_formula: string, amount_round: int}
     */
    public function resolveSettings(array $overrides = []): array
    {
        $needsSaved = ! array_key_exists('making_weight_basis', $overrides)
            || ! array_key_exists('fine_formula', $overrides)
            || ! array_key_exists('amount_round', $overrides);

        $saved = $needsSaved ? OrderSetting::forShop() : [];

        $basis = (string) ($overrides['making_weight_basis'] ?? ($saved['making_weight_basis'] ?? 'gross'));
        if (! in_array($basis, ['gross', 'net'], true)) {
            $basis = 'gross';
        }

        $fineFormula = (string) ($overrides['fine_formula'] ?? ($saved['fine_formula'] ?? 'tunch_wastage'));
        if (! in_array($fineFormula, ['tunch_wastage', 'tunch'], true)) {
            $fineFormula = 'tunch_wastage';
        }

        $roundRaw = $overrides['amount_round'] ?? ($saved['amount_round'] ?? '1');
        $amountRound = in_array((int) $roundRaw, [0, 1, 10], true) ? (int) $roundRaw : 1;

        return [
            'making_weight_basis' => $basis,
            'fine_formula' => $fineFormula,
            'amount_round' => $amountRound,
        ];
    }

    /**
     * Calculate weights, fine weight, making charges, and line total for one order item.
     *
     * @param  array<string, mixed>  $item
     * @param  array<string, mixed>  $settingsOverrides
     * @return array<string, mixed>
     */
    public function calculateItem(array $item, array $settingsOverrides = []): array
    {
        $settings = $this->resolveSettings($settingsOverrides);

        $metalType = strtoupper(trim((string) ($item['metal_type'] ?? $item['metal'] ?? 'GOLD')));
        if (! in_array($metalType, ['GOLD', 'SILVER'], true)) {
            $metalType = 'GOLD';
        }

        $qty = max(1, (int) ($item['qty'] ?? 1));
        $gross = round(max(0.0, $this->num($item['gross_wt'] ?? $item['gross'] ?? 0)), 3);
        $less = round(max(0.0, $this->num($item['less_wt'] ?? $item['less'] ?? 0)), 3);
        if ($less > $gross) {
            $less = $gross;
        }
        $net = round(max(0.0, $gross - $less), 3);

        $touch = round(max(0.0, min(100.0, $this->num($item['touch'] ?? 0))), 2);

        $wastageGm = $this->resolveWastageGrams($item, $net);
        $wastagePercent = $net > 0 ? round(($wastageGm / $net) * 100, 2) : 0.00;

        $fine = $settings['fine_formula'] === 'tunch'
            ? round($net * ($touch / 100), 3)
            : round(($net * ($touch / 100)) + $wastageGm, 3);

        $rate = round(max(0.0, $this->num($item['rate'] ?? 0)), 2);
        $making = round(max(0.0, $this->num($item['making_charge'] ?? $item['making'] ?? 0)), 2);
        $makingType = (string) ($item['making_type'] ?? 'per_gram');
        if (! in_array($makingType, ['per_gram', 'fixed', 'per_piece'], true)) {
            $makingType = 'per_gram';
        }
        $labor = round(max(0.0, $this->num($item['labor_charge'] ?? $item['labor'] ?? 0)), 2);

        $basisWt = $settings['making_weight_basis'] === 'net' ? $net : $gross;

        $makingTotal = match ($makingType) {
            'per_piece' => ($making * $qty) + ($labor * $qty),
            'per_gram' => ($making * $basisWt * $qty) + ($labor * $qty),
            default => $making + ($labor * $qty), // fixed
        };
        $makingTotal = round($makingTotal, 2);

        $metalValue = round($fine * $rate * $qty, 2);
        $rawTotal = ($fine * $rate * $qty) + $makingTotal;
        $itemTotal = $this->applyRounding($rawTotal, $settings['amount_round']);

        return [
            'metal_type' => $metalType,
            'jewellery_type' => $this->nullableString($item['jewellery_type'] ?? $item['type'] ?? null),
            'product_name' => trim((string) ($item['product_name'] ?? $item['name'] ?? 'Custom Item')),
            'purity' => $this->nullableString($item['purity'] ?? null),
            'touch' => $touch,
            'size' => $this->nullableString($item['size'] ?? null),
            'qty' => $qty,
            'gross_wt' => $gross,
            'less_wt' => $less,
            'net_wt' => $net,
            'wastage_per' => $wastageGm,
            'wastage_percent' => $wastagePercent,
            'fine_wt' => $fine,
            'rate' => $rate,
            'rate_unit' => trim((string) ($item['rate_unit'] ?? '/gm')) ?: '/gm',
            'making_charge' => $making,
            'making_type' => $makingType,
            'labor_charge' => $labor,
            'making_total' => $makingTotal,
            'metal_value' => $metalValue,
            'total_amount' => $itemTotal,
            'item_remarks' => $this->nullableString($item['item_remarks'] ?? $item['remark'] ?? null),
        ];
    }

    /**
     * Calculate gold, silver, or dual metal advance weights and values.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function calculateMetalAdvance(array $input, ?int $amountRound = null): array
    {
        if ($amountRound === null) {
            $amountRound = $this->resolveSettings()['amount_round'];
        }
        $defaultUnit = max(1.0, (float) config('bhav.rate_unit_grams', 10));
        $todayRates = null;
        $getDefaultPerGram = function (string $metalKey) use (&$todayRates, $defaultUnit): float {
            if ($todayRates === null) {
                $todayRates = DailyRate::getTodayRates();
            }
            $rate = (float) ($todayRates[$metalKey]['rate'] ?? config("bhav.default_rates.{$metalKey}", 0));

            return $defaultUnit > 0 ? ($rate / $defaultUnit) : 0.0;
        };

        $type = strtolower(trim((string) ($input['metal_adv_type'] ?? '')));
        if (! in_array($type, ['gold', 'silver', 'both'], true)) {
            $type = '';
        }

        $goldRawDirect = $this->num($input['gold_adv_wt_main'] ?? $input['gold_adv_wt'] ?? ($type === 'gold' ? ($input['metal_adv_wt'] ?? $input['metal_adv'] ?? 0) : 0));
        $silverRawDirect = $this->num($input['silver_adv_wt_main'] ?? $input['silver_adv_wt'] ?? ($type === 'silver' ? ($input['metal_adv_wt'] ?? $input['metal_adv'] ?? 0) : 0));

        $hasGoldInput = $this->num($input['gold_adv_gross'] ?? 0) > 0
            || $this->num($input['gold_adv_net'] ?? 0) > 0
            || $goldRawDirect > 0;
        $hasSilverInput = $this->num($input['silver_adv_gross'] ?? 0) > 0
            || $this->num($input['silver_adv_net'] ?? 0) > 0
            || $silverRawDirect > 0;

        if ($hasGoldInput && $hasSilverInput) {
            $type = 'both';
        } elseif ($type === '' && $hasGoldInput) {
            $type = 'gold';
        } elseif ($type === '' && $hasSilverInput) {
            $type = 'silver';
        }

        $computeSingle = function (string $prefix, string $metalKey, float $directWt) use ($input, $defaultUnit, $getDefaultPerGram, $amountRound): array {
            $category = strtolower(trim((string) ($input["{$prefix}_adv_category"] ?? ($input['metal_adv_category'] ?? 'kacha'))));
            if (! in_array($category, ['kacha', 'bullion', 'old_jewellery'], true)) {
                $category = 'kacha';
            }

            $gross = round(max(0.0, $this->num($input["{$prefix}_adv_gross"] ?? 0)), 3);
            $net = round(max(0.0, $this->num($input["{$prefix}_adv_net"] ?? 0)), 3);
            if ($net <= 0 && $gross > 0) {
                $net = $gross;
            }
            if ($gross > 0 && $net > $gross) {
                $net = $gross;
            }

            $tunch = round(max(0.0, min(100.0, $this->num($input["{$prefix}_adv_tunch"] ?? 0))), 2);

            if ($net > 0) {
                $fine = $tunch > 0 ? round(($net * $tunch) / 100, 3) : $net;
            } else {
                $fine = round(max(0.0, $directWt), 3);
            }

            $rate = round(max(0.0, $this->num($input["{$prefix}_adv_rate"] ?? 0)), 2);
            $rateUnit = max(1.0, (float) ($input["{$prefix}_adv_rate_unit"] ?? $defaultUnit));

            if ($fine > 0) {
                $perGram = $rate > 0 ? ($rate / $rateUnit) : $getDefaultPerGram($metalKey);
                $amount = $this->applyRounding($fine * $perGram, $amountRound);
            } else {
                $amount = 0.00;
            }

            return [
                'category' => $category,
                'jewellery_type' => $this->nullableString($input["{$prefix}_adv_jewellery_type"] ?? null),
                'gross' => $gross,
                'net' => $net,
                'tunch' => $tunch,
                'wt' => $fine,
                'rate' => $rate,
                'amount' => round($amount, 2),
            ];
        };

        $empty = [
            'category' => null,
            'jewellery_type' => null,
            'gross' => 0.000,
            'net' => 0.000,
            'tunch' => 0.00,
            'wt' => 0.000,
            'rate' => 0.00,
            'amount' => 0.00,
        ];

        $gold = in_array($type, ['gold', 'both'], true)
            ? $computeSingle('gold', 'GOLD', $goldRawDirect)
            : $empty;
        $silver = in_array($type, ['silver', 'both'], true)
            ? $computeSingle('silver', 'SILVER', $silverRawDirect)
            : $empty;

        $totalWt = round($gold['wt'] + $silver['wt'], 3);
        $totalAmount = round($gold['amount'] + $silver['amount'], 2);

        $effectiveCategory = strtolower(trim((string) ($input['metal_adv_category'] ?? 'kacha')));
        if (! in_array($effectiveCategory, ['kacha', 'bullion', 'old_jewellery'], true)) {
            $effectiveCategory = 'kacha';
        }
        if ($type === 'gold' && ! empty($gold['category'])) {
            $effectiveCategory = $gold['category'];
        } elseif ($type === 'silver' && ! empty($silver['category'])) {
            $effectiveCategory = $silver['category'];
        }

        return [
            'metal_adv_type' => $type !== '' ? $type : null,
            'metal_adv_category' => $effectiveCategory,
            'metal_adv_wt' => $totalWt,
            'metal_adv_amount' => $totalAmount,
            'gold' => $gold,
            'silver' => $silver,
        ];
    }

    /**
     * Calculate complete order totals, advances, and balance_due.
     *
     * @param  array<string, mixed>  $orderInput
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<int, array<string, mixed>>  $onlinePayments
     * @param  array<string, mixed>  $settingsOverrides
     * @return array<string, mixed>
     */
    public function calculateOrder(array $orderInput, array $items = [], array $onlinePayments = [], array $settingsOverrides = []): array
    {
        $settings = $this->resolveSettings($settingsOverrides);

        $calculatedItems = [];
        $itemsTotal = 0.0;
        $totalMaking = 0.0;
        $totalFine = 0.0;

        foreach (array_values($items) as $index => $itemInput) {
            if (! is_array($itemInput)) {
                continue;
            }
            $calcItem = $this->calculateItem($itemInput, $settings);
            $calcItem['sort_order'] = $index + 1;
            $calculatedItems[] = $calcItem;

            $itemsTotal += $calcItem['total_amount'];
            $totalMaking += $calcItem['making_total'];
            $totalFine += $calcItem['fine_wt'] * $calcItem['qty'];
        }

        $itemsTotal = round($itemsTotal, 2);
        $totalMaking = round($totalMaking, 2);
        $totalFine = round($totalFine, 3);
        $miscCharges = round(max(0.0, $this->num($orderInput['misc_charges'] ?? 0)), 2);

        $totalPayable = round($itemsTotal + $miscCharges, 2);

        $cashAdv = round(max(0.0, $this->num($orderInput['cash_adv'] ?? 0)), 2);

        if (! empty($onlinePayments)) {
            $onlineAdv = 0.0;
            foreach ($onlinePayments as $pay) {
                $onlineAdv += round(max(0.0, $this->num($pay['amount'] ?? 0)), 2);
            }
            $onlineAdv = round($onlineAdv, 2);
        } else {
            $onlineAdv = round(max(0.0, $this->num($orderInput['online_adv'] ?? 0)), 2);
        }

        $metalAdv = $this->calculateMetalAdvance($orderInput, $settings['amount_round']);
        $totalAdvance = round($cashAdv + $onlineAdv + $metalAdv['metal_adv_amount'], 2);
        $balanceDue = round($totalPayable - $totalAdvance, 2);

        return [
            'settings' => $settings,
            'items' => $calculatedItems,
            'items_total' => $itemsTotal,
            'total_making' => $totalMaking,
            'total_fine' => $totalFine,
            'misc_charges' => $miscCharges,
            'total_payable' => $totalPayable,
            'cash_adv' => $cashAdv,
            'online_adv' => $onlineAdv,
            'metal_adv' => $metalAdv,
            'total_advance' => $totalAdvance,
            'balance_due' => $balanceDue,
        ];
    }

    /**
     * Resolve wastage in grams from either JS payload (wastage=grams, wastage_per=%) or gram/percent keys.
     *
     * @param  array<string, mixed>  $item
     */
    protected function resolveWastageGrams(array $item, float $net): float
    {
        if ($net <= 0) {
            return 0.000;
        }

        if ($this->hasNonEmptyKey($item, 'wastage_gm')) {
            return round(max(0.0, $this->num($item['wastage_gm'])), 3);
        }

        if ($this->hasNonEmptyKey($item, 'wastage')) {
            return round(max(0.0, $this->num($item['wastage'])), 3);
        }

        if ($this->hasNonEmptyKey($item, 'wastage_percent')) {
            $pct = max(0.0, $this->num($item['wastage_percent']));

            return round($net * ($pct / 100), 3);
        }

        if ($this->hasNonEmptyKey($item, 'wastage_per')) {
            // DB-serialized OrderItem carries jewelry_order_id and stores grams in wastage_per
            if (array_key_exists('jewelry_order_id', $item)) {
                return round(max(0.0, $this->num($item['wastage_per'])), 3);
            }
            $pct = max(0.0, $this->num($item['wastage_per']));

            return round($net * ($pct / 100), 3);
        }

        return 0.000;
    }

    protected function applyRounding(float $rawTotal, int $amountRound): float
    {
        if ($amountRound === 10) {
            return round(round($rawTotal / 10, 0, PHP_ROUND_HALF_UP) * 10, 2);
        }

        if ($amountRound === 1) {
            return round(round($rawTotal, 0, PHP_ROUND_HALF_UP), 2);
        }

        return round($rawTotal, 2);
    }

    protected function num(mixed $value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        if (is_string($value)) {
            $value = str_replace(',', '', trim($value));
        }

        return is_numeric($value) ? (float) $value : 0.0;
    }

    /**
     * @param  array<string, mixed>  $arr
     */
    protected function hasNonEmptyKey(array $arr, string $key): bool
    {
        return array_key_exists($key, $arr) && $arr[$key] !== null && $arr[$key] !== '';
    }

    protected function nullableString(mixed $val): ?string
    {
        if ($val === null) {
            return null;
        }
        $trimmed = trim((string) $val);

        return $trimmed !== '' ? $trimmed : null;
    }
}

<?php

namespace App\Services;

use App\Models\Bank;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderLog;
use App\Models\OrderPayment;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(protected OrderCalculator $calculator)
    {
    }

    /**
     * Create a new order with items, ORDER_ADVANCE payments, and audit log inside a DB transaction.
     *
     * @param  array<string, mixed>  $validated
     * @return array{order: Order, created: bool}
     */
    public function create(array $validated, ?int $userId = null): array
    {
        $requestToken = ! empty($validated['request_token'])
            ? (string) $validated['request_token']
            : (string) Str::uuid();

        $existing = Order::with(['items.karigarAssignment.karigar', 'payments', 'customer'])
            ->where('request_token', $requestToken)
            ->first();

        if ($existing) {
            return ['order' => $existing, 'created' => false];
        }

        $itemsInput = (array) ($validated['items'] ?? []);
        $onlinePayments = $this->normalizeOnlinePayments($validated);
        $calc = $this->calculator->calculateOrder($validated, $itemsInput, $onlinePayments);
        $customer = Customer::findOrFail($validated['custo']);

        $maxRetries = 3;
        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                $order = DB::transaction(function () use ($validated, $requestToken, $customer, $onlinePayments, $calc, $userId): Order {
                    $duplicate = Order::where('request_token', $requestToken)->first();
                    if ($duplicate) {
                        return $duplicate;
                    }

                    $orderUnique = Order::nextOrderNo(true);
                    $firstBankId = $this->resolvePrimaryBankId($onlinePayments, $validated['bank_id'] ?? null);

                    $order = Order::create([
                        'shop_id' => (int) config('shop.id', 1),
                        'order_unique' => $orderUnique,
                        'request_token' => $requestToken,
                        'customer_id' => $customer->id,
                        'custo_type' => $validated['custo_type'] ?? ($customer->party_type === 'SUPPLIER' ? 's' : 'c'),
                        'custo_name' => $customer->name,
                        'custo_phone' => $customer->mobile,
                        'order_date' => $validated['order_date'] ?? now('Asia/Kolkata')->format('Y-m-d'),
                        'delivery_date' => $validated['delivery_date'] ?? null,
                        'is_urgent' => (bool) ($validated['is_urgent'] ?? false),
                        'rate_type' => $validated['rate_type'] ?? 'fixed',
                        'metal_rate' => round((float) ($validated['metal_rate_global'] ?? $validated['metal_rate'] ?? 0), 2),
                        'making_rate' => round((float) ($validated['making_rate'] ?? 0), 2),
                        'total_making' => $calc['total_making'],
                        'misc_charges' => $calc['misc_charges'],
                        'ghat_allowance' => round((float) ($validated['ghat_allowance'] ?? 0), 2),
                        'total_payable' => $calc['total_payable'],
                        'cash_adv' => $calc['cash_adv'],
                        'online_adv' => $calc['online_adv'],
                        'bank_id' => $firstBankId,
                        'metal_adv_type' => $calc['metal_adv']['metal_adv_type'],
                        'metal_adv_category' => $calc['metal_adv']['metal_adv_category'],
                        'metal_adv_wt' => $calc['metal_adv']['metal_adv_wt'],
                        'metal_adv_amount' => $calc['metal_adv']['metal_adv_amount'],
                        'gold_adv_category' => $calc['metal_adv']['gold']['category'],
                        'gold_adv_jewellery_type' => $calc['metal_adv']['gold']['jewellery_type'],
                        'gold_adv_gross' => $calc['metal_adv']['gold']['gross'],
                        'gold_adv_net' => $calc['metal_adv']['gold']['net'],
                        'gold_adv_tunch' => $calc['metal_adv']['gold']['tunch'],
                        'gold_adv_wt' => $calc['metal_adv']['gold']['wt'],
                        'gold_adv_rate' => $calc['metal_adv']['gold']['rate'],
                        'gold_adv_amount' => $calc['metal_adv']['gold']['amount'],
                        'silver_adv_category' => $calc['metal_adv']['silver']['category'],
                        'silver_adv_jewellery_type' => $calc['metal_adv']['silver']['jewellery_type'],
                        'silver_adv_gross' => $calc['metal_adv']['silver']['gross'],
                        'silver_adv_net' => $calc['metal_adv']['silver']['net'],
                        'silver_adv_tunch' => $calc['metal_adv']['silver']['tunch'],
                        'silver_adv_wt' => $calc['metal_adv']['silver']['wt'],
                        'silver_adv_rate' => $calc['metal_adv']['silver']['rate'],
                        'silver_adv_amount' => $calc['metal_adv']['silver']['amount'],
                        'balance_due' => $calc['balance_due'],
                        'status' => Order::STATUS_PENDING,
                        'remarks' => $validated['remarks'] ?? null,
                        'created_by' => $userId,
                    ]);

                    $this->syncItems($order, $calc['items']);
                    $this->syncAdvancePayments($order, $calc['cash_adv'], $onlinePayments);

                    OrderLog::create([
                        'order_id' => $order->id,
                        'action' => 'CREATED',
                        'to_stage' => 'order',
                        'new_values' => [
                            'order_unique' => $order->order_unique,
                            'customer_id' => $order->customer_id,
                            'items_count' => count($calc['items']),
                            'total_payable' => $order->total_payable,
                            'cash_adv' => $order->cash_adv,
                            'online_adv' => $order->online_adv,
                            'metal_adv_amount' => $order->metal_adv_amount,
                            'balance_due' => $order->balance_due,
                        ],
                        'user_id' => $userId,
                        'ip_address' => request()?->ip(),
                        'user_agent' => request()?->userAgent(),
                    ]);

                    return $order;
                });

                $order->load(['items.karigarAssignment.karigar', 'payments', 'customer']);
                $created = $order->wasRecentlyCreated;

                return ['order' => $order, 'created' => $created];
            } catch (UniqueConstraintViolationException|QueryException $e) {
                $isUnique = $e instanceof UniqueConstraintViolationException
                    || ((string) $e->getCode() === '23000');

                if ($isUnique && str_contains($e->getMessage(), 'request_token')) {
                    $dup = Order::with(['items.karigarAssignment.karigar', 'payments', 'customer'])
                        ->where('request_token', $requestToken)
                        ->first();
                    if ($dup) {
                        return ['order' => $dup, 'created' => false];
                    }
                }

                if ($isUnique && $attempt < $maxRetries) {
                    continue;
                }

                throw $e;
            }
        }

        throw new \RuntimeException('Unable to allocate unique order number.');
    }

    /**
     * Update an existing pending order inside a DB transaction.
     *
     * @param  array<string, mixed>  $validated
     */
    public function update(Order $order, array $validated, ?int $userId = null): Order
    {
        return DB::transaction(function () use ($order, $validated, $userId): Order {
            $lockedOrder = Order::where('id', $order->id)->lockForUpdate()->firstOrFail();

            $hasLockedItems = $lockedOrder->items()
                ->whereIn('status', ['in_process', 'received', 'delivered'])
                ->exists();

            if ((int) $lockedOrder->status !== Order::STATUS_PENDING || $hasLockedItems) {
                throw ValidationException::withMessages([
                    'order' => ['This order is with the karigar and cannot be edited'],
                ]);
            }

            $customer = Customer::findOrFail($validated['custo']);
            $itemsInput = (array) ($validated['items'] ?? []);
            $onlinePayments = $this->normalizeOnlinePayments($validated);
            $calc = $this->calculator->calculateOrder($validated, $itemsInput, $onlinePayments);
            $firstBankId = $this->resolvePrimaryBankId($onlinePayments, $validated['bank_id'] ?? null);

            $oldValues = [
                'customer_id' => $lockedOrder->customer_id,
                'items_count' => $lockedOrder->items()->count(),
                'total_payable' => $lockedOrder->total_payable,
                'cash_adv' => $lockedOrder->cash_adv,
                'online_adv' => $lockedOrder->online_adv,
                'metal_adv_amount' => $lockedOrder->metal_adv_amount,
                'balance_due' => $lockedOrder->balance_due,
            ];

            $lockedOrder->update([
                'customer_id' => $customer->id,
                'custo_type' => $validated['custo_type'] ?? ($customer->party_type === 'SUPPLIER' ? 's' : 'c'),
                'custo_name' => $customer->name,
                'custo_phone' => $customer->mobile,
                'order_date' => $validated['order_date'] ?? $lockedOrder->order_date,
                'delivery_date' => $validated['delivery_date'] ?? null,
                'is_urgent' => (bool) ($validated['is_urgent'] ?? false),
                'rate_type' => $validated['rate_type'] ?? 'fixed',
                'metal_rate' => round((float) ($validated['metal_rate_global'] ?? $validated['metal_rate'] ?? 0), 2),
                'making_rate' => round((float) ($validated['making_rate'] ?? 0), 2),
                'total_making' => $calc['total_making'],
                'misc_charges' => $calc['misc_charges'],
                'ghat_allowance' => round((float) ($validated['ghat_allowance'] ?? 0), 2),
                'total_payable' => $calc['total_payable'],
                'cash_adv' => $calc['cash_adv'],
                'online_adv' => $calc['online_adv'],
                'bank_id' => $firstBankId,
                'metal_adv_type' => $calc['metal_adv']['metal_adv_type'],
                'metal_adv_category' => $calc['metal_adv']['metal_adv_category'],
                'metal_adv_wt' => $calc['metal_adv']['metal_adv_wt'],
                'metal_adv_amount' => $calc['metal_adv']['metal_adv_amount'],
                'gold_adv_category' => $calc['metal_adv']['gold']['category'],
                'gold_adv_jewellery_type' => $calc['metal_adv']['gold']['jewellery_type'],
                'gold_adv_gross' => $calc['metal_adv']['gold']['gross'],
                'gold_adv_net' => $calc['metal_adv']['gold']['net'],
                'gold_adv_tunch' => $calc['metal_adv']['gold']['tunch'],
                'gold_adv_wt' => $calc['metal_adv']['gold']['wt'],
                'gold_adv_rate' => $calc['metal_adv']['gold']['rate'],
                'gold_adv_amount' => $calc['metal_adv']['gold']['amount'],
                'silver_adv_category' => $calc['metal_adv']['silver']['category'],
                'silver_adv_jewellery_type' => $calc['metal_adv']['silver']['jewellery_type'],
                'silver_adv_gross' => $calc['metal_adv']['silver']['gross'],
                'silver_adv_net' => $calc['metal_adv']['silver']['net'],
                'silver_adv_tunch' => $calc['metal_adv']['silver']['tunch'],
                'silver_adv_wt' => $calc['metal_adv']['silver']['wt'],
                'silver_adv_rate' => $calc['metal_adv']['silver']['rate'],
                'silver_adv_amount' => $calc['metal_adv']['silver']['amount'],
                'balance_due' => $calc['balance_due'],
                'remarks' => $validated['remarks'] ?? null,
            ]);

            $lockedOrder->items()->delete();
            $this->syncItems($lockedOrder, $calc['items']);

            $lockedOrder->payments()->where('source', 'ORDER_ADVANCE')->delete();
            $this->syncAdvancePayments($lockedOrder, $calc['cash_adv'], $onlinePayments);

            OrderLog::create([
                'order_id' => $lockedOrder->id,
                'action' => 'UPDATED',
                'from_stage' => 'order',
                'to_stage' => 'order',
                'old_values' => $oldValues,
                'new_values' => [
                    'customer_id' => $lockedOrder->customer_id,
                    'items_count' => count($calc['items']),
                    'total_payable' => $lockedOrder->total_payable,
                    'cash_adv' => $lockedOrder->cash_adv,
                    'online_adv' => $lockedOrder->online_adv,
                    'metal_adv_amount' => $lockedOrder->metal_adv_amount,
                    'balance_due' => $lockedOrder->balance_due,
                ],
                'user_id' => $userId,
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
            ]);

            return $lockedOrder->load(['items.karigarAssignment.karigar', 'payments', 'customer']);
        });
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<int, array{amount: float, bank_id: ?int, bank: ?string}>
     */
    protected function normalizeOnlinePayments(array $validated): array
    {
        $rows = (array) ($validated['online_payments'] ?? []);
        $normalized = [];

        if (! empty($rows)) {
            $bankIds = collect($rows)->pluck('bank_id')->filter()->unique()->values()->all();
            $banksMap = ! empty($bankIds)
                ? Bank::whereIn('id', $bankIds)->pluck('name', 'id')->all()
                : [];

            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $amount = round(max(0.0, (float) ($row['amount'] ?? 0)), 2);
                if ($amount <= 0) {
                    continue;
                }
                $bankId = ! empty($row['bank_id']) ? (int) $row['bank_id'] : null;
                $bankName = $bankId ? ($banksMap[$bankId] ?? ($row['bank'] ?? null)) : ($row['bank'] ?? null);

                $normalized[] = [
                    'amount' => $amount,
                    'bank_id' => $bankId,
                    'bank' => $bankName ? trim((string) $bankName) : null,
                ];
            }

            return $normalized;
        }

        $fallbackOnline = round(max(0.0, (float) ($validated['online_adv'] ?? 0)), 2);
        if ($fallbackOnline > 0) {
            $bankId = ! empty($validated['bank_id']) ? (int) $validated['bank_id'] : null;
            $bankName = $bankId ? Bank::where('id', $bankId)->value('name') : null;
            $normalized[] = [
                'amount' => $fallbackOnline,
                'bank_id' => $bankId,
                'bank' => $bankName,
            ];
        }

        return $normalized;
    }

    /**
     * @param  array<int, array{amount: float, bank_id: ?int, bank: ?string}>  $onlinePayments
     */
    protected function resolvePrimaryBankId(array $onlinePayments, mixed $fallbackBankId): ?int
    {
        foreach ($onlinePayments as $pay) {
            if (! empty($pay['bank_id'])) {
                return (int) $pay['bank_id'];
            }
        }

        return ! empty($fallbackBankId) ? (int) $fallbackBankId : null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    protected function syncItems(Order $order, array $items): void
    {
        foreach ($items as $itemData) {
            OrderItem::create([
                'order_id' => $order->id,
                'karigar_assignment_id' => null,
                'sort_order' => $itemData['sort_order'],
                'metal_type' => $itemData['metal_type'],
                'jewellery_type' => $itemData['jewellery_type'],
                'product_name' => $itemData['product_name'],
                'purity' => $itemData['purity'],
                'touch' => $itemData['touch'],
                'size' => $itemData['size'],
                'qty' => $itemData['qty'],
                'gross_wt' => $itemData['gross_wt'],
                'less_wt' => $itemData['less_wt'],
                'net_wt' => $itemData['net_wt'],
                'wastage_per' => $itemData['wastage_per'],
                'wastage_percent' => $itemData['wastage_percent'],
                'fine_wt' => $itemData['fine_wt'],
                'rate' => $itemData['rate'],
                'rate_unit' => $itemData['rate_unit'],
                'making_charge' => $itemData['making_charge'],
                'making_type' => $itemData['making_type'],
                'labor_charge' => $itemData['labor_charge'],
                'total_amount' => $itemData['total_amount'],
                'item_remarks' => $itemData['item_remarks'],
                'status' => 'pending',
            ]);
        }
    }

    /**
     * @param  array<int, array{amount: float, bank_id: ?int, bank: ?string}>  $onlinePayments
     */
    protected function syncAdvancePayments(Order $order, float $cashAdv, array $onlinePayments): void
    {
        $now = now();
        $sortOrder = 0;

        if ($cashAdv > 0) {
            OrderPayment::create([
                'order_id' => $order->id,
                'mode' => 'CASH',
                'bank_id' => null,
                'bank_name' => null,
                'amount' => $cashAdv,
                'source' => 'ORDER_ADVANCE',
                'sort_order' => ++$sortOrder,
                'paid_at' => $now,
            ]);
        }

        foreach ($onlinePayments as $pay) {
            OrderPayment::create([
                'order_id' => $order->id,
                'mode' => 'ONLINE',
                'bank_id' => $pay['bank_id'],
                'bank_name' => $pay['bank'],
                'amount' => $pay['amount'],
                'source' => 'ORDER_ADVANCE',
                'sort_order' => ++$sortOrder,
                'paid_at' => $now,
            ]);
        }
    }
}

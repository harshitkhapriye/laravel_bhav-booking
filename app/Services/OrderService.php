<?php

namespace App\Services;

use App\Models\Bank;
use App\Models\Customer;
use App\Models\Karigar;
use App\Models\Order;
use App\Models\OrderBill;
use App\Models\OrderItem;
use App\Models\OrderKarigarAssignment;
use App\Models\OrderLog;
use App\Models\OrderPayment;
use Carbon\Carbon;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(protected OrderCalculator $calculator) {}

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
                        'making_weight_basis' => $calc['settings']['making_weight_basis'],
                        'fine_formula' => $calc['settings']['fine_formula'],
                        'amount_round' => $calc['settings']['amount_round'],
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
                'making_weight_basis' => $calc['settings']['making_weight_basis'],
                'fine_formula' => $calc['settings']['fine_formula'],
                'amount_round' => $calc['settings']['amount_round'],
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
                'making_total' => $itemData['making_total'] ?? 0,
                'metal_value' => $itemData['metal_value'] ?? 0,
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

    /**
     * Build eager-loaded query for All Orders list with search & filters.
     *
     * @param  array<string, mixed>  $filters
     */
    public function buildOrderListQuery(array $filters): Builder
    {
        $query = Order::query()->with($this->orderListRelations());
        $this->applyOrderFilters($query, $filters, applyStatusFilter: true);

        return $query->orderByDesc('order_date')->orderByDesc('id');
    }

    /**
     * Build eager-loaded query for Karigar list (latest issued assignment per order + karigar with in-process items).
     *
     * @param  array<string, mixed>  $filters
     */
    public function buildKarigarListQuery(array $filters): Builder
    {
        $latestAssignmentIds = OrderKarigarAssignment::query()
            ->selectRaw('MAX(id)')
            ->where('status', 'issued')
            ->groupBy('order_id', 'karigar_id');

        return OrderKarigarAssignment::query()
            ->whereIn('id', $latestAssignmentIds)
            ->whereHas('order', function (Builder $orderQuery) use ($filters): void {
                $orderQuery->whereHas('items', fn (Builder $iq) => $iq->where('status', 'in_process'));
                $this->applyOrderFilters($orderQuery, $filters, applyStatusFilter: false);
            })
            ->with([
                'karigar',
                'order.customer',
                'order.party',
                'order.bank',
                'order.karigar',
                'order.items',
                'order.payments.bank',
                'order.karigarIssues.karigar',
            ])
            ->orderByDesc(
                Order::select('order_date')
                    ->whereColumn('orders.id', 'order_karigar_assignments.order_id')
                    ->limit(1)
            )
            ->orderByDesc('order_id')
            ->orderByDesc('id');
    }

    /**
     * Build eager-loaded query for Ready-to-Deliver / Billing list (status = 2).
     *
     * @param  array<string, mixed>  $filters
     */
    public function buildBillingListQuery(array $filters): Builder
    {
        $query = Order::query()
            ->with($this->orderListRelations())
            ->where('status', Order::STATUS_READY);

        $this->applyOrderFilters($query, $filters, applyStatusFilter: false);

        return $query->orderByDesc('order_date')->orderByDesc('id');
    }

    /**
     * Soft-delete one or many pending orders inside a DB transaction (all-or-nothing) and log DELETED.
     * Never writes M-PIN or sensitive input to logs.
     *
     * @param  array<int, int>  $orderIds
     * @param  array{ip?: ?string, ua?: ?string}  $meta
     *
     * @throws DomainException
     */
    public function deleteOrders(array $orderIds, ?int $userId = null, array $meta = []): int
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $orderIds), fn (int $id) => $id > 0)));
        if ($ids === []) {
            throw new DomainException('Please select at least one order.', 422);
        }

        return DB::transaction(function () use ($ids, $userId, $meta): int {
            $orders = Order::with(['items', 'bills'])
                ->whereIn('id', $ids)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($orders->count() !== count($ids)) {
                throw new DomainException(
                    count($ids) === 1 ? 'Order not found' : 'One or more selected orders were not found.',
                    404
                );
            }

            $blocked = [];
            foreach ($ids as $id) {
                /** @var Order $order */
                $order = $orders->get($id);
                if (! $this->isOrderDeletable($order)) {
                    $blocked[] = $order->order_unique;
                }
            }

            if ($blocked !== []) {
                $message = count($ids) === 1
                    ? 'This order is with the karigar and cannot be deleted'
                    : 'Cannot delete: '.implode(', ', $blocked).' is with the karigar and cannot be deleted.';

                throw new DomainException($message, 422);
            }

            foreach ($ids as $id) {
                /** @var Order $order */
                $order = $orders->get($id);
                $fromStage = $order->stage;

                OrderLog::create([
                    'order_id' => $order->id,
                    'action' => 'DELETED',
                    'from_stage' => $fromStage,
                    'to_stage' => 'deleted',
                    'old_values' => [
                        'status' => (int) $order->status,
                        'order_unique' => $order->order_unique,
                    ],
                    'new_values' => ['deleted' => true],
                    'remark' => 'Order deleted',
                    'user_id' => $userId,
                    'ip_address' => $meta['ip'] ?? null,
                    'user_agent' => $meta['ua'] ?? null,
                    'created_at' => now(),
                ]);

                $order->delete();
            }

            return count($ids);
        });
    }

    /**
     * Record a PRINTED audit log entry for one or more orders.
     *
     * @param  iterable<int, Order>  $orders
     * @param  array{ip?: ?string, ua?: ?string}  $meta
     */
    public function logPrint(iterable $orders, ?int $userId = null, array $meta = [], bool $isBulk = false): void
    {
        $now = now();
        $remark = $isBulk ? 'Order receipt bulk printed' : 'Order receipt printed';

        foreach ($orders as $order) {
            OrderLog::create([
                'order_id' => $order->id,
                'action' => 'PRINTED',
                'from_stage' => $order->stage,
                'to_stage' => $order->stage,
                'remark' => $remark,
                'user_id' => $userId,
                'ip_address' => $meta['ip'] ?? null,
                'user_agent' => $meta['ua'] ?? null,
                'created_at' => $now,
            ]);
        }
    }

    /**
     * Only pending orders (status = 0) with no progressed items and no bills may be deleted.
     */
    protected function isOrderDeletable(Order $order): bool
    {
        if ((int) $order->status !== Order::STATUS_PENDING) {
            return false;
        }

        $hasProgressedItem = $order->items->contains(
            fn (OrderItem $item) => in_array((string) $item->status, ['in_process', 'received', 'delivered'], true)
        );
        if ($hasProgressedItem) {
            return false;
        }

        return $order->bills->isEmpty();
    }

    /**
     * @return array<int, string>
     */
    protected function orderListRelations(): array
    {
        return [
            'customer',
            'party',
            'bank',
            'karigar',
            'items',
            'payments.bank',
            'karigarIssues.karigar',
            'latestIssue.karigar',
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function applyOrderFilters(Builder $query, array $filters, bool $applyStatusFilter): void
    {
        $kw = trim((string) ($filters['keyword'] ?? ''));
        if ($kw !== '') {
            $like = '%'.addcslashes($kw, '%_\\').'%';
            $query->where(function (Builder $q) use ($like): void {
                $q->where('order_unique', 'like', $like)
                    ->orWhere('custo_name', 'like', $like)
                    ->orWhere('custo_phone', 'like', $like)
                    ->orWhere('remarks', 'like', $like)
                    ->orWhereHas('customer', function (Builder $cq) use ($like): void {
                        $cq->where('name', 'like', $like)
                            ->orWhere('mobile', 'like', $like)
                            ->orWhere('customer_no', 'like', $like);
                    })
                    ->orWhereHas('items', function (Builder $iq) use ($like): void {
                        $iq->where('product_name', 'like', $like)
                            ->orWhere('jewellery_type', 'like', $like)
                            ->orWhere('metal_type', 'like', $like);
                    })
                    ->orWhereHas('karigar', function (Builder $kq) use ($like): void {
                        $kq->where('name', 'like', $like)
                            ->orWhere('phone', 'like', $like);
                    })
                    ->orWhereHas('karigarIssues.karigar', function (Builder $kq) use ($like): void {
                        $kq->where('name', 'like', $like)
                            ->orWhere('phone', 'like', $like);
                    });
            });
        }

        $range = $this->parseDateRange($filters['reportrange'] ?? null);
        if ($range !== null) {
            [$start, $end] = $range;
            $dateField = trim((string) ($filters['date_field'] ?? ''));

            if ($dateField === 'delivery_date') {
                $query->whereBetween('delivery_date', [$start, $end]);
            } elseif ($dateField === 'order_date') {
                $query->whereBetween('order_date', [$start, $end]);
            } else {
                $query->where(function (Builder $dq) use ($start, $end): void {
                    $dq->whereBetween('order_date', [$start, $end])
                        ->orWhereBetween('delivery_date', [$start, $end]);
                });
            }
        }

        if ($applyStatusFilter) {
            $rawStatus = $filters['status'] ?? $filters['stage'] ?? null;
            if ($rawStatus !== null && $rawStatus !== '' && strtolower(trim((string) $rawStatus)) !== 'all') {
                $mappedStatus = $this->mapStatusFilter((string) $rawStatus);
                if ($mappedStatus !== null) {
                    $query->where('status', $mappedStatus);
                }
            }
        }

        $metal = strtoupper(trim((string) ($filters['metal'] ?? '')));
        if ($metal !== '' && $metal !== 'ALL' && in_array($metal, ['GOLD', 'SILVER'], true)) {
            $query->whereHas('items', fn (Builder $iq) => $iq->where('metal_type', $metal));
        }

        if (filter_var($filters['urgent'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $query->where('is_urgent', true);
        }
    }

    protected function mapStatusFilter(string $value): ?int
    {
        return match (strtolower(trim($value))) {
            '0', 'pending', 'order' => Order::STATUS_PENDING,
            '1', 'in_process', 'karigar' => Order::STATUS_IN_PROCESS,
            '2', 'ready', 'completed', 'billing' => Order::STATUS_READY,
            '3', 'delivered' => Order::STATUS_DELIVERED,
            default => null,
        };
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    protected function parseDateRange(mixed $range): ?array
    {
        $range = trim((string) $range);
        if ($range === '' || ! str_contains($range, ' - ')) {
            return null;
        }

        [$rawStart, $rawEnd] = array_pad(explode(' - ', $range, 2), 2, '');
        $start = $this->parseDateValue($rawStart);
        $end = $this->parseDateValue($rawEnd);
        if (! $start || ! $end) {
            return null;
        }

        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }

        return [$start->format('Y-m-d'), $end->format('Y-m-d')];
    }

    protected function parseDateValue(string $value): ?Carbon
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        foreach (['Y/m/d', 'Y-m-d', 'd-m-Y', 'd/m/Y'] as $format) {
            try {
                $dt = Carbon::createFromFormat($format, $value);
                if ($dt && $dt->format($format) === $value) {
                    return $dt->startOfDay();
                }
            } catch (\Throwable) {
                // Try next format.
            }
        }

        try {
            return Carbon::parse($value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Calculate live karigar udhar (issued minus received) from order_karigar_assignments.
     *
     * @return array<string, mixed>
     */
    public function calculateKarigarUdhar(int $karigarId): array
    {
        $assignments = OrderKarigarAssignment::query()
            ->where('karigar_id', $karigarId)
            ->get();

        $issuedGold = 0.0;
        $receivedGold = 0.0;
        $issuedSilver = 0.0;
        $receivedSilver = 0.0;
        $issuedCash = 0.0;
        $totalLabour = 0.0;

        foreach ($assignments as $a) {
            $metal = strtoupper((string) ($a->metal_type ?? 'GOLD'));
            $goldIssuedRow = (float) ($a->fine_issued_gm ?? 0);
            $silverIssuedRow = (float) ($a->fine_issued_silver ?? 0);

            if ($metal === 'SILVER') {
                $issuedSilver += $silverIssuedRow > 0 ? $silverIssuedRow : (float) ($a->approx_fine ?? 0);
                $receivedSilver += (float) ($a->received_fine_wt ?? 0);
            } else {
                $issuedGold += $goldIssuedRow > 0 ? $goldIssuedRow : (float) ($a->approx_fine ?? 0);
                $receivedGold += (float) ($a->received_fine_wt ?? 0);
                if ($silverIssuedRow > 0) {
                    $issuedSilver += $silverIssuedRow;
                }
            }

            $issuedCash += (float) ($a->cash_issued ?? 0) + (float) ($a->online_issued ?? 0);
            $totalLabour += (float) ($a->labour_paid ?? 0);
        }

        $goldBalance = round($issuedGold - $receivedGold, 3);
        $silverBalance = round($issuedSilver - $receivedSilver, 3);
        $cashBalance = round($issuedCash - $totalLabour, 2);

        return [
            'status' => 'success',
            'gold' => abs($goldBalance),
            'gold_status' => $goldBalance >= 0 ? 1 : 0,
            'silver' => abs($silverBalance),
            'silver_status' => $silverBalance >= 0 ? 1 : 0,
            'cash' => abs($cashBalance),
            'cash_status' => $cashBalance >= 0 ? 1 : 0,
            'labour' => round($totalLabour, 2),
            'net' => [
                'gold' => $goldBalance,
                'silver' => $silverBalance,
                'cash' => $cashBalance,
                'labour' => round($totalLabour, 2),
            ],
        ];
    }

    /**
     * Assign selected pending order items to a karigar and record issued material/cash inside a DB transaction.
     *
     * @param  array<string, mixed>  $validated
     * @param  array{ip?: ?string, ua?: ?string}  $meta
     * @return array{issue: OrderKarigarAssignment, assignments: array<int, OrderKarigarAssignment>, created: bool}
     */
    public function issueToKarigar(array $validated, ?int $userId = null, array $meta = []): array
    {
        $requestToken = ! empty($validated['request_token'])
            ? trim((string) $validated['request_token'])
            : null;

        if ($requestToken !== null) {
            $existing = OrderKarigarAssignment::with(['karigar', 'order'])
                ->where('request_token', $requestToken)
                ->first();
            if ($existing) {
                return [
                    'issue' => $existing,
                    'assignments' => [$existing],
                    'created' => false,
                ];
            }
        }

        $karigar = Karigar::findOrFail((int) $validated['karigar_id']);
        $itemIds = $this->normalizeIntIds($validated['selected_item_ids'] ?? []);
        if ($itemIds === []) {
            throw ValidationException::withMessages([
                'selected_item_ids' => ['Please select at least one pending item to assign.'],
            ]);
        }

        $onlineIssued = round(max(0.0, (float) ($validated['online_issued'] ?? 0)), 2);
        $bankId = ! empty($validated['bank_id']) ? (int) $validated['bank_id'] : null;
        if ($onlineIssued > 0 && $bankId === null) {
            throw ValidationException::withMessages([
                'bank_id' => ['Please select a bank for online/bank amount issued.'],
            ]);
        }

        return DB::transaction(function () use ($validated, $karigar, $itemIds, $onlineIssued, $bankId, $requestToken, $userId, $meta): array {
            if ($requestToken !== null) {
                $dup = OrderKarigarAssignment::with(['karigar', 'order'])
                    ->where('request_token', $requestToken)
                    ->first();
                if ($dup) {
                    return [
                        'issue' => $dup,
                        'assignments' => [$dup],
                        'created' => false,
                    ];
                }
            }

            $itemsPreview = OrderItem::whereIn('id', $itemIds)->get(['id', 'order_id']);
            if ($itemsPreview->count() !== count($itemIds)) {
                throw ValidationException::withMessages([
                    'selected_item_ids' => ['One or more selected items were not found.'],
                ]);
            }

            $orderIds = $itemsPreview->pluck('order_id')->unique()->values()->all();
            $orders = Order::whereIn('id', $orderIds)->lockForUpdate()->get()->keyBy('id');
            if ($orders->count() !== count($orderIds)) {
                throw new DomainException('One or more orders were not found.', 404);
            }

            $items = OrderItem::whereIn('id', $itemIds)->lockForUpdate()->get();
            foreach ($items as $item) {
                if ((string) $item->status !== 'pending' || $item->karigar_assignment_id !== null) {
                    throw ValidationException::withMessages([
                        'selected_item_ids' => ["Item '{$item->product_name}' is already assigned and cannot be assigned twice."],
                    ]);
                }
            }

            $grouped = $items->groupBy('order_id');
            $assignments = [];
            $isFirst = true;

            $cashIssued = round(max(0.0, (float) ($validated['cash_issued'] ?? 0)), 2);
            $fineIssuedGold = round(max(0.0, (float) ($validated['fine_issued_gold'] ?? 0)), 3);
            $fineIssuedSilver = round(max(0.0, (float) ($validated['fine_issued_silver'] ?? 0)), 3);
            $deliveryDate = ! empty($validated['delivery_date']) ? (string) $validated['delivery_date'] : null;
            $remark = isset($validated['remark']) ? trim((string) $validated['remark']) : null;

            foreach ($grouped as $orderId => $orderItems) {
                /** @var Order $order */
                $order = $orders->get((int) $orderId);
                $fromStage = $order->stage;
                $oldStatus = (int) $order->status;

                $grossSum = round((float) $orderItems->sum(fn (OrderItem $i) => (float) $i->gross_wt * ($i->qty ?: 1)), 3);
                $lessSum = round((float) $orderItems->sum(fn (OrderItem $i) => (float) $i->less_wt * ($i->qty ?: 1)), 3);
                $netSum = round((float) $orderItems->sum(fn (OrderItem $i) => (float) $i->net_wt * ($i->qty ?: 1)), 3);
                $fineSum = round((float) $orderItems->sum(fn (OrderItem $i) => (float) $i->fine_wt * ($i->qty ?: 1)), 3);
                $firstMetal = strtoupper((string) ($orderItems->first()->metal_type ?? 'GOLD'));
                $avgTouch = $netSum > 0
                    ? round((float) $orderItems->sum(fn (OrderItem $i) => (float) $i->net_wt * ($i->qty ?: 1) * (float) $i->touch) / $netSum, 2)
                    : (float) ($orderItems->first()->touch ?? 0);

                $useApproxGross = $isFirst && isset($validated['approx_weight']) && $validated['approx_weight'] !== '' && $validated['approx_weight'] !== null
                    ? round((float) $validated['approx_weight'], 3) : $grossSum;
                $useApproxLess = $isFirst && isset($validated['less_weight']) && $validated['less_weight'] !== '' && $validated['less_weight'] !== null
                    ? round((float) $validated['less_weight'], 3) : $lessSum;
                $useApproxNet = $isFirst && isset($validated['net_weight']) && $validated['net_weight'] !== '' && $validated['net_weight'] !== null
                    ? round((float) $validated['net_weight'], 3) : $netSum;
                $useTouch = $isFirst && isset($validated['metal_touch']) && $validated['metal_touch'] !== '' && $validated['metal_touch'] !== null
                    ? round((float) $validated['metal_touch'], 2) : $avgTouch;
                $useWastagePer = $isFirst ? round(max(0.0, (float) ($validated['wastage_per'] ?? 0)), 2) : 0.0;
                $useWastageGm = $isFirst ? round(max(0.0, (float) ($validated['wastage_gm'] ?? 0)), 3) : 0.0;
                $useApproxFine = $isFirst && isset($validated['approx_fine']) && $validated['approx_fine'] !== '' && $validated['approx_fine'] !== null
                    ? round((float) $validated['approx_fine'], 3) : $fineSum;

                $orderItemIds = $orderItems->pluck('id')->map(fn ($id) => (int) $id)->values()->all();

                $assignment = OrderKarigarAssignment::create([
                    'order_id' => $order->id,
                    'request_token' => $isFirst ? $requestToken : null,
                    'karigar_id' => $karigar->id,
                    'order_item_id' => $orderItemIds,
                    'metal_type' => $firstMetal,
                    'approx_weight' => $useApproxGross,
                    'less_weight' => $useApproxLess,
                    'net_weight' => $useApproxNet,
                    'metal_touch' => $useTouch,
                    'wastage_per' => $useWastagePer,
                    'wastage_gm' => $useWastageGm,
                    'approx_fine' => $useApproxFine,
                    'fine_issued_gm' => $isFirst ? $fineIssuedGold : 0,
                    'fine_issued_silver' => $isFirst ? $fineIssuedSilver : 0,
                    'cash_issued' => $isFirst ? $cashIssued : 0,
                    'online_issued' => $isFirst ? $onlineIssued : 0,
                    'bank_id' => $isFirst ? $bankId : null,
                    'delivery_date' => $deliveryDate,
                    'status' => 'issued',
                    'remark' => $remark ?: null,
                ]);

                OrderItem::whereIn('id', $orderItemIds)->update([
                    'karigar_assignment_id' => $assignment->id,
                    'status' => 'in_process',
                ]);

                $order->update([
                    'status' => Order::STATUS_IN_PROCESS,
                    'karigar_id' => $karigar->id,
                ]);

                OrderLog::create([
                    'order_id' => $order->id,
                    'action' => 'ASSIGNED',
                    'from_stage' => $fromStage,
                    'to_stage' => 'karigar',
                    'new_values' => [
                        'assignment_id' => $assignment->id,
                        'karigar_id' => $karigar->id,
                        'karigar_name' => $karigar->name,
                        'item_ids' => $orderItemIds,
                        'approx_fine' => $useApproxFine,
                        'fine_issued_gm' => $assignment->fine_issued_gm,
                        'fine_issued_silver' => $assignment->fine_issued_silver,
                    ],
                    'remark' => "Assigned to karigar {$karigar->name}",
                    'user_id' => $userId,
                    'ip_address' => $meta['ip'] ?? null,
                    'user_agent' => $meta['ua'] ?? null,
                    'created_at' => now(),
                ]);

                if ($oldStatus !== Order::STATUS_IN_PROCESS) {
                    OrderLog::create([
                        'order_id' => $order->id,
                        'action' => 'STAGE_CHANGED',
                        'from_stage' => $fromStage,
                        'to_stage' => 'karigar',
                        'old_values' => ['status' => $oldStatus],
                        'new_values' => ['status' => Order::STATUS_IN_PROCESS],
                        'remark' => 'Order moved to karigar',
                        'user_id' => $userId,
                        'ip_address' => $meta['ip'] ?? null,
                        'user_agent' => $meta['ua'] ?? null,
                        'created_at' => now(),
                    ]);
                }

                $assignments[] = $assignment->load(['karigar', 'order']);
                $isFirst = false;
            }

            return [
                'issue' => $assignments[0],
                'assignments' => $assignments,
                'created' => true,
            ];
        });
    }

    /**
     * Receive one or more in-process items from karigar and advance order to ready (2) when all items are received.
     *
     * @param  array<string, mixed>  $validated
     * @param  array{ip?: ?string, ua?: ?string}  $meta
     */
    public function receiveItems(Order $order, array $validated, ?int $userId = null, array $meta = []): Order
    {
        return DB::transaction(function () use ($order, $validated, $userId, $meta): Order {
            $lockedOrder = Order::where('id', $order->id)->lockForUpdate()->firstOrFail();
            $fromStage = $lockedOrder->stage;
            $oldStatus = (int) $lockedOrder->status;
            $oldValues = [
                'total_making' => (float) $lockedOrder->total_making,
                'total_payable' => (float) $lockedOrder->total_payable,
                'balance_due' => (float) $lockedOrder->balance_due,
                'status' => $oldStatus,
            ];

            $itemsPayload = (array) ($validated['items'] ?? []);
            if ($itemsPayload === []) {
                throw ValidationException::withMessages([
                    'items' => ['Please provide at least one item to receive.'],
                ]);
            }

            $snapshotOverrides = [
                'making_weight_basis' => $lockedOrder->making_weight_basis ?? 'gross',
                'fine_formula' => $lockedOrder->fine_formula ?? 'tunch_wastage',
                'amount_round' => $lockedOrder->amount_round ?? 1,
            ];
            $settings = $this->calculator->resolveSettings($snapshotOverrides);

            $orderItems = OrderItem::where('order_id', $lockedOrder->id)->lockForUpdate()->get()->keyBy('id');
            $touchedAssignmentIds = [];
            $assignmentDeltas = [];
            $receivedIds = [];

            foreach ($itemsPayload as $row) {
                $itemId = (int) ($row['order_item_id'] ?? $row['id'] ?? 0);
                /** @var OrderItem|null $item */
                $item = $orderItems->get($itemId);
                if (! $item) {
                    throw ValidationException::withMessages([
                        'items' => ["Order item #{$itemId} does not belong to this order."],
                    ]);
                }
                if ((string) $item->status !== 'in_process') {
                    throw ValidationException::withMessages([
                        'items' => ["Item '{$item->product_name}' is not in process and cannot be received."],
                    ]);
                }

                $qty = max(1, (int) $item->qty);
                $gross = round(max(0.0, (float) ($row['received_gross_wt'] ?? $row['gross_wt'] ?? $item->gross_wt)), 3);
                $less = round(max(0.0, (float) ($row['received_less_wt'] ?? $row['less_wt'] ?? $item->less_wt)), 3);
                if ($less > $gross) {
                    $less = $gross;
                }
                $net = isset($row['received_net_wt']) && $row['received_net_wt'] !== '' && $row['received_net_wt'] !== null
                    ? round(max(0.0, (float) $row['received_net_wt']), 3)
                    : round(max(0.0, $gross - $less), 3);

                $wastageGm = isset($row['wastage_gm']) && $row['wastage_gm'] !== '' && $row['wastage_gm'] !== null
                    ? round(max(0.0, (float) $row['wastage_gm']), 3)
                    : round((float) $item->wastage_per, 3);

                $calcItem = $this->calculator->calculateItem([
                    'metal_type' => $item->metal_type,
                    'jewellery_type' => $item->jewellery_type,
                    'product_name' => $item->product_name,
                    'purity' => $item->purity,
                    'touch' => $item->touch,
                    'size' => $item->size,
                    'qty' => $qty,
                    'gross_wt' => $gross,
                    'less_wt' => $less,
                    'wastage_gm' => $wastageGm,
                    'rate' => $item->rate,
                    'rate_unit' => $item->rate_unit,
                    'making_charge' => $item->making_charge,
                    'making_type' => $item->making_type,
                    'labor_charge' => $item->labor_charge,
                ], $settings);

                $fine = isset($row['received_fine_wt']) && $row['received_fine_wt'] !== '' && $row['received_fine_wt'] !== null
                    ? round(max(0.0, (float) $row['received_fine_wt']), 3)
                    : $calcItem['fine_wt'];

                $metalValue = round($fine * (float) $item->rate * $qty, 2);
                $makingTotal = (float) $calcItem['making_total'];
                $rawTotal = $metalValue + $makingTotal;
                $totalAmount = match ((int) $settings['amount_round']) {
                    10 => round(round($rawTotal / 10, 0, PHP_ROUND_HALF_UP) * 10, 2),
                    1 => round(round($rawTotal, 0, PHP_ROUND_HALF_UP), 2),
                    default => round($rawTotal, 2),
                };

                $labourPaid = round(max(0.0, (float) ($row['labour_paid'] ?? 0)), 2);

                $item->update([
                    'gross_wt' => $gross,
                    'less_wt' => $less,
                    'net_wt' => $net,
                    'wastage_per' => $wastageGm,
                    'wastage_percent' => $net > 0 ? round(($wastageGm / $net) * 100, 2) : 0.00,
                    'fine_wt' => $fine,
                    'making_total' => $makingTotal,
                    'metal_value' => $metalValue,
                    'total_amount' => $totalAmount,
                    'status' => 'received',
                ]);

                $receivedIds[] = $item->id;

                if ($item->karigar_assignment_id) {
                    $aid = (int) $item->karigar_assignment_id;
                    $touchedAssignmentIds[] = $aid;
                    $assignmentDeltas[$aid]['gross'] = ($assignmentDeltas[$aid]['gross'] ?? 0) + ($gross * $qty);
                    $assignmentDeltas[$aid]['less'] = ($assignmentDeltas[$aid]['less'] ?? 0) + ($less * $qty);
                    $assignmentDeltas[$aid]['net'] = ($assignmentDeltas[$aid]['net'] ?? 0) + ($net * $qty);
                    $assignmentDeltas[$aid]['fine'] = ($assignmentDeltas[$aid]['fine'] ?? 0) + ($fine * $qty);
                    $assignmentDeltas[$aid]['labour'] = ($assignmentDeltas[$aid]['labour'] ?? 0) + $labourPaid;
                }
            }

            $touchedAssignmentIds = array_values(array_unique($touchedAssignmentIds));
            if ($touchedAssignmentIds !== []) {
                $assignments = OrderKarigarAssignment::whereIn('id', $touchedAssignmentIds)->lockForUpdate()->get();
                $freshItemsById = OrderItem::where('order_id', $lockedOrder->id)->get()->keyBy('id');

                foreach ($assignments as $assignment) {
                    $d = $assignmentDeltas[$assignment->id] ?? [];
                    $assignedItemIds = is_array($assignment->order_item_id) && $assignment->order_item_id !== []
                        ? array_map('intval', $assignment->order_item_id)
                        : $freshItemsById->where('karigar_assignment_id', $assignment->id)->pluck('id')->all();

                    $allClosed = true;
                    foreach ($assignedItemIds as $aid) {
                        $it = $freshItemsById->get($aid);
                        if ($it && ! in_array((string) $it->status, ['received', 'delivered'], true)) {
                            $allClosed = false;
                            break;
                        }
                    }

                    $assignment->update([
                        'received_gross_wt' => round((float) $assignment->received_gross_wt + (float) ($d['gross'] ?? 0), 3),
                        'received_less_wt' => round((float) $assignment->received_less_wt + (float) ($d['less'] ?? 0), 3),
                        'received_net_wt' => round((float) $assignment->received_net_wt + (float) ($d['net'] ?? 0), 3),
                        'received_fine_wt' => round((float) $assignment->received_fine_wt + (float) ($d['fine'] ?? 0), 3),
                        'labour_paid' => round((float) $assignment->labour_paid + (float) ($d['labour'] ?? 0), 2),
                        'status' => $allClosed ? 'received' : 'issued',
                        'received_at' => $allClosed ? now() : $assignment->received_at,
                    ]);
                }
            }

            // Recompute order totals from updated items & saved misc/advances
            $freshItems = OrderItem::where('order_id', $lockedOrder->id)->get();
            $newTotalMaking = round((float) $freshItems->sum('making_total'), 2);
            $newItemsTotal = round((float) $freshItems->sum('total_amount'), 2);
            $newTotalPayable = round($newItemsTotal + (float) $lockedOrder->misc_charges, 2);
            $totalAdvance = round((float) $lockedOrder->cash_adv + (float) $lockedOrder->online_adv + (float) $lockedOrder->metal_adv_amount, 2);
            $newBalanceDue = round($newTotalPayable - $totalAdvance, 2);

            $allOrderItemsReceived = $freshItems->isNotEmpty()
                && $freshItems->every(fn (OrderItem $i) => in_array((string) $i->status, ['received', 'delivered'], true));

            $newStatus = $allOrderItemsReceived ? Order::STATUS_READY : Order::STATUS_IN_PROCESS;

            $lockedOrder->update([
                'total_making' => $newTotalMaking,
                'total_payable' => $newTotalPayable,
                'balance_due' => $newBalanceDue,
                'status' => $newStatus,
            ]);

            OrderLog::create([
                'order_id' => $lockedOrder->id,
                'action' => 'RECEIVED',
                'from_stage' => $fromStage,
                'to_stage' => $lockedOrder->fresh()->stage,
                'old_values' => $oldValues,
                'new_values' => [
                    'received_item_ids' => $receivedIds,
                    'total_making' => $newTotalMaking,
                    'total_payable' => $newTotalPayable,
                    'balance_due' => $newBalanceDue,
                    'status' => $newStatus,
                ],
                'remark' => trim((string) ($validated['remark'] ?? '')) ?: 'Item(s) received from karigar',
                'user_id' => $userId,
                'ip_address' => $meta['ip'] ?? null,
                'user_agent' => $meta['ua'] ?? null,
                'created_at' => now(),
            ]);

            if ($oldStatus !== $newStatus && $newStatus === Order::STATUS_READY) {
                OrderLog::create([
                    'order_id' => $lockedOrder->id,
                    'action' => 'STAGE_CHANGED',
                    'from_stage' => $fromStage,
                    'to_stage' => 'billing',
                    'old_values' => ['status' => $oldStatus],
                    'new_values' => ['status' => $newStatus],
                    'remark' => 'All items received; ready for billing',
                    'user_id' => $userId,
                    'ip_address' => $meta['ip'] ?? null,
                    'user_agent' => $meta['ua'] ?? null,
                    'created_at' => now(),
                ]);
            }

            return $lockedOrder->load(['items.karigarAssignment.karigar', 'payments.bank', 'customer', 'karigarIssues.karigar']);
        });
    }

    /**
     * Create final bill and deliver a ready (status 2) order inside a DB transaction.
     *
     * @param  array<string, mixed>  $validated
     * @param  array{ip?: ?string, ua?: ?string}  $meta
     * @return array{bill: OrderBill, created: bool}
     */
    public function billAndDeliver(Order $order, array $validated, ?int $userId = null, array $meta = []): array
    {
        $requestToken = ! empty($validated['request_token'])
            ? trim((string) $validated['request_token'])
            : null;

        if ($requestToken !== null) {
            $existing = OrderBill::with(['order.items', 'order.customer', 'order.payments.bank', 'bank'])
                ->where('request_token', $requestToken)
                ->first();
            if ($existing) {
                return ['bill' => $existing, 'created' => false];
            }
        }

        $maxRetries = 3;
        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                $result = DB::transaction(function () use ($order, $validated, $requestToken, $userId, $meta): array {
                    if ($requestToken !== null) {
                        $dup = OrderBill::with(['order.items', 'order.customer', 'order.payments.bank', 'bank'])
                            ->where('request_token', $requestToken)
                            ->first();
                        if ($dup) {
                            return ['bill' => $dup, 'created' => false];
                        }
                    }

                    $lockedOrder = Order::with(['items', 'payments', 'bills'])
                        ->where('id', $order->id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($lockedOrder->bills->isNotEmpty() || (int) $lockedOrder->status === Order::STATUS_DELIVERED) {
                        throw ValidationException::withMessages([
                            'order' => ['This order has already been billed.'],
                        ]);
                    }

                    if ((int) $lockedOrder->status !== Order::STATUS_READY) {
                        throw ValidationException::withMessages([
                            'order' => ['Order must be ready (status 2) before billing.'],
                        ]);
                    }

                    $itemsTotal = round((float) $lockedOrder->items->sum('total_amount'), 2);
                    $miscCharges = round((float) $lockedOrder->misc_charges, 2);
                    $grossTotal = round($itemsTotal + $miscCharges, 2);

                    $discount = round(max(0.0, (float) ($validated['discount'] ?? 0)), 2);
                    if ($discount > $grossTotal) {
                        throw ValidationException::withMessages([
                            'discount' => ['Discount cannot exceed total amount.'],
                        ]);
                    }

                    $totalAmount = round($grossTotal - $discount, 2);

                    $orderAdvanceCashOnline = $lockedOrder->payments
                        ->where('source', 'ORDER_ADVANCE')
                        ->sum('amount');
                    if ((float) $orderAdvanceCashOnline <= 0) {
                        $orderAdvanceCashOnline = (float) $lockedOrder->cash_adv + (float) $lockedOrder->online_adv;
                    }
                    $advanceAdjusted = round((float) $orderAdvanceCashOnline + (float) $lockedOrder->metal_adv_amount, 2);

                    $cashPaid = round(max(0.0, (float) ($validated['cash_paid'] ?? 0)), 2);
                    $onlinePayments = $this->normalizeBillOnlinePayments($validated);
                    $onlinePaid = round((float) collect($onlinePayments)->sum('amount'), 2);
                    $paidNow = round($cashPaid + $onlinePaid, 2);

                    $balance = round($totalAmount - $advanceAdjusted - $paidNow, 2);
                    $allowRefund = (bool) ($validated['allow_refund'] ?? false);
                    if ($balance < 0 && ! $allowRefund) {
                        throw ValidationException::withMessages([
                            'paid_now' => ['Payment exceeds remaining balance.'],
                        ]);
                    }

                    $paymentMode = match (true) {
                        $cashPaid > 0 && $onlinePaid > 0 => 'BOTH',
                        $onlinePaid > 0 => 'ONLINE',
                        $cashPaid > 0 => 'CASH',
                        default => null,
                    };
                    $primaryBankId = $this->resolvePrimaryBankId($onlinePayments, $validated['bank_id'] ?? null);
                    $billDate = ! empty($validated['bill_date'])
                        ? (string) $validated['bill_date']
                        : now('Asia/Kolkata')->format('Y-m-d');

                    $bill = OrderBill::create([
                        'order_id' => $lockedOrder->id,
                        'bill_no' => OrderBill::nextBillNo(true),
                        'request_token' => $requestToken,
                        'bill_date' => $billDate,
                        'items_total' => $itemsTotal,
                        'misc_charges' => $miscCharges,
                        'discount' => $discount,
                        'total_amount' => $totalAmount,
                        'advance_adjusted' => $advanceAdjusted,
                        'paid_now' => $paidNow,
                        'payment_mode' => $paymentMode,
                        'bank_id' => $primaryBankId,
                        'balance' => $balance,
                        'remark' => isset($validated['remark']) ? trim((string) $validated['remark']) : null,
                    ]);

                    $now = now();
                    $sortOrder = (int) $lockedOrder->payments->max('sort_order');
                    if ($cashPaid > 0) {
                        OrderPayment::create([
                            'order_id' => $lockedOrder->id,
                            'mode' => 'CASH',
                            'bank_id' => null,
                            'bank_name' => null,
                            'amount' => $cashPaid,
                            'source' => 'SALE_SETTLEMENT',
                            'sort_order' => ++$sortOrder,
                            'paid_at' => $now,
                        ]);
                    }
                    foreach ($onlinePayments as $pay) {
                        OrderPayment::create([
                            'order_id' => $lockedOrder->id,
                            'mode' => 'ONLINE',
                            'bank_id' => $pay['bank_id'],
                            'bank_name' => $pay['bank'],
                            'amount' => $pay['amount'],
                            'source' => 'SALE_SETTLEMENT',
                            'sort_order' => ++$sortOrder,
                            'paid_at' => $now,
                        ]);
                    }

                    OrderItem::where('order_id', $lockedOrder->id)->update(['status' => 'delivered']);
                    $lockedOrder->update([
                        'total_payable' => $totalAmount,
                        'balance_due' => $balance,
                        'status' => Order::STATUS_DELIVERED,
                    ]);

                    OrderLog::create([
                        'order_id' => $lockedOrder->id,
                        'action' => 'BILLED',
                        'from_stage' => 'billing',
                        'to_stage' => 'delivered',
                        'new_values' => [
                            'bill_id' => $bill->id,
                            'bill_no' => $bill->bill_no,
                            'total_amount' => $totalAmount,
                            'advance_adjusted' => $advanceAdjusted,
                            'paid_now' => $paidNow,
                            'balance' => $balance,
                        ],
                        'remark' => "Billed ({$bill->bill_no}) and delivered",
                        'user_id' => $userId,
                        'ip_address' => $meta['ip'] ?? null,
                        'user_agent' => $meta['ua'] ?? null,
                        'created_at' => $now,
                    ]);

                    OrderLog::create([
                        'order_id' => $lockedOrder->id,
                        'action' => 'STAGE_CHANGED',
                        'from_stage' => 'billing',
                        'to_stage' => 'delivered',
                        'old_values' => ['status' => Order::STATUS_READY],
                        'new_values' => ['status' => Order::STATUS_DELIVERED],
                        'remark' => 'Order delivered to customer',
                        'user_id' => $userId,
                        'ip_address' => $meta['ip'] ?? null,
                        'user_agent' => $meta['ua'] ?? null,
                        'created_at' => $now,
                    ]);

                    return [
                        'bill' => $bill->load(['order.items', 'order.customer', 'order.payments.bank', 'bank']),
                        'created' => true,
                    ];
                });

                return $result;
            } catch (UniqueConstraintViolationException|QueryException $e) {
                $isUnique = $e instanceof UniqueConstraintViolationException
                    || ((string) $e->getCode() === '23000');

                if ($isUnique && $requestToken !== null && str_contains($e->getMessage(), 'request_token')) {
                    $dup = OrderBill::with(['order.items', 'order.customer', 'order.payments.bank', 'bank'])
                        ->where('request_token', $requestToken)
                        ->first();
                    if ($dup) {
                        return ['bill' => $dup, 'created' => false];
                    }
                }

                if ($isUnique && $attempt < $maxRetries) {
                    continue;
                }

                throw $e;
            }
        }

        throw new \RuntimeException('Unable to allocate unique bill number.');
    }

    /**
     * @return array<int, int>
     */
    protected function normalizeIntIds(mixed $raw): array
    {
        if (is_array($raw)) {
            $candidates = $raw;
        } elseif (is_scalar($raw) && trim((string) $raw) !== '') {
            $candidates = explode(',', (string) $raw);
        } else {
            $candidates = [];
        }

        return array_values(array_unique(array_filter(
            array_map(static fn ($v) => (int) trim((string) $v), $candidates),
            static fn (int $id) => $id > 0
        )));
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<int, array{amount: float, bank_id: ?int, bank: ?string}>
     */
    protected function normalizeBillOnlinePayments(array $validated): array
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

        $fallbackOnline = round(max(0.0, (float) ($validated['online_paid'] ?? 0)), 2);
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
}

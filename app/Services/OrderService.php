<?php

namespace App\Services;

use App\Models\Bank;
use App\Models\Customer;
use App\Models\Order;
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
                    : 'Cannot delete: ' . implode(', ', $blocked) . ' is with the karigar and cannot be deleted.';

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
            $like = '%' . addcslashes($kw, '%_\\') . '%';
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
}

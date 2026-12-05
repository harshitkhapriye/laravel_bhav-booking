<?php

namespace App\Http\Controllers\Vendor\Order;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderRequest;
use App\Models\Banking;
use App\Models\Customer;
use App\Models\DailyRate;
use App\Models\JewelleryType;
use App\Models\Karigar;
use App\Models\Order;
use App\Models\OrderBill;
use App\Models\OrderItem;
use App\Models\OrderKarigarAssignment;
use App\Models\OrderSetting;
use App\Services\OrderService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(protected OrderService $orderService)
    {
    }

    /**
     * Order receive list page (board view + AJAX paginated listbody).
     */
    public function list(Request $request): View|JsonResponse
    {
        if ($request->ajax() || $request->wantsJson()) {
            OrderSetting::forShop();

            $filters = $request->only(['keyword', 'reportrange', 'date_field', 'status', 'stage', 'metal', 'urgent']);
            $orders = $this->orderService
                ->buildOrderListQuery($filters)
                ->paginate($this->resolvePerPage($request))
                ->withQueryString();

            return response()->json([
                'status' => 'success',
                'html' => view('vendors.orders.receive.listbody', ['orders' => $orders])->render(),
                'paging' => $orders->links('pagination::bootstrap-4')->render(),
            ]);
        }

        return view('vendors.orders.receive.list', [
            'orders' => collect(),
        ]);
    }

    /**
     * Karigar assign list page (board view + AJAX paginated process/table_disp).
     */
    public function karigarList(Request $request): View|JsonResponse
    {
        if ($request->ajax() || $request->wantsJson()) {
            OrderSetting::forShop();

            $filters = $request->only(['keyword', 'reportrange', 'date_field', 'metal', 'urgent']);
            $orders = $this->orderService
                ->buildKarigarListQuery($filters)
                ->paginate($this->resolvePerPage($request))
                ->withQueryString();

            return response()->json([
                'status' => 'success',
                'html' => view('vendors.orders.process.table_disp', ['orders' => $orders])->render(),
                'paging' => $orders->links('pagination::bootstrap-4')->render(),
            ]);
        }

        return view('vendors.orders.process.list', [
            'orders' => collect(),
        ]);
    }

    /**
     * Ready to deliver / billing list page (board view + AJAX paginated billing/table_disp).
     */
    public function billingList(Request $request): View|JsonResponse
    {
        if ($request->ajax() || $request->wantsJson()) {
            OrderSetting::forShop();

            $filters = $request->only(['keyword', 'reportrange', 'date_field', 'metal', 'urgent']);
            $orders = $this->orderService
                ->buildBillingListQuery($filters)
                ->paginate($this->resolvePerPage($request))
                ->withQueryString();

            return response()->json([
                'status' => 'success',
                'html' => view('vendors.orders.billing.table_disp', ['orders' => $orders])->render(),
                'paging' => $orders->links('pagination::bootstrap-4')->render(),
            ]);
        }

        return view('vendors.orders.billing.index', [
            'orders' => collect(),
        ]);
    }

    /**
     * Show create order form, or return jewellery types/products when queried via AJAX.
     */
    public function create(Request $request): View|JsonResponse
    {
        if (($request->ajax() || $request->wantsJson()) && $request->has('metal')) {
            $metal = strtoupper(trim((string) $request->query('metal', 'GOLD')));
            $typeFilter = trim((string) $request->query('jewellery_type', ''));

            if ($typeFilter !== '') {
                $type = JewelleryType::with(['products' => fn ($q) => $q->orderBy('item_name')])
                    ->where('metal', $metal)
                    ->where('name', $typeFilter)
                    ->first();

                $products = $type
                    ? $type->products->map(fn ($p) => [
                        'id' => $p->id,
                        'item_name' => $p->item_name,
                        'tounch' => $p->tounch,
                        'karet' => $p->karet,
                        'wastage' => $p->wastage,
                        'labour_value' => $p->labour_value,
                    ])->values()->all()
                    : [];

                return response()->json([
                    'status' => 'success',
                    'products' => [$typeFilter => $products],
                ]);
            }

            $types = JewelleryType::with(['products' => fn ($q) => $q->orderBy('item_name')])
                ->where('metal', $metal)
                ->orderBy('name')
                ->get();

            $productsMap = [];
            foreach ($types as $type) {
                $productsMap[$type->name] = $type->products->map(fn ($p) => [
                    'id' => $p->id,
                    'item_name' => $p->item_name,
                    'tounch' => $p->tounch,
                    'karet' => $p->karet,
                    'wastage' => $p->wastage,
                    'labour_value' => $p->labour_value,
                ])->values()->all();
            }

            return response()->json([
                'status' => 'success',
                'types' => $types->pluck('name')->values(),
                'products' => $productsMap,
            ]);
        }

        return view('vendors.orders.receive.create', [
            'banks' => $this->activeBanks(),
            'rates' => $this->formattedRates(),
        ]);
    }

    /**
     * Store a newly created order.
     */
    public function store(StoreOrderRequest $request): JsonResponse
    {
        $result = $this->orderService->create($request->validated(), auth()->id());

        return response()->json([
            'status' => 'success',
            'message' => 'Order created successfully.',
            'order_id' => $result['order']->id,
        ], $result['created'] ? 201 : 200);
    }

    /**
     * Show edit order form with eager-loaded relations (no N+1).
     */
    public function edit(Order $order): View
    {
        $order->load(['items.karigarAssignment.karigar', 'payments', 'customer']);
        $order->setRelation('party', $order->customer);

        return view('vendors.orders.receive.create', [
            'order' => $order,
            'banks' => $this->activeBanks(),
            'rates' => $this->formattedRates(),
        ]);
    }

    /**
     * Update an existing pending order.
     */
    public function update(UpdateOrderRequest $request, Order $order): JsonResponse
    {
        $updated = $this->orderService->update($order, $request->validated(), auth()->id());

        return response()->json([
            'status' => 'success',
            'message' => 'Order updated successfully.',
            'order_id' => $updated->id,
        ]);
    }

    /**
     * Search customers/suppliers across name, mobile, and customer_no.
     */
    public function searchParty(Request $request): JsonResponse
    {
        $keyword = trim((string) ($request->query('keyword', $request->query('q', ''))));
        if ($keyword === '') {
            return response()->json([]);
        }

        $customers = Customer::query()
            ->select(['id', 'customer_no', 'name', 'mobile', 'party_type'])
            ->where(function ($q) use ($keyword) {
                $q->where('name', 'LIKE', "%{$keyword}%")
                    ->orWhere('mobile', 'LIKE', "{$keyword}%")
                    ->orWhere('customer_no', 'LIKE', "{$keyword}%");
            })
            ->orderBy('name')
            ->limit(15)
            ->get()
            ->map(fn (Customer $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'mobile' => $c->mobile,
                'num' => $c->customer_no,
                'type' => $c->party_type === 'SUPPLIER' ? 's' : 'c',
            ]);

        return response()->json($customers);
    }

    /**
     * Return party udhar summary expected by the order form.
     */
    public function getUdhar(Customer $customer): JsonResponse
    {
        return response()->json([
            'cash' => 0,
            'cash_status' => 0,
            'gold' => 0,
            'gold_status' => 0,
            'silver' => 0,
            'silver_status' => 0,
        ]);
    }

    /**
     * Return current bullion rates from daily_rates.
     */
    public function currentRates(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'rates' => $this->formattedRates(),
        ]);
    }

    /**
     * Return districts list for a given state from config/india_locations.php.
     */
    public function getDistricts(Request $request): JsonResponse
    {
        $state = trim((string) $request->query('state', ''));
        $districts = $state !== '' ? (array) config("india_locations.districts.{$state}", []) : [];

        return response()->json(array_map(static fn (string $name) => [
            'code' => $name,
            'name' => $name,
        ], $districts));
    }

    /**
     * Render order detail modal body with items, payments, metal advance, stage, and logs.
     */
    public function detail(Order $order): View
    {
        $order->loadMissing([
            'customer',
            'party',
            'bank',
            'karigar',
            'items',
            'payments.bank',
            'karigarIssues.karigar',
            'latestIssue.karigar',
            'logs',
        ]);
        OrderSetting::forShop();

        return view('vendors.orders.receive.modals.detail_content', [
            'order' => $order,
        ]);
    }

    /**
     * Soft-delete a single pending order after verifying the M-PIN.
     */
    public function destroy(Request $request, Order $order): JsonResponse|RedirectResponse
    {
        if ($errorResponse = $this->guardDeleteMpin($request)) {
            return $errorResponse;
        }

        try {
            $this->orderService->deleteOrders([$order->id], auth()->id(), [
                'ip' => $request->ip(),
                'ua' => $request->userAgent(),
            ]);
        } catch (DomainException $e) {
            return $this->deleteErrorResponse($request, $e->getMessage(), $this->domainErrorStatus($e));
        }

        return $this->deleteSuccessResponse($request, 'Order deleted successfully.');
    }

    /**
     * Bulk soft-delete up to 50 pending orders (all-or-nothing) after verifying the M-PIN.
     */
    public function bulkDelete(Request $request): JsonResponse|RedirectResponse
    {
        $ids = $this->parseOrderIds($request);
        if ($ids === []) {
            return $this->deleteErrorResponse($request, 'Please select at least one order.', 422);
        }
        if (count($ids) > 50) {
            return $this->deleteErrorResponse($request, 'Maximum 50 orders can be deleted at once.', 422);
        }

        if ($errorResponse = $this->guardDeleteMpin($request)) {
            return $errorResponse;
        }

        try {
            $count = $this->orderService->deleteOrders($ids, auth()->id(), [
                'ip' => $request->ip(),
                'ua' => $request->userAgent(),
            ]);
        } catch (DomainException $e) {
            return $this->deleteErrorResponse($request, $e->getMessage(), $this->domainErrorStatus($e));
        }

        return $this->deleteSuccessResponse($request, "{$count} order(s) deleted successfully.");
    }

    /**
     * Render single order receipt and write a PRINTED audit log.
     */
    public function print(Request $request, Order $order): View
    {
        $order->loadMissing([
            'customer',
            'party',
            'bank',
            'karigar',
            'items',
            'payments.bank',
            'karigarIssues.karigar',
            'latestIssue.karigar',
        ]);

        $this->orderService->logPrint([$order], auth()->id(), [
            'ip' => $request->ip(),
            'ua' => $request->userAgent(),
        ]);

        $party = $order->party ?? $order->customer;
        $partyType = $order->custo_type === 's' ? 'Supplier' : 'Customer';
        $partyName = $party
            ? ($order->custo_type === 's' ? ($party->supplier_name ?? $party->name) : ($party->custo_full_name ?? $party->name))
            : ($order->custo_name ?? 'Walk-in Customer');
        $partyPhone = $party
            ? ($party->custo_fone ?? $party->mobile ?? 'N/A')
            : ($order->custo_phone ?? 'N/A');
        $partyAddress = $party?->address ?? 'N/A';

        return view('vendors.orders.receive.print', compact(
            'order',
            'partyName',
            'partyPhone',
            'partyAddress',
            'partyType'
        ));
    }

    /**
     * Render bulk print sheet (max 50 orders) and write PRINTED audit logs.
     */
    public function bulkPrint(Request $request): View|JsonResponse|RedirectResponse
    {
        $ids = $this->parseOrderIds($request);
        if ($ids === []) {
            if ($this->wantsJsonResponse($request)) {
                return response()->json(['status' => 'error', 'message' => 'Please select at least one order to print.'], 422);
            }

            return redirect()->back()->with('error', 'Please select at least one order to print.');
        }

        if (count($ids) > 50) {
            if ($this->wantsJsonResponse($request)) {
                return response()->json(['status' => 'error', 'message' => 'Maximum 50 orders can be printed at once.'], 422);
            }

            return redirect()->back()->with('error', 'Maximum 50 orders can be printed at once.');
        }

        $orders = Order::query()
            ->with(['customer', 'party', 'bank', 'karigar', 'items', 'payments.bank'])
            ->whereIn('id', $ids)
            ->orderByDesc('order_date')
            ->orderByDesc('id')
            ->get();

        if ($orders->isEmpty()) {
            abort(404, 'Orders not found');
        }

        $this->orderService->logPrint($orders, auth()->id(), [
            'ip' => $request->ip(),
            'ua' => $request->userAgent(),
        ], true);

        return view('vendors.orders.receive.bulk_print', [
            'orders' => $orders,
        ]);
    }

    /**
     * Placeholder response for order module routes scheduled for later phases.
     */
    public function comingLater(Request $request): JsonResponse|Response
    {
        if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Coming in a later phase',
            ], 501);
        }

        return response()->view('vendors.orders.coming_soon', [], 501);
    }

    protected function resolvePerPage(Request $request): int
    {
        $entries = (int) $request->query('entries', 10);

        if ($entries <= 0) {
            return 10;
        }

        return min(1000, $entries);
    }

    /**
     * @return array<int, int>
     */
    protected function parseOrderIds(Request $request): array
    {
        $rawIds = $request->input('ids');
        $rawCsv = $request->input('ids_csv');

        $candidates = [];
        if (is_array($rawIds)) {
            $candidates = $rawIds;
        } elseif (is_scalar($rawIds) && trim((string) $rawIds) !== '') {
            $candidates = explode(',', (string) $rawIds);
        } elseif (is_scalar($rawCsv) && trim((string) $rawCsv) !== '') {
            $candidates = explode(',', (string) $rawCsv);
        }

        return array_values(array_unique(array_filter(
            array_map(static fn ($val) => (int) trim((string) $val), $candidates),
            static fn (int $id) => $id > 0
        )));
    }

    protected function guardDeleteMpin(Request $request): JsonResponse|RedirectResponse|null
    {
        $rateKey = 'order-delete-mpin:' . (auth()->id() ?? 'guest') . '|' . (string) $request->ip();

        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            return $this->deleteErrorResponse($request, 'Too many attempts, try again later', 429);
        }

        $pin = trim((string) $request->input('mpin', ''));
        if ($pin === '' || ! OrderSetting::checkDeleteMpin($pin)) {
            RateLimiter::hit($rateKey, 600);

            return $this->deleteErrorResponse($request, 'Incorrect M-PIN', 422);
        }

        RateLimiter::clear($rateKey);

        return null;
    }

    protected function wantsJsonResponse(Request $request): bool
    {
        return $request->expectsJson() || $request->ajax() || $request->wantsJson();
    }

    protected function domainErrorStatus(DomainException $e): int
    {
        $code = (int) $e->getCode();

        return in_array($code, [404, 422], true) ? $code : 422;
    }

    protected function deleteSuccessResponse(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if ($this->wantsJsonResponse($request)) {
            return response()->json([
                'status' => 'success',
                'message' => $message,
            ]);
        }

        return redirect()->route('vendor.orders.list')->with('success', $message);
    }

    protected function deleteErrorResponse(Request $request, string $message, int $status): JsonResponse|RedirectResponse
    {
        if ($this->wantsJsonResponse($request)) {
            return response()->json([
                'status' => 'error',
                'message' => $message,
            ], $status);
        }

        return redirect()->back()->with('error', $message)->withErrors(['mpin' => $message]);
    }

    protected function activeBanks()
    {
        return Banking::query()
            ->where('shop_id', (int) config('shop.id', 1))
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    /**
     * @return array{gold: float, silver: float}
     */
    protected function formattedRates(): array
    {
        $rates = DailyRate::getTodayRates();

        return [
            'gold' => (float) ($rates['GOLD']['rate'] ?? 0),
            'silver' => (float) ($rates['SILVER']['rate'] ?? 0),
        ];
    }

    /**
     * Search karigars by name or phone for the Assign Karigar modal.
     */
    public function karigarsSearch(Request $request): JsonResponse
    {
        $keyword = trim((string) ($request->query('keyword', $request->query('q', ''))));

        $karigars = Karigar::query()
            ->where('shop_id', (int) config('shop.id', 1))
            ->when($keyword !== '', function ($q) use ($keyword): void {
                $like = '%' . addcslashes($keyword, '%_\\') . '%';
                $q->where(function ($sub) use ($like): void {
                    $sub->where('name', 'like', $like)
                        ->orWhere('phone', 'like', $like)
                        ->orWhere('specialty', 'like', $like);
                });
            })
            ->orderBy('name')
            ->limit(25)
            ->get();

        $html = '';
        if ($karigars->isEmpty()) {
            $html = '<div class="text-center text-muted py-4 fw-700">No karigars found. Click "Add Karigar" to create one.</div>';
        } else {
            foreach ($karigars as $k) {
                $safeId = (int) $k->id;
                $safeName = e($k->name);
                $jsName = e(json_encode($k->name));
                $safePhone = e($k->phone ?? 'N/A');
                $safeSpec = $k->specialty ? '<span class="badge badge-light border text-muted ml-2">' . e($k->specialty) . '</span>' : '';
                $html .= '<div class="karigar-item p-3 mb-2 border rounded d-flex justify-content-between align-items-center" style="cursor:pointer;border-radius:12px!important;" onclick="assignToKarigar(' . $safeId . ', ' . $jsName . ')">'
                    . '<div><div class="fw-800 text-dark">' . $safeName . $safeSpec . '</div>'
                    . '<div class="small text-muted"><i class="fa fa-phone-alt mr-1"></i>' . $safePhone . '</div></div>'
                    . '<button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-800">Select</button>'
                    . '</div>';
            }
        }

        return response()->json([
            'status' => 'success',
            'html' => $html,
            'karigars' => $karigars->map(fn (Karigar $k) => [
                'id' => $k->id,
                'name' => $k->name,
                'phone' => $k->phone,
                'mobile' => $k->phone,
                'specialty' => $k->specialty,
            ])->values(),
        ]);
    }

    /**
     * Store a new karigar (blocks duplicate active mobile/phone).
     */
    public function karigarsStore(Request $request): JsonResponse
    {
        $phoneInput = preg_replace('/\D+/', '', (string) $request->input('phone', $request->input('mobile', '')));
        $request->merge(['phone' => $phoneInput]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'digits:10', Rule::unique('karigars', 'phone')->whereNull('deleted_at')],
            'email' => ['nullable', 'email', 'max:150'],
            'specialty' => ['nullable', 'string', 'max:255'],
            'state_id' => ['nullable', 'string', 'max:50'],
            'dist_id' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
            'pin_code' => ['nullable', 'digits:6'],
            'adhar' => ['nullable', 'digits:12'],
            'pan' => ['nullable', 'string', 'max:20'],
            'gst_num' => ['nullable', 'string', 'max:20'],
        ], [
            'phone.unique' => 'A karigar with this mobile number already exists.',
        ]);

        $karigar = Karigar::create([
            'shop_id' => (int) config('shop.id', 1),
            'name' => trim($validated['name']),
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? null,
            'specialty' => $validated['specialty'] ?? null,
            'state_id' => $validated['state_id'] ?? null,
            'dist_id' => $validated['dist_id'] ?? null,
            'address' => $validated['address'] ?? null,
            'pin_code' => $validated['pin_code'] ?? null,
            'adhar' => $validated['adhar'] ?? null,
            'pan' => $validated['pan'] ?? null,
            'gst_num' => $validated['gst_num'] ?? null,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Karigar added successfully.',
            'karigar' => [
                'id' => $karigar->id,
                'name' => $karigar->name,
                'phone' => $karigar->phone,
                'mobile' => $karigar->phone,
                'specialty' => $karigar->specialty,
            ],
        ], 201);
    }

    /**
     * Return order items/samples for the Issue Material modal.
     */
    public function karigarsSamples(Request $request): JsonResponse
    {
        $raw = $request->query('order_ids', $request->query('order_id', ''));
        $orderIds = array_values(array_unique(array_filter(
            array_map(static fn ($v) => (int) trim((string) $v), is_array($raw) ? $raw : explode(',', (string) $raw)),
            static fn (int $id) => $id > 0
        )));

        if ($orderIds === []) {
            return response()->json(['status' => 'success', 'samples' => []]);
        }

        $samples = OrderItem::with(['order:id,order_unique'])
            ->whereIn('order_id', $orderIds)
            ->orderBy('order_id')
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'status' => 'success',
            'samples' => $samples,
        ]);
    }

    /**
     * Assign selected pending items and issue metal/cash to a karigar.
     */
    public function karigarsIssue(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_id' => ['nullable'],
            'karigar_id' => ['required', 'integer', 'exists:karigars,id'],
            'selected_item_ids' => ['required'],
            'approx_weight' => ['nullable', 'numeric', 'min:0'],
            'less_weight' => ['nullable', 'numeric', 'min:0'],
            'net_weight' => ['nullable', 'numeric', 'min:0'],
            'metal_touch' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'wastage_per' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'wastage_gm' => ['nullable', 'numeric', 'min:0'],
            'approx_fine' => ['nullable', 'numeric', 'min:0'],
            'fine_issued_gold' => ['nullable', 'numeric', 'min:0'],
            'fine_issued_silver' => ['nullable', 'numeric', 'min:0'],
            'cash_issued' => ['nullable', 'numeric', 'min:0'],
            'online_issued' => ['nullable', 'numeric', 'min:0'],
            'bank_id' => ['nullable', 'integer', 'exists:banks,id'],
            'delivery_date' => ['nullable', 'date'],
            'remark' => ['nullable', 'string', 'max:500'],
            'request_token' => ['nullable', 'string', 'max:64'],
        ]);

        $result = $this->orderService->issueToKarigar($validated, auth()->id(), [
            'ip' => $request->ip(),
            'ua' => $request->userAgent(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => $result['created'] ? 'Work assigned to karigar successfully.' : 'Work already assigned to karigar.',
            'issue' => $result['issue'],
        ], $result['created'] ? 201 : 200);
    }

    /**
     * Return live karigar udhar calculated from assignments (issued minus received, plus labour).
     */
    public function karigarUdhar(Karigar $karigar): JsonResponse
    {
        return response()->json($this->orderService->calculateKarigarUdhar($karigar->id));
    }

    /**
     * Render karigar assignment slip using print.blade.php.
     */
    public function assignPrint(Request $request, OrderKarigarAssignment $assignment): View
    {
        $assignment->loadMissing([
            'karigar',
            'order.customer',
            'order.party',
            'order.items',
            'order.bank',
        ]);

        $order = $assignment->order;
        $karigar = $assignment->karigar;
        $latestIssue = $assignment;

        $this->orderService->logPrint([$order], auth()->id(), [
            'ip' => $request->ip(),
            'ua' => $request->userAgent(),
        ]);

        $party = $order->party ?? $order->customer;
        $partyType = $order->custo_type === 's' ? 'Supplier' : 'Customer';
        $partyName = $party
            ? ($order->custo_type === 's' ? ($party->supplier_name ?? $party->name) : ($party->custo_full_name ?? $party->name))
            : ($order->custo_name ?? 'Walk-in Customer');
        $partyPhone = $party
            ? ($party->custo_fone ?? $party->mobile ?? 'N/A')
            : ($order->custo_phone ?? 'N/A');
        $partyAddress = $party?->address ?? 'N/A';

        return view('vendors.orders.receive.print', compact(
            'order',
            'karigar',
            'latestIssue',
            'partyName',
            'partyPhone',
            'partyAddress',
            'partyType'
        ));
    }

    /**
     * Receive one or more in-process items from karigar.
     */
    public function receiveFromKarigar(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.order_item_id' => ['required', 'integer'],
            'items.*.received_gross_wt' => ['nullable', 'numeric', 'min:0'],
            'items.*.received_less_wt' => ['nullable', 'numeric', 'min:0'],
            'items.*.received_net_wt' => ['nullable', 'numeric', 'min:0'],
            'items.*.received_fine_wt' => ['nullable', 'numeric', 'min:0'],
            'items.*.wastage_gm' => ['nullable', 'numeric', 'min:0'],
            'items.*.labour_paid' => ['nullable', 'numeric', 'min:0'],
            'remark' => ['nullable', 'string', 'max:500'],
        ]);

        $updatedOrder = $this->orderService->receiveItems($order, $validated, auth()->id(), [
            'ip' => $request->ip(),
            'ua' => $request->userAgent(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => (int) $updatedOrder->status === Order::STATUS_READY
                ? 'All items received. Order is ready for billing.'
                : 'Item(s) received from karigar.',
            'order' => $updatedOrder,
        ]);
    }

    /**
     * Create final bill and deliver a ready (status 2) order.
     */
    public function billAndDeliver(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'discount' => ['nullable', 'numeric', 'min:0'],
            'cash_paid' => ['nullable', 'numeric', 'min:0'],
            'online_paid' => ['nullable', 'numeric', 'min:0'],
            'bank_id' => ['nullable', 'integer', 'exists:banks,id'],
            'online_payments' => ['nullable', 'array'],
            'online_payments.*.amount' => ['required_with:online_payments', 'numeric', 'min:0'],
            'online_payments.*.bank_id' => ['nullable', 'integer', 'exists:banks,id'],
            'online_payments.*.bank' => ['nullable', 'string', 'max:100'],
            'bill_date' => ['nullable', 'date'],
            'remark' => ['nullable', 'string', 'max:500'],
            'allow_refund' => ['nullable', 'boolean'],
            'request_token' => ['nullable', 'string', 'max:64'],
        ]);

        $result = $this->orderService->billAndDeliver($order, $validated, auth()->id(), [
            'ip' => $request->ip(),
            'ua' => $request->userAgent(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => $result['created'] ? 'Order billed and delivered successfully.' : 'Order already billed.',
            'bill' => $result['bill'],
            'print_url' => route('vendor.orders.bill.print', $result['bill']->id),
        ], $result['created'] ? 201 : 200);
    }

    /**
     * Render final customer sale bill and record PRINTED log.
     */
    public function printBill(Request $request, OrderBill $bill): View
    {
        $bill->loadMissing([
            'bank',
            'order.customer',
            'order.party',
            'order.items',
            'order.payments.bank',
            'order.bank',
        ]);

        $order = $bill->order;
        $this->orderService->logPrint([$order], auth()->id(), [
            'ip' => $request->ip(),
            'ua' => $request->userAgent(),
        ]);

        return view('vendors.orders.billing.bill_print', [
            'bill' => $bill,
            'order' => $order,
        ]);
    }
}

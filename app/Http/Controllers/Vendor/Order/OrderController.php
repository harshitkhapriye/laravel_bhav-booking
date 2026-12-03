<?php

namespace App\Http\Controllers\Vendor\Order;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderRequest;
use App\Models\Banking;
use App\Models\Customer;
use App\Models\DailyRate;
use App\Models\JewelleryType;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(protected OrderService $orderService)
    {
    }

    /**
     * Order receive list page (board view; AJAX empty payload until Phase 4).
     */
    public function list(Request $request): View|JsonResponse
    {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'html' => '',
                'paging' => '',
            ]);
        }

        return view('vendors.orders.receive.list', [
            'orders' => collect(),
        ]);
    }

    /**
     * Karigar assign list page (board view; AJAX empty payload until Phase 4).
     */
    public function karigarList(Request $request): View|JsonResponse
    {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'html' => '',
                'paging' => '',
            ]);
        }

        return view('vendors.orders.process.list', [
            'orders' => collect(),
        ]);
    }

    /**
     * Ready to deliver / billing list page (board view; AJAX empty payload until Phase 4).
     */
    public function billingList(Request $request): View|JsonResponse
    {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'html' => '',
                'paging' => '',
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
}

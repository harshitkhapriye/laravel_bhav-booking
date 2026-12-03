<?php

namespace Tests\Feature;

use App\Models\Bank;
use App\Models\Customer;
use App\Models\DailyRate;
use App\Models\JewelleryProduct;
use App\Models\JewelleryType;
use App\Models\Karigar;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderKarigarAssignment;
use App\Models\OrderSetting;
use App\Services\OrderCalculator;
use Database\Seeders\BankSeeder;
use Database\Seeders\JewelleryCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderPhase3Test extends TestCase
{
    use RefreshDatabase;

    protected function makeCustomer(array $overrides = []): Customer
    {
        return Customer::create(array_merge([
            'customer_no' => Customer::generateNextCustomerNo(),
            'name' => 'Test Customer',
            'party_type' => 'CUSTOMER',
            'mobile' => (string) random_int(9000000000, 9999999999),
            'city' => 'Indore',
        ], $overrides));
    }

    public function test_order_calculator_making_basis_fine_formula_metal_adv_and_rounding(): void
    {
        $calculator = app(OrderCalculator::class);

        // 1. gross making + tunch_wastage + amount_round = 1
        $itemGross = $calculator->calculateItem([
            'metal' => 'GOLD',
            'qty' => 2,
            'gross' => 12.000,
            'less' => 2.000,
            'touch' => 91.67,
            'wastage' => 0.300,
            'rate' => 7500.00,
            'making' => 500.00,
            'making_type' => 'per_gram',
            'labor' => 150.00,
        ], [
            'making_weight_basis' => 'gross',
            'fine_formula' => 'tunch_wastage',
            'amount_round' => '1',
        ]);

        // net = 10.000, fine = 10*0.9167 + 0.300 = 9.467
        // making (gross) = 500 * 12 * 2 + 150 * 2 = 12300
        // metal = 9.467 * 7500 * 2 = 142005 -> raw = 154305
        $this->assertSame(10.0, $itemGross['net_wt']);
        $this->assertSame(9.467, $itemGross['fine_wt']);
        $this->assertSame(12300.0, $itemGross['making_total']);
        $this->assertSame(154305.0, $itemGross['total_amount']);

        // 2. net making + tunch (no wastage) + amount_round = 10
        $itemNet = $calculator->calculateItem([
            'metal' => 'GOLD',
            'qty' => 1,
            'gross' => 12.000,
            'less' => 2.000,
            'touch' => 91.67,
            'wastage' => 0.300,
            'rate' => 7500.00,
            'making' => 500.00,
            'making_type' => 'per_gram',
            'labor' => 154.00,
        ], [
            'making_weight_basis' => 'net',
            'fine_formula' => 'tunch',
            'amount_round' => '10',
        ]);

        // fine = 10*0.9167 = 9.167 -> metal = 68752.50
        // making (net) = 500 * 10 + 154 = 5154 -> raw = 73906.50 -> nearest 10 = 73910
        $this->assertSame(9.167, $itemNet['fine_wt']);
        $this->assertSame(5154.0, $itemNet['making_total']);
        $this->assertSame(73910.0, $itemNet['total_amount']);

        // 3. Metal advance (gold, silver, both) & balance_due
        $goldCalc = $calculator->calculateOrder([
            'misc_charges' => 100,
            'cash_adv' => 5000,
            'online_adv' => 10000,
            'metal_adv_type' => 'gold',
            'gold_adv_gross' => 5.000,
            'gold_adv_net' => 4.000,
            'gold_adv_tunch' => 90.00,
            'gold_adv_rate' => 75000, // per 10gm = 7500/gm -> 3.600 * 7500 = 27000
        ], [[
            'metal' => 'GOLD',
            'qty' => 1,
            'gross' => 10,
            'less' => 0,
            'touch' => 100,
            'wastage' => 0,
            'rate' => 7500,
            'making' => 0,
            'making_type' => 'fixed',
            'labor' => 0,
        ]], [], ['making_weight_basis' => 'gross', 'fine_formula' => 'tunch_wastage', 'amount_round' => '1']);

        $this->assertSame(3.6, $goldCalc['metal_adv']['gold']['wt']);
        $this->assertSame(27000.0, $goldCalc['metal_adv']['gold']['amount']);
        $this->assertSame(0.0, $goldCalc['metal_adv']['silver']['wt']);
        $this->assertSame(75100.0, $goldCalc['total_payable']);
        $this->assertSame(42000.0, $goldCalc['total_advance']);
        $this->assertSame(33100.0, $goldCalc['balance_due']);

        $silverCalc = $calculator->calculateMetalAdvance([
            'metal_adv_type' => 'silver',
            'silver_adv_gross' => 100,
            'silver_adv_net' => 100,
            'silver_adv_tunch' => 80,
            'silver_adv_rate' => 1000, // per 10gm = 100/gm -> 80 * 100 = 8000
        ]);
        $this->assertSame('silver', $silverCalc['metal_adv_type']);
        $this->assertSame(80.0, $silverCalc['silver']['wt']);
        $this->assertSame(8000.0, $silverCalc['silver']['amount']);
        $this->assertSame(0.0, $silverCalc['gold']['wt']);

        $bothCalc = $calculator->calculateMetalAdvance([
            'metal_adv_type' => 'both',
            'gold_adv_gross' => 2,
            'gold_adv_net' => 2,
            'gold_adv_tunch' => 100,
            'gold_adv_rate' => 80000,
            'silver_adv_gross' => 50,
            'silver_adv_net' => 50,
            'silver_adv_tunch' => 100,
            'silver_adv_rate' => 1000,
        ]);
        $this->assertSame('both', $bothCalc['metal_adv_type']);
        $this->assertSame(52.0, $bothCalc['metal_adv_wt']);
        $this->assertSame(21000.0, $bothCalc['metal_adv_amount']);
    }

    public function test_store_customer_only_order_saves_with_zero_total(): void
    {
        $customer = $this->makeCustomer();

        $res = $this->postJson(route('vendor.orders.store'), [
            'custo' => $customer->id,
            'request_token' => (string) Str::uuid(),
        ]);

        $res->assertStatus(201)
            ->assertJson([
                'status' => 'success',
            ]);

        $order = Order::findOrFail($res->json('order_id'));
        $this->assertSame('ORD-000001', $order->order_unique);
        $this->assertSame(0.0, (float) $order->total_payable);
        $this->assertSame(0.0, (float) $order->balance_due);
        $this->assertSame($customer->name, $order->custo_name);
        $this->assertSame($customer->mobile, $order->custo_phone);
        $this->assertCount(0, $order->items);
        $this->assertDatabaseHas('order_logs', [
            'order_id' => $order->id,
            'action' => 'CREATED',
        ]);
    }

    public function test_store_full_order_recalculates_ignores_browser_totals_and_is_idempotent(): void
    {
        $this->seed(BankSeeder::class);
        $banks = Bank::orderBy('id')->get();
        $bank1 = $banks[0];
        $bank2 = $banks[1];
        $customer = $this->makeCustomer();
        $token = (string) Str::uuid();

        $itemsPayload = [[
            'type' => 'Chain',
            'metal' => 'GOLD',
            'name' => 'Rope Chain',
            'purity' => '22K',
            'touch' => 91.67,
            'qty' => 1,
            'size' => '20',
            'gross' => 10.000,
            'less' => 0.000,
            'wastage' => 0.200,
            'making' => 300,
            'making_type' => 'per_gram',
            'labor' => 100,
            'rate' => 7500,
            'rate_unit' => '/gm',
            'remark' => 'Strong lock',
        ]];

        $onlineList = [
            ['amount' => 4000, 'bank_id' => $bank1->id, 'bank' => $bank1->name],
            ['amount' => 6000, 'bank_id' => $bank2->id, 'bank' => $bank2->name],
        ];

        $payload = [
            'custo' => $customer->id,
            'request_token' => $token,
            'order_unique' => 'ORD-999999', // must be ignored
            'order_date' => '2026-12-02',
            'delivery_date' => '2026-12-09',
            'is_urgent' => '1',
            'metal_rate_global' => '7,500',
            'misc_charges' => '500',
            'cash_adv' => '5,000',
            'online_adv' => '1', // must be ignored in favor of sum of online_adv_list
            'bank_id' => $bank2->id, // first row bank1 takes precedence
            'online_adv_list' => json_encode($onlineList),
            'metal_adv_type' => 'gold',
            'gold_adv_category' => 'kacha',
            'gold_adv_gross' => '2.000',
            'gold_adv_net' => '2.000',
            'gold_adv_tunch' => '100',
            'gold_adv_rate' => '75000', // per 10gm => 15000
            'total_payable' => '1.00', // tampered - must be ignored
            'balance_due' => '0.00', // tampered - must be ignored
            'items_json' => json_encode($itemsPayload),
        ];

        $res1 = $this->postJson(route('vendor.orders.store'), $payload);
        $res1->assertStatus(201)->assertJson(['status' => 'success']);

        // Same request_token again -> returns 200 and same order (idempotent)
        $res2 = $this->postJson(route('vendor.orders.store'), $payload);
        $res2->assertStatus(200)->assertJson([
            'status' => 'success',
            'order_id' => $res1->json('order_id'),
        ]);
        $this->assertSame(1, Order::count());

        $order = Order::with(['items', 'payments'])->findOrFail($res1->json('order_id'));
        $this->assertSame('ORD-000001', $order->order_unique);
        $this->assertTrue($order->is_urgent);

        // fine = 10 * 0.9167 + 0.2 = 9.367 -> metal = 70252.50
        // making = 300*10 + 100 = 3100 -> item total = round(73352.50) = 73353
        // total_payable = 73353 + 500 = 73853
        // advances = cash(5000) + online(10000) + gold(15000) = 30000 -> balance = 43853
        $this->assertSame(73853.0, (float) $order->total_payable);
        $this->assertSame(3100.0, (float) $order->total_making);
        $this->assertSame(5000.0, (float) $order->cash_adv);
        $this->assertSame(10000.0, (float) $order->online_adv);
        $this->assertSame($bank1->id, (int) $order->bank_id);
        $this->assertSame(15000.0, (float) $order->gold_adv_amount);
        $this->assertSame(43853.0, (float) $order->balance_due);
        $this->assertCount(1, $order->items);
        $this->assertSame('Strong lock', $order->items->first()->item_remarks);
        $this->assertCount(3, $order->payments);

        // Sequence increments for second distinct order
        $resNext = $this->postJson(route('vendor.orders.store'), [
            'custo' => $customer->id,
            'request_token' => (string) Str::uuid(),
        ]);
        $resNext->assertStatus(201);
        $order2 = Order::findOrFail($resNext->json('order_id'));
        $this->assertSame('ORD-000002', $order2->order_unique);
    }

    public function test_store_rejects_invalid_item_and_respects_mobile_required_setting(): void
    {
        $customer = $this->makeCustomer();

        // less > gross -> 422
        $res = $this->postJson(route('vendor.orders.store'), [
            'custo' => $customer->id,
            'request_token' => (string) Str::uuid(),
            'items_json' => json_encode([[
                'metal' => 'GOLD',
                'name' => 'Ring',
                'gross' => 5,
                'less' => 6,
            ]]),
        ]);
        $res->assertStatus(422);

        // Customer without 10-digit mobile blocked when mobile_required is true (default)
        $shortMobCustomer = $this->makeCustomer(['mobile' => '12345']);
        $resMob = $this->postJson(route('vendor.orders.store'), [
            'custo' => $shortMobCustomer->id,
            'request_token' => (string) Str::uuid(),
        ]);
        $resMob->assertStatus(422);

        // Allowed when mobile_required is false
        OrderSetting::saveForShop(['mobile_required' => false]);
        $resMobOk = $this->postJson(route('vendor.orders.store'), [
            'custo' => $shortMobCustomer->id,
            'request_token' => (string) Str::uuid(),
        ]);
        $resMobOk->assertStatus(201);
    }

    public function test_update_replaces_items_and_payments_and_blocks_in_process_order(): void
    {
        $this->seed(BankSeeder::class);
        $bank = Bank::firstOrFail();
        $customer = $this->makeCustomer();

        $createRes = $this->postJson(route('vendor.orders.store'), [
            'custo' => $customer->id,
            'request_token' => (string) Str::uuid(),
            'cash_adv' => 1000,
            'items_json' => json_encode([[
                'metal' => 'GOLD',
                'name' => 'Old Ring',
                'gross' => 5,
                'less' => 0,
                'touch' => 100,
                'rate' => 7000,
            ]]),
        ]);
        $createRes->assertStatus(201);
        $order = Order::findOrFail($createRes->json('order_id'));

        $updateRes = $this->postJson(route('vendor.orders.update', $order->id), [
            'custo' => $customer->id,
            'cash_adv' => 0,
            'online_adv_list' => json_encode([
                ['amount' => 2500, 'bank_id' => $bank->id, 'bank' => $bank->name],
            ]),
            'items_json' => json_encode([[
                'metal' => 'SILVER',
                'name' => 'Payal',
                'gross' => 20,
                'less' => 0,
                'touch' => 92.5,
                'rate' => 100,
                'making' => 10,
                'making_type' => 'per_gram',
                'labor' => 50,
            ]]),
        ]);

        $updateRes->assertStatus(200)->assertJson([
            'status' => 'success',
            'order_id' => $order->id,
        ]);

        $order->refresh()->load(['items', 'payments']);
        $this->assertCount(1, $order->items);
        $this->assertSame('Payal', $order->items->first()->product_name);
        $this->assertCount(1, $order->payments);
        $this->assertSame('ONLINE', $order->payments->first()->mode);
        $this->assertSame(0.0, (float) $order->cash_adv);
        $this->assertSame(2500.0, (float) $order->online_adv);
        $this->assertDatabaseHas('order_logs', [
            'order_id' => $order->id,
            'action' => 'UPDATED',
        ]);

        // Block edit when an item is in_process with a karigar
        $karigar = Karigar::create([
            'shop_id' => 1,
            'name' => 'Raju Karigar',
            'phone' => '9876500001',
        ]);
        $assignment = OrderKarigarAssignment::create([
            'order_id' => $order->id,
            'karigar_id' => $karigar->id,
            'status' => 'issued',
        ]);
        $order->items->first()->update([
            'status' => 'in_process',
            'karigar_assignment_id' => $assignment->id,
        ]);

        $blockedRes = $this->postJson(route('vendor.orders.update', $order->id), [
            'custo' => $customer->id,
            'items_json' => json_encode([[
                'metal' => 'GOLD',
                'name' => 'Blocked Ring',
                'gross' => 5,
            ]]),
        ]);
        $blockedRes->assertStatus(422)
            ->assertJsonFragment(['This order is with the karigar and cannot be edited']);
    }

    public function test_create_edit_pages_catalog_ajax_and_edit_query_count_constant(): void
    {
        $this->seed([BankSeeder::class, JewelleryCatalogSeeder::class]);
        DailyRate::create(['metal' => 'GOLD', 'rate' => 165000, 'rate_date' => now()->toDateString()]);
        DailyRate::create(['metal' => 'SILVER', 'rate' => 1800, 'rate_date' => now()->toDateString()]);

        $this->get(route('vendor.orders.create'))
            ->assertStatus(200)
            ->assertSee('request_token')
            ->assertSee('making_weight_basis')
            ->assertSee('State Bank of India');

        $this->getJson(route('vendor.orders.create', ['metal' => 'gold']), [
            'X-Requested-With' => 'XMLHttpRequest',
        ])
            ->assertStatus(200)
            ->assertJson(['status' => 'success'])
            ->assertJsonStructure(['status', 'types', 'products']);

        $customer = $this->makeCustomer();
        $karigar = Karigar::create([
            'shop_id' => 1,
            'name' => 'Kalu Karigar',
            'phone' => '9876500002',
        ]);

        // Helper to create an order with N items linked to karigar assignment
        $createOrderWithItems = function (int $count) use ($customer, $karigar): Order {
            $order = Order::create([
                'shop_id' => 1,
                'order_unique' => Order::nextOrderNo(),
                'request_token' => (string) Str::uuid(),
                'customer_id' => $customer->id,
                'order_date' => '2026-12-02',
                'status' => Order::STATUS_PENDING,
            ]);
            $assignment = OrderKarigarAssignment::create([
                'order_id' => $order->id,
                'karigar_id' => $karigar->id,
                'status' => 'issued',
            ]);
            for ($i = 1; $i <= $count; $i++) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'karigar_assignment_id' => $assignment->id,
                    'sort_order' => $i,
                    'metal_type' => 'GOLD',
                    'product_name' => "Ring {$i}",
                    'gross_wt' => 5.000,
                    'net_wt' => 5.000,
                    'fine_wt' => 4.584,
                    'total_amount' => 35000.00,
                    'status' => 'pending',
                ]);
            }

            return $order->load(['items.karigarAssignment.karigar']);
        };

        $smallOrder = $createOrderWithItems(2);
        $encoded = json_encode($smallOrder->items);
        $this->assertStringContainsString('jewelry_order_id', $encoded);
        $this->assertStringContainsString('Kalu Karigar', $encoded);

        $largeOrder = $createOrderWithItems(8);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get(route('vendor.orders.edit', $smallOrder->id))->assertStatus(200);
        $smallQueryCount = count(DB::getQueryLog());

        DB::flushQueryLog();
        $this->get(route('vendor.orders.edit', $largeOrder->id))->assertStatus(200);
        $largeQueryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame($smallQueryCount, $largeQueryCount, 'Edit page must eager-load relations with constant query count.');
    }

    public function test_party_endpoints_rates_districts_list_stubs_and_party_delete_guard(): void
    {
        $customer = $this->makeCustomer([
            'name' => 'Aarti Jewels',
            'mobile' => '9826055566',
        ]);

        // List routes: normal HTML 200, AJAX returns rendered tbody html and paging
        $this->get(route('vendor.orders.list'))->assertStatus(200);
        $this->get(route('vendor.orders.karigar_list'))->assertStatus(200);
        $this->get(route('vendor.orders.billing'))->assertStatus(200);
        $listJson = $this->getJson(route('vendor.orders.list'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertStatus(200)
            ->assertJsonStructure(['status', 'html', 'paging'])
            ->assertJsonPath('status', 'success');
        $this->assertStringContainsString('data_area', (string) $listJson->json('html'));

        // Search party & get_udhar
        $this->getJson(route('vendor.orders.search_party', ['keyword' => 'Aarti']))
            ->assertStatus(200)
            ->assertJsonFragment([
                'id' => $customer->id,
                'name' => 'Aarti Jewels',
                'mobile' => '9826055566',
                'num' => $customer->customer_no,
                'type' => 'c',
            ]);

        $this->getJson(route('vendor.orders.get_udhar', $customer->id))
            ->assertStatus(200)
            ->assertJsonStructure(['cash', 'cash_status', 'gold', 'gold_status', 'silver', 'silver_status']);

        // Current rates & districts
        DailyRate::create(['metal' => 'GOLD', 'rate' => 166000, 'rate_date' => now()->toDateString()]);
        $this->getJson(route('vendor.rates.current'))
            ->assertStatus(200)
            ->assertJson(['status' => 'success', 'rates' => ['gold' => 166000]]);

        $this->getJson('/get-districts?state=Madhya%20Pradesh')
            ->assertStatus(200)
            ->assertJsonFragment(['code' => 'Indore', 'name' => 'Indore']);

        // Missing order -> 404 JSON "Order not found"; later phase route -> 501 JSON
        $this->getJson(route('vendor.orders.edit', 999999))
            ->assertStatus(404)
            ->assertJson(['message' => 'Order not found']);
        $this->getJson(route('vendor.orders.karigars.search'))
            ->assertStatus(501)
            ->assertJson(['status' => 'error', 'message' => 'Coming in a later phase']);

        // Party delete blocked when party has orders
        Order::create([
            'shop_id' => 1,
            'order_unique' => Order::nextOrderNo(),
            'customer_id' => $customer->id,
            'order_date' => '2026-12-02',
            'status' => Order::STATUS_PENDING,
        ]);

        $this->deleteJson(route('parties.destroy', $customer->id))
            ->assertStatus(422)
            ->assertJson(['message' => 'This party has orders and cannot be deleted']);
        $this->assertDatabaseHas('customers', ['id' => $customer->id]);
    }

    public function test_form_and_server_totals_match(): void
    {
        $this->seed(BankSeeder::class);
        $banks = Bank::orderBy('id')->get();
        $bank1 = $banks[0];
        $bank2 = $banks[1];
        $customer = $this->makeCustomer();

        // Exact JS items_json structure from scripts.blade.php (#add_item_btn + remark wrapper)
        // Gold rate = 80,000 /10gm -> per-gram rate = 80000 / 10 = 8000
        // Silver rate = 1,000 /10gm -> per-gram rate = 1000 / 10 = 100
        $itemsJson = [
            // Item 1 (Gold 22K, per_gram): gross=12, less=2 -> net=10; fine = 10*0.9167 + 0.2 = 9.367
            // metal = 9.367 * 8000 * 1 = 74936
            // making(gross) = 500*12*1 + 152*1 = 6152 -> raw = 81088 (r1=81088, r10=81090)
            // making(net)   = 500*10*1 + 152*1 = 5152 -> raw = 80088 (r1=80088, r10=80090)
            [
                'id' => 1700000001,
                'type' => 'Chain',
                'metal' => 'GOLD',
                'touch' => 91.67,
                'purity' => '22K',
                'name' => 'Rope Chain',
                'qty' => '1',
                'size' => '20',
                'gross' => 12.000,
                'less' => 2.000,
                'net' => 10.000,
                'wastage' => 0.200,
                'wastage_per' => 2.00,
                'fine' => 9.367,
                'making' => 500,
                'making_type' => 'per_gram',
                'labor' => 152,
                'rate' => 80000 / 10,
                'rate_unit' => '/10gm',
                'remark' => 'Hallmark',
            ],
            // Item 2 (Silver 925, per_piece): gross=25, less=1 -> net=24; fine = 24*0.925 + 0.5 = 22.700
            // metal = 22.700 * 100 * 2 = 4540
            // making = 403*2 + 51*2 = 908 -> raw = 5448 (r1=5448, r10=5450)
            [
                'id' => 1700000002,
                'type' => 'Anklet',
                'metal' => 'SILVER',
                'touch' => 92.50,
                'purity' => '925',
                'name' => 'Payal',
                'qty' => '2',
                'size' => '10',
                'gross' => 25.000,
                'less' => 1.000,
                'net' => 24.000,
                'wastage' => 0.500,
                'wastage_per' => 2.08,
                'fine' => 22.700,
                'making' => 403,
                'making_type' => 'per_piece',
                'labor' => 51,
                'rate' => 1000 / 10,
                'rate_unit' => '/10gm',
            ],
            // Item 3 (Gold 22K, fixed): gross=6, less=0 -> net=6; fine = round(6*0.9167, 3) + 0.1 = 5.600
            // metal = 5.600 * 8000 * 1 = 44800
            // making = 1236 + 100*1 = 1336 -> raw = 46136 (r1=46136, r10=46140)
            [
                'id' => 1700000003,
                'type' => 'Ring',
                'metal' => 'GOLD',
                'touch' => 91.67,
                'purity' => '22K',
                'name' => 'Ladies Ring',
                'qty' => '1',
                'size' => '14',
                'gross' => 6.000,
                'less' => 0.000,
                'net' => 6.000,
                'wastage' => 0.100,
                'wastage_per' => 1.67,
                'fine' => 5.600,
                'making' => 1236,
                'making_type' => 'fixed',
                'labor' => 100,
                'rate' => 80000 / 10,
                'rate_unit' => '/10gm',
            ],
        ];

        // Gold advance: net = 2.000, tunch = 91.67 -> fine = 1.833; rate = 75550/10gm -> 1.833 * 7555 = 13848.315
        // r1 = 13848, r10 = 13850; plus cash 10000 + online (4000 + 6000) = 20000
        $cases = [
            ['basis' => 'gross', 'round' => '1', 'expected_payable' => 132922.00, 'expected_due' => 99074.00],
            ['basis' => 'net', 'round' => '1', 'expected_payable' => 131922.00, 'expected_due' => 98074.00],
            ['basis' => 'gross', 'round' => '10', 'expected_payable' => 132930.00, 'expected_due' => 99080.00],
            ['basis' => 'net', 'round' => '10', 'expected_payable' => 131930.00, 'expected_due' => 98080.00],
        ];

        foreach ($cases as $case) {
            OrderSetting::saveForShop([
                'making_weight_basis' => $case['basis'],
                'fine_formula' => 'tunch_wastage',
                'amount_round' => $case['round'],
            ]);

            $response = $this->postJson(route('vendor.orders.store'), [
                'custo' => $customer->id,
                'request_token' => (string) Str::uuid(),
                'order_date' => '2026-12-03',
                'misc_charges' => '250',
                'cash_adv' => '10,000',
                'online_adv_list' => json_encode([
                    ['amount' => 4000, 'bank_id' => $bank1->id, 'bank' => $bank1->name],
                    ['amount' => 6000, 'bank_id' => $bank2->id, 'bank' => $bank2->name],
                ]),
                'metal_adv_type' => 'gold',
                'gold_adv_category' => 'kacha',
                'gold_adv_gross' => '2.500',
                'gold_adv_net' => '2.000',
                'gold_adv_tunch' => '91.67',
                'gold_adv_rate' => '75550',
                'items_json' => json_encode($itemsJson),
            ]);

            $response->assertStatus(201)->assertJson(['status' => 'success']);

            $order = Order::findOrFail($response->json('order_id'));
            $this->assertSame(
                $case['expected_payable'],
                (float) $order->total_payable,
                "Payable mismatch for basis={$case['basis']} round={$case['round']}"
            );
            $this->assertSame(
                $case['expected_due'],
                (float) $order->balance_due,
                "Balance due mismatch for basis={$case['basis']} round={$case['round']}"
            );
        }
    }

    public function test_saving_twenty_items_does_not_run_more_settings_queries_than_one_item(): void
    {
        $customer = $this->makeCustomer();
        $singleItem = [[
            'metal' => 'GOLD',
            'name' => 'Ring 1',
            'qty' => 1,
            'gross' => 5.000,
            'less' => 0.000,
            'touch' => 91.67,
            'wastage' => 0.100,
            'making' => 300,
            'making_type' => 'per_gram',
            'labor' => 50,
            'rate' => 8000,
        ]];

        $twentyItems = [];
        for ($i = 1; $i <= 20; $i++) {
            $item = $singleItem[0];
            $item['name'] = "Ring {$i}";
            $twentyItems[] = $item;
        }

        $countSettingsQueries = function (array $itemsPayload) use ($customer): int {
            $cacheProp = new \ReflectionProperty(OrderSetting::class, 'cache');
            $cacheProp->setAccessible(true);
            $cacheProp->setValue(null, []);

            DB::flushQueryLog();
            DB::enableQueryLog();

            $this->postJson(route('vendor.orders.store'), [
                'custo' => $customer->id,
                'request_token' => (string) Str::uuid(),
                'items_json' => json_encode($itemsPayload),
            ])->assertStatus(201);

            $queries = DB::getQueryLog();
            DB::disableQueryLog();

            return count(array_filter($queries, static function (array $q): bool {
                return str_contains(strtolower($q['query']), 'order_settings');
            }));
        };

        $oneItemSettingsQueries = $countSettingsQueries($singleItem);
        $twentyItemSettingsQueries = $countSettingsQueries($twentyItems);

        $this->assertLessThanOrEqual(1, $twentyItemSettingsQueries);
        $this->assertSame($oneItemSettingsQueries, $twentyItemSettingsQueries);
    }
}

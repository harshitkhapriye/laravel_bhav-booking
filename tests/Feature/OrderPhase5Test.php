<?php

namespace Tests\Feature;

use App\Models\Bank;
use App\Models\Customer;
use App\Models\Karigar;
use App\Models\Order;
use App\Models\OrderBill;
use App\Models\OrderItem;
use App\Models\OrderKarigarAssignment;
use App\Models\OrderLog;
use App\Models\OrderPayment;
use App\Models\OrderSetting;
use App\Services\OrderService;
use Database\Seeders\BankSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OrderPhase5Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        OrderSetting::clearCache();
        $this->seed(BankSeeder::class);
    }

    protected function tearDown(): void
    {
        OrderSetting::clearCache();
        parent::tearDown();
    }

    protected function makeCustomer(array $overrides = []): Customer
    {
        return Customer::create(array_merge([
            'customer_no' => Customer::generateNextCustomerNo(),
            'name' => 'Phase5 Customer',
            'party_type' => 'CUSTOMER',
            'mobile' => '9' . str_pad((string) random_int(100000000, 999999999), 9, '0', STR_PAD_LEFT),
            'city' => 'Indore',
            'address' => 'Sarafa Bazaar, Indore',
        ], $overrides));
    }

    protected function createPendingOrder(array $items = [], array $orderOverrides = []): Order
    {
        $customer = $orderOverrides['customer'] ?? $this->makeCustomer();
        unset($orderOverrides['customer']);

        $bank = $orderOverrides['bank'] ?? Bank::first();
        unset($orderOverrides['bank']);

        if ($items === []) {
            $items = [[
                'metal_type' => 'GOLD',
                'jewellery_type' => 'Ring',
                'product_name' => 'Gold Ring',
                'purity' => '22K',
                'touch' => 91.60,
                'qty' => 1,
                'gross_wt' => 10.000,
                'less_wt' => 1.000,
                'wastage' => 0.200,
                'rate' => 7000.00,
                'making_charge' => 500.00,
                'making_type' => 'per_gram',
                'labor_charge' => 0.00,
            ]];
        }

        /** @var OrderService $service */
        $service = app(OrderService::class);
        $payload = array_merge([
            'custo' => $customer->id,
            'custo_type' => 'c',
            'order_date' => '2026-12-05',
            'delivery_date' => '2026-12-15',
            'misc_charges' => 250.00,
            'cash_adv' => 5000.00,
            'online_adv' => 3000.00,
            'online_adv_list' => $bank ? [['amount' => 3000.00, 'bank_id' => $bank->id, 'bank' => $bank->name]] : [],
            'bank_id' => $bank?->id,
            'items' => $items,
        ], $orderOverrides);

        return $service->create($payload)['order']->fresh(['customer', 'items', 'payments.bank', 'bank']);
    }

    public function test_karigar_search_store_duplicate_mobile_blocked_and_udhar_computed(): void
    {
        $storeRes = $this->postJson(route('vendor.orders.karigars.store'), [
            'name' => 'Mahesh Soni',
            'phone' => '9826012345',
            'specialty' => 'Gold Chains',
        ]);
        $storeRes->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('karigar.name', 'Mahesh Soni')
            ->assertJsonPath('karigar.phone', '9826012345');

        $karigarId = (int) $storeRes->json('karigar.id');

        // Duplicate mobile blocked with 422
        $this->postJson(route('vendor.orders.karigars.store'), [
            'name' => 'Duplicate Karigar',
            'phone' => '9826012345',
        ])->assertStatus(422)->assertJsonValidationErrors(['phone']);

        // Search by name & mobile
        $this->getJson(route('vendor.orders.karigars.search', ['keyword' => 'Mahesh']))
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonFragment(['id' => $karigarId, 'name' => 'Mahesh Soni', 'phone' => '9826012345']);

        $this->getJson(route('vendor.orders.karigars.search', ['keyword' => '9826012345']))
            ->assertOk()
            ->assertJsonFragment(['id' => $karigarId]);

        // Udhar calculated live from assignments: issued minus received, plus labour
        $order = $this->createPendingOrder();
        OrderKarigarAssignment::create([
            'order_id' => $order->id,
            'karigar_id' => $karigarId,
            'metal_type' => 'GOLD',
            'approx_fine' => 8.500,
            'fine_issued_gm' => 9.000,
            'received_fine_wt' => 6.250,
            'cash_issued' => 1500.00,
            'labour_paid' => 600.00,
            'status' => 'issued',
        ]);
        OrderKarigarAssignment::create([
            'order_id' => $order->id,
            'karigar_id' => $karigarId,
            'metal_type' => 'SILVER',
            'approx_fine' => 25.000,
            'fine_issued_silver' => 30.000,
            'received_fine_wt' => 10.000,
            'status' => 'issued',
        ]);

        // Gold: 9.000 - 6.250 = 2.750; Silver: 30.000 - 10.000 = 20.000; Cash: 1500 - 600 = 900; Labour: 600
        $this->getJson(route('vendor.orders.karigars.udhar', $karigarId))
            ->assertOk()
            ->assertJson([
                'status' => 'success',
                'gold' => 2.75,
                'gold_status' => 1,
                'silver' => 20.0,
                'silver_status' => 1,
                'cash' => 900.0,
                'cash_status' => 1,
                'labour' => 600.0,
            ]);
    }

    public function test_assign_issue_blocks_double_assign_and_locks_edit_and_delete(): void
    {
        OrderSetting::saveForShop(['delete_mpin' => '2468']);
        $karigar = Karigar::create(['shop_id' => 1, 'name' => 'Suresh Karigar', 'phone' => '9811199999']);
        $order = $this->createPendingOrder([
            [
                'metal_type' => 'GOLD',
                'product_name' => 'Ring One',
                'touch' => 91.60,
                'qty' => 1,
                'gross_wt' => 10.000,
                'less_wt' => 1.000,
                'wastage' => 0.200,
                'rate' => 7000.00,
                'making_charge' => 500.00,
                'making_type' => 'per_gram',
            ],
            [
                'metal_type' => 'GOLD',
                'product_name' => 'Chain Two',
                'touch' => 91.60,
                'qty' => 1,
                'gross_wt' => 15.000,
                'less_wt' => 0.000,
                'wastage' => 0.300,
                'rate' => 7000.00,
                'making_charge' => 400.00,
                'making_type' => 'per_gram',
            ],
        ]);

        $item1 = $order->items[0];
        $item2 = $order->items[1];

        $this->getJson(route('vendor.orders.karigars.samples', ['order_ids' => (string) $order->id]))
            ->assertOk()
            ->assertJsonCount(2, 'samples');

        $token = 'assign-tok-1';
        $issueRes = $this->postJson(route('vendor.orders.karigars.issue'), [
            'order_id' => $order->id,
            'karigar_id' => $karigar->id,
            'selected_item_ids' => (string) $item1->id,
            'approx_weight' => 10.000,
            'less_weight' => 1.000,
            'net_weight' => 9.000,
            'metal_touch' => 91.60,
            'wastage_per' => 2.22,
            'wastage_gm' => 0.200,
            'approx_fine' => 8.444,
            'fine_issued_gold' => 8.500,
            'cash_issued' => 500,
            'delivery_date' => '2026-12-12',
            'request_token' => $token,
        ]);
        $issueRes->assertStatus(201)->assertJsonPath('status', 'success');
        $assignmentId = (int) $issueRes->json('issue.id');

        // Idempotent retry with same token returns 200 with same assignment
        $this->postJson(route('vendor.orders.karigars.issue'), [
            'order_id' => $order->id,
            'karigar_id' => $karigar->id,
            'selected_item_ids' => (string) $item1->id,
            'request_token' => $token,
        ])->assertOk()->assertJsonPath('issue.id', $assignmentId);

        $order->refresh();
        $item1->refresh();
        $item2->refresh();

        $this->assertSame(Order::STATUS_IN_PROCESS, (int) $order->status);
        $this->assertSame('in_process', $item1->status);
        $this->assertSame($assignmentId, (int) $item1->karigar_assignment_id);
        $this->assertSame('pending', $item2->status);

        // Double assign on item1 blocked
        $this->postJson(route('vendor.orders.karigars.issue'), [
            'order_id' => $order->id,
            'karigar_id' => $karigar->id,
            'selected_item_ids' => (string) $item1->id,
        ])->assertStatus(422);

        // Assign slip prints 200
        $this->get(route('vendor.orders.assign.print', $assignmentId))
            ->assertOk()
            ->assertSee($order->order_unique)
            ->assertSee('Suresh Karigar');

        // OrderLog ASSIGNED and STAGE_CHANGED written
        $this->assertDatabaseHas('order_logs', ['order_id' => $order->id, 'action' => 'ASSIGNED']);
        $this->assertDatabaseHas('order_logs', ['order_id' => $order->id, 'action' => 'STAGE_CHANGED', 'to_stage' => 'karigar']);

        // Edit and delete stay blocked once any item is in_process
        $this->putJson(route('vendor.orders.update', $order), [
            'custo' => $order->customer_id,
            'order_date' => '2026-12-05',
            'items' => [[
                'metal_type' => 'GOLD',
                'product_name' => 'Ring One',
                'touch' => 91.60,
                'qty' => 1,
                'gross_wt' => 10.0,
                'rate' => 7000,
                'making_charge' => 500,
                'making_type' => 'per_gram',
            ]],
        ])->assertStatus(422);

        $this->deleteJson(route('vendor.orders.destroy', $order), ['mpin' => '2468'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'This order is with the karigar and cannot be deleted');
    }

    public function test_receive_partial_keeps_status_1_and_full_receive_advances_to_status_2_with_saved_snapshot(): void
    {
        OrderSetting::saveForShop([
            'making_weight_basis' => 'gross',
            'fine_formula' => 'tunch_wastage',
            'amount_round' => '1',
        ]);

        $karigar = Karigar::create(['shop_id' => 1, 'name' => 'Vikram Karigar', 'phone' => '9811188888']);
        $order = $this->createPendingOrder([
            [
                'metal_type' => 'GOLD',
                'product_name' => 'Bangle A',
                'touch' => 91.60,
                'qty' => 1,
                'gross_wt' => 10.000,
                'less_wt' => 0.000,
                'wastage' => 0.200,
                'rate' => 7000.00,
                'making_charge' => 500.00,
                'making_type' => 'per_gram',
            ],
            [
                'metal_type' => 'GOLD',
                'product_name' => 'Bangle B',
                'touch' => 91.60,
                'qty' => 1,
                'gross_wt' => 10.000,
                'less_wt' => 0.000,
                'wastage' => 0.200,
                'rate' => 7000.00,
                'making_charge' => 500.00,
                'making_type' => 'per_gram',
            ],
        ]);

        // Change global setting to net after order save — receive MUST still use order's saved 'gross' snapshot
        OrderSetting::saveForShop(['making_weight_basis' => 'net']);

        $itemA = $order->items[0];
        $itemB = $order->items[1];

        $this->postJson(route('vendor.orders.karigars.issue'), [
            'order_id' => $order->id,
            'karigar_id' => $karigar->id,
            'selected_item_ids' => "{$itemA->id},{$itemB->id}",
            'fine_issued_gold' => 19.000,
        ])->assertStatus(201);

        // Partial receive: itemA only (with differing received gross=12.000, less=1.000 -> net=11.000, wastage=0.300)
        // fine = 11 * 0.916 + 0.300 = 10.376; metal = 10.376 * 7000 = 72632; making(gross!) = 500 * 12 = 6000 -> total = 78632
        $this->postJson(route('vendor.orders.receive', $order), [
            'items' => [[
                'order_item_id' => $itemA->id,
                'received_gross_wt' => 12.000,
                'received_less_wt' => 1.000,
                'wastage_gm' => 0.300,
                'labour_paid' => 450.00,
            ]],
        ])->assertOk();

        $order->refresh();
        $itemA->refresh();
        $assignment = OrderKarigarAssignment::where('order_id', $order->id)->first();

        $this->assertSame(Order::STATUS_IN_PROCESS, (int) $order->status);
        $this->assertSame('received', $itemA->status);
        $this->assertSame('6000.00', (string) $itemA->making_total);
        $this->assertSame('72632.00', (string) $itemA->metal_value);
        $this->assertSame('78632.00', (string) $itemA->total_amount);
        $this->assertSame('issued', $assignment->status);

        // Second receive closes assignment and advances order to STATUS_READY (2)
        $this->postJson(route('vendor.orders.receive', $order), [
            'items' => [[
                'order_item_id' => $itemB->id,
                'received_gross_wt' => 10.000,
                'received_less_wt' => 0.000,
                'wastage_gm' => 0.200,
                'labour_paid' => 400.00,
            ]],
        ])->assertOk();

        $order->refresh();
        $itemB->refresh();
        $assignment->refresh();

        $this->assertSame(Order::STATUS_READY, (int) $order->status);
        $this->assertSame('received', $itemB->status);
        $this->assertSame('received', $assignment->status);
        $this->assertNotNull($assignment->received_at);
        $this->assertDatabaseHas('order_logs', ['order_id' => $order->id, 'action' => 'RECEIVED']);
        $this->assertDatabaseHas('order_logs', ['order_id' => $order->id, 'action' => 'STAGE_CHANGED', 'to_stage' => 'billing']);
    }

    public function test_bill_and_deliver_calculations_guards_sequence_print_and_no_n_plus_1(): void
    {
        $bank = Bank::first();

        // Order: 1 item (gross=10, less=1, net=9, touch=91.6, wastage=0.2 -> fine=8.444, rate=7000 -> metal=59108, making(gross)=500*10=5000 -> item_total=64108)
        // + 250 misc = 64358 gross total
        // Advances: cash_adv=5000 + online_adv=3000 + gold_adv (1.5g * 70000/10 = 10500) => advance_adjusted = 18500
        $order = $this->createPendingOrder([], [
            'bank' => $bank,
            'misc_charges' => 250.00,
            'cash_adv' => 5000.00,
            'online_adv' => 3000.00,
            'online_adv_list' => [['amount' => 3000.00, 'bank_id' => $bank->id, 'bank' => $bank->name]],
            'gold_adv_category' => 'pukka',
            'gold_adv_wt' => 1.500,
            'gold_adv_rate' => 70000.00,
            'gold_adv_amount' => 10500.00,
        ]);

        // Cannot bill pending order
        $this->postJson(route('vendor.orders.bill.store', $order), ['cash_paid' => 1000])
            ->assertStatus(422);

        $order->update(['status' => Order::STATUS_READY]);
        $order->items()->update(['status' => 'received']);

        // Discount exceeding total blocked
        $this->postJson(route('vendor.orders.bill.store', $order), [
            'discount' => 70000.00,
        ])->assertStatus(422)->assertJsonValidationErrors(['discount']);

        // Overpayment (negative balance without allow_refund) blocked
        $this->postJson(route('vendor.orders.bill.store', $order), [
            'discount' => 0,
            'cash_paid' => 50000.00,
        ])->assertStatus(422)->assertJsonValidationErrors(['paid_now']);

        // Valid bill: discount=358 -> total_amount = 64358 - 358 = 64000
        // advance_adjusted = 18500; paid_now = cash 20000 + online 16000 = 36000 -> balance = 64000 - 18500 - 36000 = 9500
        $billToken = 'bill-tok-1';
        $billRes = $this->postJson(route('vendor.orders.bill.store', $order), [
            'discount' => 358.00,
            'cash_paid' => 20000.00,
            'online_payments' => [
                ['amount' => 16000.00, 'bank_id' => $bank->id, 'bank' => $bank->name],
            ],
            'request_token' => $billToken,
        ]);
        $billRes->assertStatus(201)->assertJsonPath('status', 'success');
        $billId = (int) $billRes->json('bill.id');
        $this->assertSame('BILL-000001', $billRes->json('bill.bill_no'));
        $this->assertEquals(64000.00, (float) $billRes->json('bill.total_amount'));
        $this->assertEquals(18500.00, (float) $billRes->json('bill.advance_adjusted'));
        $this->assertEquals(36000.00, (float) $billRes->json('bill.paid_now'));
        $this->assertEquals(9500.00, (float) $billRes->json('bill.balance'));

        // Idempotent retry with same token returns 200 with same bill
        $this->postJson(route('vendor.orders.bill.store', $order), [
            'discount' => 358.00,
            'request_token' => $billToken,
        ])->assertOk()->assertJsonPath('bill.id', $billId);

        // Second bill on same order without token blocked
        $this->postJson(route('vendor.orders.bill.store', $order), ['cash_paid' => 1000])
            ->assertStatus(422);

        $order->refresh();
        $this->assertSame(Order::STATUS_DELIVERED, (int) $order->status);
        $this->assertSame('delivered', $order->items->first()->status);
        $this->assertDatabaseHas('order_payments', ['order_id' => $order->id, 'source' => 'SALE_SETTLEMENT', 'mode' => 'CASH', 'amount' => 20000.00]);
        $this->assertDatabaseHas('order_payments', ['order_id' => $order->id, 'source' => 'SALE_SETTLEMENT', 'mode' => 'ONLINE', 'amount' => 16000.00, 'bank_id' => $bank->id]);
        $this->assertDatabaseHas('order_logs', ['order_id' => $order->id, 'action' => 'BILLED']);
        $this->assertDatabaseHas('order_logs', ['order_id' => $order->id, 'action' => 'STAGE_CHANGED', 'to_stage' => 'delivered']);

        // Bill print renders saved numbers & logs PRINTED
        $printHtml = $this->get(route('vendor.orders.bill.print', $billId))->assertOk()->getContent();
        $this->assertStringContainsString(config('shop.name'), $printHtml);
        $this->assertStringContainsString('BILL-000001', $printHtml);
        $this->assertStringContainsString('64,000.00', $printHtml);
        $this->assertStringContainsString('18,500.00', $printHtml);
        $this->assertStringContainsString('36,000.00', $printHtml);
        $this->assertStringContainsString('9,500.00', $printHtml);
        $this->assertStringContainsString($bank->name, $printHtml);
        $this->assertDatabaseHas('order_logs', ['order_id' => $order->id, 'action' => 'PRINTED']);

        // Second billed order gets BILL-000002
        $order2 = $this->createPendingOrder();
        $order2->update(['status' => Order::STATUS_READY]);
        $order2->items()->update(['status' => 'received']);
        $this->postJson(route('vendor.orders.bill.store', $order2), ['cash_paid' => 0])
            ->assertStatus(201)
            ->assertJsonPath('bill.bill_no', 'BILL-000002');
    }

    public function test_karigar_and_billing_lists_have_no_n_plus_1_queries(): void
    {
        OrderSetting::forShop();
        $karigar = Karigar::create(['shop_id' => 1, 'name' => 'Query Karigar', 'phone' => '9811177777']);

        for ($i = 0; $i < 2; $i++) {
            $kOrder = $this->createPendingOrder();
            $this->postJson(route('vendor.orders.karigars.issue'), [
                'order_id' => $kOrder->id,
                'karigar_id' => $karigar->id,
                'selected_item_ids' => (string) $kOrder->items->first()->id,
            ])->assertStatus(201);

            $bOrder = $this->createPendingOrder();
            $bOrder->update(['status' => Order::STATUS_READY]);
            $bOrder->items()->update(['status' => 'received']);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('vendor.orders.karigar_list', ['entries' => 50]))->assertOk();
        $kQueries2 = count(DB::getQueryLog());
        DB::disableQueryLog();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('vendor.orders.billing', ['entries' => 50]))->assertOk();
        $bQueries2 = count(DB::getQueryLog());
        DB::disableQueryLog();

        for ($i = 0; $i < 10; $i++) {
            $kOrder = $this->createPendingOrder();
            $this->postJson(route('vendor.orders.karigars.issue'), [
                'order_id' => $kOrder->id,
                'karigar_id' => $karigar->id,
                'selected_item_ids' => (string) $kOrder->items->first()->id,
            ])->assertStatus(201);

            $bOrder = $this->createPendingOrder();
            $bOrder->update(['status' => Order::STATUS_READY]);
            $bOrder->items()->update(['status' => 'received']);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('vendor.orders.karigar_list', ['entries' => 50]))->assertOk();
        $kQueries12 = count(DB::getQueryLog());
        DB::disableQueryLog();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('vendor.orders.billing', ['entries' => 50]))->assertOk();
        $bQueries12 = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame($kQueries2, $kQueries12);
        $this->assertSame($bQueries2, $bQueries12);
    }
}

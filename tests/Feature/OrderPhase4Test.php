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
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderPhase4Test extends TestCase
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
            'name' => 'Phase4 Customer ' . Str::upper(Str::random(4)),
            'party_type' => 'CUSTOMER',
            'mobile' => '9' . str_pad((string) random_int(100000000, 999999999), 9, '0', STR_PAD_LEFT),
            'city' => 'Indore',
            'address' => 'Sarafa Bazaar, Indore',
        ], $overrides));
    }

    protected function createRealOrder(array $overrides = [], array $itemOverrides = []): Order
    {
        $customer = $overrides['customer'] ?? $this->makeCustomer();
        unset($overrides['customer']);

        $bank = $overrides['bank'] ?? Bank::first();
        unset($overrides['bank']);

        /** @var OrderService $service */
        $service = app(OrderService::class);

        $item = array_merge([
            'metal_type' => 'GOLD',
            'jewellery_type' => 'Ring',
            'product_name' => 'Gold Fancy Ring',
            'purity' => '22K',
            'touch' => 91.60,
            'qty' => 1,
            'gross_wt' => 10.000,
            'less_wt' => 1.000,
            'wastage' => 0.200,
            'rate' => 7000.00,
            'making_charge' => 400.00,
            'making_type' => 'per_gram',
            'labor_charge' => 100.00,
        ], $itemOverrides);

        $payload = array_merge([
            'custo' => $customer->id,
            'custo_type' => 'c',
            'order_date' => '2026-12-01',
            'delivery_date' => '2026-12-10',
            'is_urgent' => false,
            'rate_type' => 'fixed',
            'metal_rate_global' => 7000.00,
            'misc_charges' => 250.00,
            'cash_adv' => 5000.00,
            'online_adv' => 3000.00,
            'online_adv_list' => $bank ? [['amount' => 3000.00, 'bank_id' => $bank->id, 'bank' => $bank->name]] : [],
            'bank_id' => $bank?->id,
            'items' => [$item],
        ], $overrides);

        $result = $service->create($payload);

        return $result['order']->fresh(['customer', 'items', 'payments.bank', 'bank']);
    }

    public function test_board_pages_and_ajax_lists_render_all_karigar_and_billing_columns(): void
    {
        $this->get(route('vendor.orders.list'))->assertOk();
        $this->get(route('vendor.orders.karigar_list'))->assertOk();
        $this->get(route('vendor.orders.billing'))->assertOk();

        $pendingOrder = $this->createRealOrder([], ['product_name' => 'Pending Necklace']);

        $karigar = Karigar::create([
            'shop_id' => 1,
            'name' => 'Ramesh Karigar',
            'phone' => '9811122233',
        ]);
        $inProcessOrder = $this->createRealOrder([], ['product_name' => 'Karigar Bangle']);
        $inProcessOrder->update(['status' => Order::STATUS_IN_PROCESS, 'karigar_id' => $karigar->id]);
        $inProcessItem = $inProcessOrder->items->first();
        $assignment = OrderKarigarAssignment::create([
            'order_id' => $inProcessOrder->id,
            'karigar_id' => $karigar->id,
            'order_item_id' => [$inProcessItem->id],
            'metal_type' => 'GOLD',
            'approx_weight' => 10.000,
            'net_weight' => 9.000,
            'metal_touch' => 91.60,
            'approx_fine' => 8.444,
            'fine_issued_gm' => 8.500,
            'status' => 'issued',
        ]);
        $inProcessItem->update([
            'status' => 'in_process',
            'karigar_assignment_id' => $assignment->id,
        ]);

        $readyOrder = $this->createRealOrder([], ['product_name' => 'Ready Bracelet']);
        $readyOrder->update(['status' => Order::STATUS_READY]);
        $readyOrder->items()->update(['status' => 'received']);

        $deliveredOrder = $this->createRealOrder([], ['product_name' => 'Delivered Chain']);
        $deliveredOrder->update(['status' => Order::STATUS_DELIVERED]);
        $deliveredOrder->items()->update(['status' => 'delivered']);

        $deletedOrder = $this->createRealOrder([], ['product_name' => 'Deleted Pendant']);
        $deletedUnique = $deletedOrder->order_unique;
        $deletedOrder->delete();

        // All orders (no status filter): A, B, C, D shown; soft-deleted E omitted
        $listRes = $this->getJson(route('vendor.orders.list'));
        $listRes->assertOk()
            ->assertJsonStructure(['status', 'html', 'paging'])
            ->assertJsonPath('status', 'success');
        $listHtml = $listRes->json('html');
        $this->assertStringContainsString($pendingOrder->order_unique, $listHtml);
        $this->assertStringContainsString($inProcessOrder->order_unique, $listHtml);
        $this->assertStringContainsString($readyOrder->order_unique, $listHtml);
        $this->assertStringContainsString($deliveredOrder->order_unique, $listHtml);
        $this->assertStringNotContainsString($deletedUnique, $listHtml);

        // Board Column 1 passes status=pending -> only pending
        $pendingOnlyHtml = $this->getJson(route('vendor.orders.list', ['status' => 'pending']))->json('html');
        $this->assertStringContainsString($pendingOrder->order_unique, $pendingOnlyHtml);
        $this->assertStringNotContainsString($inProcessOrder->order_unique, $pendingOnlyHtml);
        $this->assertStringNotContainsString($readyOrder->order_unique, $pendingOnlyHtml);

        // Karigar list -> only in-process orders with issued karigar assignments
        $karigarRes = $this->getJson(route('vendor.orders.karigar_list'));
        $karigarRes->assertOk()->assertJsonPath('status', 'success');
        $karigarHtml = $karigarRes->json('html');
        $this->assertStringContainsString($inProcessOrder->order_unique, $karigarHtml);
        $this->assertStringContainsString('Ramesh Karigar', $karigarHtml);
        $this->assertStringNotContainsString($pendingOrder->order_unique, $karigarHtml);
        $this->assertStringNotContainsString($readyOrder->order_unique, $karigarHtml);
        $this->assertStringNotContainsString($deletedUnique, $karigarHtml);

        // Billing list -> only ready (status = 2)
        $billingRes = $this->getJson(route('vendor.orders.billing'));
        $billingRes->assertOk()->assertJsonPath('status', 'success');
        $billingHtml = $billingRes->json('html');
        $this->assertStringContainsString($readyOrder->order_unique, $billingHtml);
        $this->assertStringNotContainsString($pendingOrder->order_unique, $billingHtml);
        $this->assertStringNotContainsString($inProcessOrder->order_unique, $billingHtml);
        $this->assertStringNotContainsString($deliveredOrder->order_unique, $billingHtml);
        $this->assertStringNotContainsString($deletedUnique, $billingHtml);
    }

    public function test_list_search_filters_sort_and_pagination_work(): void
    {
        $custAlpha = $this->makeCustomer(['name' => 'Aarav Sharma', 'mobile' => '9826011111']);
        $custBeta = $this->makeCustomer(['name' => 'Meera Verma', 'mobile' => '9826022222']);

        $oldest = $this->createRealOrder([
            'customer' => $custAlpha,
            'order_date' => '2026-11-01',
            'delivery_date' => '2026-11-05',
            'is_urgent' => false,
        ], [
            'metal_type' => 'SILVER',
            'product_name' => 'Silver Anklet',
            'purity' => '925',
            'touch' => 92.5,
        ]);

        $middle = $this->createRealOrder([
            'customer' => $custBeta,
            'order_date' => '2026-12-01',
            'delivery_date' => '2026-12-08',
            'is_urgent' => true,
        ], [
            'metal_type' => 'GOLD',
            'product_name' => 'Urgent Bridal Haram',
        ]);
        $middle->update(['status' => Order::STATUS_READY]);

        $newest = $this->createRealOrder([
            'customer' => $custBeta,
            'order_date' => '2026-12-05',
            'delivery_date' => '2026-12-15',
            'is_urgent' => false,
        ], [
            'metal_type' => 'GOLD',
            'product_name' => 'Gold Jhumka',
        ]);

        // Keyword by order_unique
        $byNo = $this->getJson(route('vendor.orders.list', ['keyword' => $oldest->order_unique]))->json('html');
        $this->assertStringContainsString($oldest->order_unique, $byNo);
        $this->assertStringNotContainsString($newest->order_unique, $byNo);

        // Keyword by customer name & mobile
        $byName = $this->getJson(route('vendor.orders.list', ['keyword' => 'Aarav']))->json('html');
        $this->assertStringContainsString($oldest->order_unique, $byName);
        $this->assertStringNotContainsString($middle->order_unique, $byName);

        $byMobile = $this->getJson(route('vendor.orders.list', ['keyword' => '9826022222']))->json('html');
        $this->assertStringContainsString($middle->order_unique, $byMobile);
        $this->assertStringContainsString($newest->order_unique, $byMobile);
        $this->assertStringNotContainsString($oldest->order_unique, $byMobile);

        // Date range filter
        $byDate = $this->getJson(route('vendor.orders.list', ['reportrange' => '2026/12/01 - 2026/12/06']))->json('html');
        $this->assertStringContainsString($middle->order_unique, $byDate);
        $this->assertStringContainsString($newest->order_unique, $byDate);
        $this->assertStringNotContainsString($oldest->order_unique, $byDate);

        // Metal filter
        $silverHtml = $this->getJson(route('vendor.orders.list', ['metal' => 'SILVER']))->json('html');
        $this->assertStringContainsString($oldest->order_unique, $silverHtml);
        $this->assertStringNotContainsString($middle->order_unique, $silverHtml);

        // Urgent filter + highlighting check
        $urgentHtml = $this->getJson(route('vendor.orders.list', ['urgent' => '1']))->json('html');
        $this->assertStringContainsString($middle->order_unique, $urgentHtml);
        $this->assertStringContainsString('Urgent', $urgentHtml);
        $this->assertStringNotContainsString($newest->order_unique, $urgentHtml);

        // Stage / Status filter
        $readyHtml = $this->getJson(route('vendor.orders.list', ['stage' => 'billing']))->json('html');
        $this->assertStringContainsString($middle->order_unique, $readyHtml);
        $this->assertStringNotContainsString($oldest->order_unique, $readyHtml);

        // Default sort newest first + pagination (entries=2 across 3 orders)
        $page1 = $this->getJson(route('vendor.orders.list', ['entries' => 2, 'page' => 1]));
        $page1->assertOk();
        $p1Html = $page1->json('html');
        $this->assertStringContainsString($newest->order_unique, $p1Html);
        $this->assertStringContainsString($middle->order_unique, $p1Html);
        $this->assertStringNotContainsString($oldest->order_unique, $p1Html);
        $this->assertTrue(strpos($p1Html, $newest->order_unique) < strpos($p1Html, $middle->order_unique));
        $this->assertStringContainsString('page=2', $page1->json('paging'));

        $page2Html = $this->getJson(route('vendor.orders.list', ['entries' => 2, 'page' => 2]))->json('html');
        $this->assertStringContainsString($oldest->order_unique, $page2Html);
        $this->assertStringNotContainsString($newest->order_unique, $page2Html);
    }

    public function test_list_queries_do_not_grow_with_order_count(): void
    {
        OrderSetting::forShop();

        for ($i = 0; $i < 2; $i++) {
            $this->createRealOrder(['order_date' => '2026-12-0' . ($i + 1)]);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('vendor.orders.list', ['entries' => 50]))->assertOk();
        $queriesWithTwo = count(DB::getQueryLog());
        DB::disableQueryLog();

        for ($i = 0; $i < 10; $i++) {
            $this->createRealOrder(['order_date' => '2026-12-05']);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('vendor.orders.list', ['entries' => 50]))->assertOk();
        $queriesWithTwelve = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame($queriesWithTwo, $queriesWithTwelve);
    }

    public function test_detail_renders_full_breakdown_and_returns_json_404_when_missing(): void
    {
        $bank = Bank::first();
        $customer = $this->makeCustomer(['name' => 'Detail Party', 'mobile' => '9876543210']);
        $order = $this->createRealOrder([
            'customer' => $customer,
            'bank' => $bank,
            'cash_adv' => 2000.00,
            'online_adv' => 3000.00,
            'online_adv_list' => [['amount' => 3000.00, 'bank_id' => $bank->id, 'bank' => $bank->name]],
            'gold_adv_category' => 'pukka',
            'gold_adv_wt' => 1.500,
            'gold_adv_rate' => 70000.00,
            'gold_adv_amount' => 10500.00,
        ], [
            'product_name' => 'Temple Choker',
            'making_type' => 'per_piece',
            'making_charge' => 1200.00,
        ]);

        $response = $this->get(route('vendor.orders.detail', $order));
        $response->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString($order->order_unique, $html);
        $this->assertStringContainsString('Detail Party', $html);
        $this->assertStringContainsString('9876543210', $html);
        $this->assertStringContainsString('Temple Choker', $html);
        $this->assertStringContainsString($bank->name, $html);
        $this->assertStringContainsString('1.500 g', $html);
        $this->assertStringContainsString(number_format($order->total_payable, 2), $html);
        $this->assertStringContainsString(number_format(abs((float) $order->balance_due), 2), $html);
        $this->assertStringContainsString('Order', $html);
        $this->assertStringContainsString('CREATED', $html);

        // Missing order returns JSON 404 even on plain GET or getJson
        $this->get('/vendors/orders/999999/detail')
            ->assertStatus(404)
            ->assertExactJson(['message' => 'Order not found']);

        $this->getJson('/vendors/orders/999999/detail')
            ->assertStatus(404)
            ->assertExactJson(['message' => 'Order not found']);
    }

    public function test_delete_with_mpin_rate_limiting_guards_and_soft_delete(): void
    {
        OrderSetting::saveForShop(['delete_mpin' => '2468']);
        $pending = $this->createRealOrder();

        RateLimiter::clear('order-delete-mpin:guest|127.0.0.1');

        // 5 wrong M-PIN tries -> 422 "Incorrect M-PIN"
        for ($i = 1; $i <= 5; $i++) {
            $this->deleteJson(route('vendor.orders.destroy', $pending), ['mpin' => '0000'])
                ->assertStatus(422)
                ->assertJsonPath('message', 'Incorrect M-PIN');
        }

        // 6th try in 10 minutes -> 429 "Too many attempts, try again later"
        $this->deleteJson(route('vendor.orders.destroy', $pending), ['mpin' => '2468'])
            ->assertStatus(429)
            ->assertJsonPath('message', 'Too many attempts, try again later');

        RateLimiter::clear('order-delete-mpin:guest|127.0.0.1');

        // In-process order cannot be deleted
        $inProcess = $this->createRealOrder();
        $inProcess->update(['status' => Order::STATUS_IN_PROCESS]);
        $this->deleteJson(route('vendor.orders.destroy', $inProcess), ['mpin' => '2468'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'This order is with the karigar and cannot be deleted');
        $this->assertNotSoftDeleted('orders', ['id' => $inProcess->id]);

        // Pending order with in_process item cannot be deleted
        $partialPending = $this->createRealOrder();
        $partialPending->items()->update(['status' => 'in_process']);
        $this->deleteJson(route('vendor.orders.destroy', $partialPending), ['mpin' => '2468'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'This order is with the karigar and cannot be deleted');

        // Pending order with a bill cannot be deleted
        $billedPending = $this->createRealOrder();
        OrderBill::create([
            'order_id' => $billedPending->id,
            'bill_no' => 'BILL-0001',
            'bill_date' => '2026-12-03',
            'items_total' => 1000,
            'total_amount' => 1000,
            'balance' => 1000,
        ]);
        $this->deleteJson(route('vendor.orders.destroy', $billedPending), ['mpin' => '2468'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'This order is with the karigar and cannot be deleted');

        // Clean pending order with valid M-PIN -> soft delete + DELETED log (never storing PIN)
        $res = $this->deleteJson(route('vendor.orders.destroy', $pending), ['mpin' => '2468']);
        $res->assertOk()->assertJsonPath('status', 'success');
        $this->assertStringNotContainsString('2468', $res->getContent());
        $this->assertSoftDeleted('orders', ['id' => $pending->id]);

        $deletedLog = OrderLog::where('order_id', $pending->id)->where('action', 'DELETED')->first();
        $this->assertNotNull($deletedLog);
        $this->assertStringNotContainsString('2468', json_encode($deletedLog->toArray()));

        // Deleted order does not appear in list
        $listHtml = $this->getJson(route('vendor.orders.list'))->json('html');
        $this->assertStringNotContainsString($pending->order_unique, $listHtml);
    }

    public function test_bulk_delete_is_all_or_nothing_respects_limit_and_logs(): void
    {
        OrderSetting::saveForShop(['delete_mpin' => '2468']);
        RateLimiter::clear('order-delete-mpin:guest|127.0.0.1');

        $tooMany = range(1, 51);
        $this->postJson(route('vendor.orders.bulk_delete'), ['ids' => $tooMany, 'mpin' => '2468'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Maximum 50 orders can be deleted at once.');

        $p1 = $this->createRealOrder();
        $blocked = $this->createRealOrder();
        $blocked->update(['status' => Order::STATUS_IN_PROCESS]);
        $blocked->items()->update(['status' => 'in_process']);

        // Blocked order cancels entire batch and reports blocking order number
        $failRes = $this->postJson(route('vendor.orders.bulk_delete'), [
            'ids' => [$p1->id, $blocked->id],
            'mpin' => '2468',
        ]);
        $failRes->assertStatus(422);
        $this->assertStringContainsString($blocked->order_unique, $failRes->json('message'));
        $this->assertNotSoftDeleted('orders', ['id' => $p1->id]);
        $this->assertNotSoftDeleted('orders', ['id' => $blocked->id]);
        $this->assertSame(0, OrderLog::where('order_id', $p1->id)->where('action', 'DELETED')->count());

        // Valid batch of two pending orders
        $p2 = $this->createRealOrder();
        $okRes = $this->postJson(route('vendor.orders.bulk_delete'), [
            'ids' => [$p1->id, $p2->id],
            'mpin' => '2468',
        ]);
        $okRes->assertOk()->assertJsonPath('status', 'success');
        $this->assertSoftDeleted('orders', ['id' => $p1->id]);
        $this->assertSoftDeleted('orders', ['id' => $p2->id]);
        $this->assertSame(1, OrderLog::where('order_id', $p1->id)->where('action', 'DELETED')->count());
        $this->assertSame(1, OrderLog::where('order_id', $p2->id)->where('action', 'DELETED')->count());
    }

    public function test_single_and_bulk_print_render_shop_saved_values_and_log_printed(): void
    {
        $bank = Bank::first();
        OrderSetting::saveForShop([
            'making_weight_basis' => 'gross',
            'print_columns' => ['item', 'net', 'fine', 'making', 'amount'],
        ]);

        $order1 = $this->createRealOrder([
            'bank' => $bank,
            'misc_charges' => 300.00,
            'cash_adv' => 4000.00,
            'online_adv' => 2000.00,
            'online_adv_list' => [['amount' => 2000.00, 'bank_id' => $bank->id, 'bank' => $bank->name]],
            'gold_adv_category' => 'kacha',
            'gold_adv_wt' => 2.000,
            'gold_adv_rate' => 70000.00,
            'gold_adv_amount' => 14000.00,
        ], [
            'product_name' => 'Royal Kundan Set',
            'qty' => 2,
            'gross_wt' => 12.000,
            'less_wt' => 2.000,
            'touch' => 91.60,
            'wastage' => 0.200,
            'rate' => 7000.00,
            'making_type' => 'fixed',
            'making_charge' => 2500.00,
            'labor_charge' => 0.00,
        ]);

        $printRes = $this->get(route('vendor.orders.print', $order1));
        $printRes->assertOk();
        $html = $printRes->getContent();

        $this->assertStringContainsString(config('shop.name'), $html);
        $this->assertStringContainsString(config('shop.address'), $html);
        $this->assertStringContainsString($order1->order_unique, $html);
        $this->assertStringContainsString($order1->customer->name, $html);
        $this->assertStringContainsString('Royal Kundan Set', $html);
        $this->assertStringContainsString('(Fixed)', $html);
        $this->assertStringContainsString('20.000', $html); // net = 10 * 2
        $this->assertStringContainsString('18.720', $html); // fine = (9.16 + 0.20) * 2
        $this->assertStringContainsString($bank->name, $html);
        $this->assertStringContainsString('Gold advance', $html);
        $this->assertStringContainsString('1,13,840', $html); // balance_due = 133840 - 20000
        $this->assertStringContainsString(number_format((float) $order1->misc_charges, 0), $html);
        $this->assertDatabaseHas('order_logs', [
            'order_id' => $order1->id,
            'action' => 'PRINTED',
        ]);

        // Legacy fallback receipt (?old=1) renders cleanly without auth user
        $this->get(route('vendor.orders.print', ['order' => $order1->id, 'old' => 1]))
            ->assertOk()
            ->assertSee(config('shop.name'));

        // Bulk print renders both orders & writes PRINTED logs
        $order2 = $this->createRealOrder([], ['product_name' => 'Diamond Kada']);
        $bulkRes = $this->post(route('vendor.orders.bulk_print'), [
            'ids' => "{$order1->id},{$order2->id}",
        ]);
        $bulkRes->assertOk();
        $bulkHtml = $bulkRes->getContent();
        $this->assertStringContainsString(config('shop.name'), $bulkHtml);
        $this->assertStringContainsString($order1->order_unique, $bulkHtml);
        $this->assertStringContainsString($order2->order_unique, $bulkHtml);
        $this->assertStringContainsString('Diamond Kada', $bulkHtml);
        $this->assertSame(3, OrderLog::where('order_id', $order1->id)->where('action', 'PRINTED')->count());
        $this->assertSame(1, OrderLog::where('order_id', $order2->id)->where('action', 'PRINTED')->count());

        // Max 50 enforcement on bulk print
        $this->postJson(route('vendor.orders.bulk_print'), ['ids' => range(1, 51)])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Maximum 50 orders can be printed at once.');
    }

    public function test_receipt_detail_bulk_print_keep_saved_making_after_setting_change_and_fallback_for_null(): void
    {
        OrderSetting::saveForShop([
            'making_weight_basis' => 'gross',
            'fine_formula' => 'tunch_wastage',
            'amount_round' => '1',
            'print_columns' => ['item', 'net', 'fine', 'making', 'amount'],
        ]);

        // Gross = 12, Net = 10, Touch = 91.6, Wastage = 0.2 -> Fine = 9.360
        // Rate = 7000 -> metal_value = 65520.00
        // Making = 500/g * 12 (gross) = 6000.00 -> total_amount = 71520.00
        // + 250 misc = 71770.00 total_payable
        $order = $this->createRealOrder([
            'misc_charges' => 250.00,
            'cash_adv' => 1000.00,
            'online_adv' => 0.00,
            'online_adv_list' => [],
        ], [
            'product_name' => 'Snapshot Kada',
            'qty' => 1,
            'gross_wt' => 12.000,
            'less_wt' => 2.000,
            'touch' => 91.60,
            'wastage' => 0.200,
            'rate' => 7000.00,
            'making_type' => 'per_gram',
            'making_charge' => 500.00,
            'labor_charge' => 0.00,
        ]);

        $this->assertSame('gross', $order->making_weight_basis);
        $this->assertSame('tunch_wastage', $order->fine_formula);
        $this->assertSame(1, $order->amount_round);

        $savedItem = $order->items->first();
        $this->assertSame('6000.00', (string) $savedItem->making_total);
        $this->assertSame('65520.00', (string) $savedItem->metal_value);

        // Change global setting to net basis (which would make per_gram = 500 * 10 = 5000 if recalculated)
        OrderSetting::saveForShop([
            'making_weight_basis' => 'net',
            'print_columns' => ['item', 'net', 'fine', 'making', 'amount'],
        ]);

        // 1. Single receipt must still show ₹6,000 making and ₹71,770 total
        $receiptHtml = $this->get(route('vendor.orders.print', $order))->assertOk()->getContent();
        $this->assertStringContainsString('₹6,000', $receiptHtml);
        $this->assertStringContainsString('₹65,520', $receiptHtml);
        $this->assertStringContainsString('₹71,770', $receiptHtml);
        $this->assertStringNotContainsString('₹5,000', $receiptHtml);

        // 2. Detail modal must still show saved 6,000.00 making and 65,520.00 metal value
        $detailHtml = $this->get(route('vendor.orders.detail', $order))->assertOk()->getContent();
        $this->assertStringContainsString('6,000.00', $detailHtml);
        $this->assertStringContainsString('65,520.00', $detailHtml);
        $this->assertStringNotContainsString('5,000.00', $detailHtml);

        // 3. Bulk print must still show saved 6,000.00 making and 65,520.00 metal value
        $bulkHtml = $this->post(route('vendor.orders.bulk_print'), ['ids' => (string) $order->id])->assertOk()->getContent();
        $this->assertStringContainsString('6,000.00', $bulkHtml);
        $this->assertStringContainsString('65,520.00', $bulkHtml);
        $this->assertStringNotContainsString('5,000.00', $bulkHtml);

        // 4. Legacy order where making_weight_basis is NULL falls back to current calculation (net -> 5,000)
        $legacyCust = $this->makeCustomer(['name' => 'Legacy Customer']);
        $legacyOrder = Order::create([
            'shop_id' => 1,
            'order_unique' => Order::nextOrderNo(),
            'customer_id' => $legacyCust->id,
            'custo_type' => 'c',
            'custo_name' => $legacyCust->name,
            'custo_phone' => $legacyCust->mobile,
            'order_date' => '2026-11-15',
            'making_weight_basis' => null,
            'fine_formula' => null,
            'amount_round' => null,
            'total_making' => 5000.00,
            'total_payable' => 70520.00,
            'balance_due' => 70520.00,
            'status' => Order::STATUS_PENDING,
        ]);
        OrderItem::create([
            'order_id' => $legacyOrder->id,
            'sort_order' => 1,
            'metal_type' => 'GOLD',
            'product_name' => 'Legacy Ring',
            'touch' => 91.60,
            'qty' => 1,
            'gross_wt' => 12.000,
            'less_wt' => 2.000,
            'net_wt' => 10.000,
            'wastage_per' => 0.200,
            'fine_wt' => 9.360,
            'rate' => 7000.00,
            'making_charge' => 500.00,
            'making_type' => 'per_gram',
            'labor_charge' => 0.00,
            'making_total' => 0.00,
            'metal_value' => 0.00,
            'total_amount' => 70520.00,
            'status' => 'pending',
        ]);

        $legacyReceiptHtml = $this->get(route('vendor.orders.print', $legacyOrder))->assertOk()->getContent();
        $this->assertStringContainsString('Legacy Ring', $legacyReceiptHtml);
        $this->assertStringContainsString('₹5,000', $legacyReceiptHtml);
        $this->assertStringContainsString('₹65,520', $legacyReceiptHtml);

        $legacyDetailHtml = $this->get(route('vendor.orders.detail', $legacyOrder))->assertOk()->getContent();
        $this->assertStringContainsString('5,000.00', $legacyDetailHtml);
        $this->assertStringContainsString('65,520.00', $legacyDetailHtml);

        $legacyBulkHtml = $this->post(route('vendor.orders.bulk_print'), ['ids' => (string) $legacyOrder->id])->assertOk()->getContent();
        $this->assertStringContainsString('5,000.00', $legacyBulkHtml);
        $this->assertStringContainsString('65,520.00', $legacyBulkHtml);
    }

    public function test_mpin_and_hash_never_appear_in_delete_detail_print_or_settings_responses(): void
    {
        $pin = '8642';
        $wrongPin = '9753';
        $saveRes = $this->postJson(route('vendor.orders.settings.save'), [
            'settings' => [
                'delete_mpin' => $pin,
                'delete_mpin_confirmation' => $pin,
            ],
        ]);
        $saveRes->assertOk();

        $rawSettings = json_decode((string) DB::table('order_settings')->where('shop_id', 1)->value('settings'), true);
        $hash = (string) ($rawSettings['delete_mpin'] ?? '');
        $this->assertNotEmpty($hash);
        $this->assertNotSame($pin, $hash);

        $this->assertStringNotContainsString($pin, $saveRes->getContent());
        $this->assertStringNotContainsString($hash, $saveRes->getContent());
        $this->assertArrayNotHasKey('delete_mpin', (array) $saveRes->json('settings'));

        $settingsPage = $this->get(route('vendor.orders.settings'))->assertOk()->getContent();
        $this->assertStringNotContainsString($pin, $settingsPage);
        $this->assertStringNotContainsString($hash, $settingsPage);

        $order = $this->createRealOrder();

        $detailHtml = $this->get(route('vendor.orders.detail', $order))->assertOk()->getContent();
        $this->assertStringNotContainsString($pin, $detailHtml);
        $this->assertStringNotContainsString($hash, $detailHtml);

        $printHtml = $this->get(route('vendor.orders.print', $order))->assertOk()->getContent();
        $this->assertStringNotContainsString($pin, $printHtml);
        $this->assertStringNotContainsString($hash, $printHtml);

        $bulkPrintHtml = $this->post(route('vendor.orders.bulk_print'), ['ids' => (string) $order->id])->assertOk()->getContent();
        $this->assertStringNotContainsString($pin, $bulkPrintHtml);
        $this->assertStringNotContainsString($hash, $bulkPrintHtml);

        RateLimiter::clear('order-delete-mpin:guest|127.0.0.1');

        $wrongDeleteRes = $this->deleteJson(route('vendor.orders.destroy', $order), ['mpin' => $wrongPin])->assertStatus(422);
        $this->assertStringNotContainsString($wrongPin, $wrongDeleteRes->getContent());
        $this->assertStringNotContainsString($pin, $wrongDeleteRes->getContent());
        $this->assertStringNotContainsString($hash, $wrongDeleteRes->getContent());

        $okDeleteRes = $this->deleteJson(route('vendor.orders.destroy', $order), ['mpin' => $pin])->assertOk();
        $this->assertStringNotContainsString($pin, $okDeleteRes->getContent());
        $this->assertStringNotContainsString($hash, $okDeleteRes->getContent());

        $allLogs = json_encode(OrderLog::all()->toArray());
        $this->assertStringNotContainsString($pin, (string) $allLogs);
        $this->assertStringNotContainsString($wrongPin, (string) $allLogs);
        $this->assertStringNotContainsString($hash, (string) $allLogs);
    }
}

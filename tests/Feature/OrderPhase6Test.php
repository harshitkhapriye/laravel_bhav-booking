<?php

namespace Tests\Feature;

use App\Models\Bank;
use App\Models\Customer;
use App\Models\Karigar;
use App\Models\Order;
use App\Models\OrderLog;
use App\Models\OrderSetting;
use App\Services\OrderService;
use Database\Seeders\BankSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class OrderPhase6Test extends TestCase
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

    protected function makeCustomer(): Customer
    {
        return Customer::create([
            'customer_no' => Customer::generateNextCustomerNo(),
            'name' => 'Phase6 Customer',
            'party_type' => 'CUSTOMER',
            'mobile' => '9'.str_pad((string) random_int(100000000, 999999999), 9, '0', STR_PAD_LEFT),
            'city' => 'Indore',
        ]);
    }

    protected function createOrderWithItem(array $itemOverrides = [], array $orderOverrides = []): Order
    {
        $customer = $this->makeCustomer();
        $bank = Bank::first();

        /** @var OrderService $service */
        $service = app(OrderService::class);

        return $service->create(array_merge([
            'custo' => $customer->id,
            'custo_type' => 'c',
            'order_date' => '2026-12-05',
            'delivery_date' => '2026-12-15',
            'misc_charges' => 200.00,
            'cash_adv' => 5000.00,
            'online_adv' => 0.00,
            'bank_id' => $bank?->id,
            'items' => [array_merge([
                'metal_type' => 'GOLD',
                'product_name' => 'Kundan Bangle',
                'touch' => 91.60,
                'qty' => 1,
                'gross_wt' => 12.000,
                'less_wt' => 2.000,
                'wastage' => 0.200,
                'rate' => 7000.00,
                'making_charge' => 500.00,
                'making_type' => 'per_gram',
                'labor_charge' => 0.00,
            ], $itemOverrides)],
        ], $orderOverrides))['order']->fresh(['items', 'customer', 'payments.bank', 'bank']);
    }

    public function test_settings_mpin_set_change_rate_limit_and_calculation_snapshot(): void
    {
        // Before setting a custom PIN, settings page shows default status and calculation note
        $initialHtml = $this->get(route('vendor.orders.settings'))->assertOk()->getContent();
        $this->assertStringContainsString('M-PIN not set (default in use)', $initialHtml);
        $this->assertStringContainsString('Changes apply to new orders only; saved orders keep their own calculation.', $initialHtml);

        // Set initial custom M-PIN
        $setRes = $this->postJson(route('vendor.orders.settings.save'), [
            'settings' => [
                'delete_mpin' => '1357',
                'delete_mpin_confirmation' => '1357',
                'making_weight_basis' => 'gross',
                'fine_formula' => 'tunch_wastage',
                'amount_round' => '0',
            ],
        ]);
        $setRes->assertOk()->assertJsonPath('mpin_is_set', true);
        $this->assertStringNotContainsString('1357', $setRes->getContent());
        $this->assertArrayNotHasKey('delete_mpin', (array) $setRes->json('settings'));
        $this->assertDatabaseHas('order_logs', ['action' => 'MPIN_CHANGED', 'order_id' => null]);

        // Settings page now shows "M-PIN is set" and never exposes PIN or hash
        $rawSettings = json_decode((string) DB::table('order_settings')->where('shop_id', 1)->value('settings'), true);
        $hash = (string) ($rawSettings['delete_mpin'] ?? '');
        $this->assertNotEmpty($hash);

        $afterHtml = $this->get(route('vendor.orders.settings'))->assertOk()->getContent();
        $this->assertStringContainsString('M-PIN is set', $afterHtml);
        $this->assertStringNotContainsString('1357', $afterHtml);
        $this->assertStringNotContainsString($hash, $afterHtml);

        // Order board JU_ORDER_SET includes non-sensitive settings and never delete_mpin
        $boardHtml = $this->get(route('vendor.orders.list'))->assertOk()->getContent();
        $this->assertSame(1, preg_match('/window\.JU_ORDER_SET\s*=\s*(\{.*?\});/s', $boardHtml, $juMatches));
        $juSet = json_decode($juMatches[1], true);
        $this->assertSame('gross', $juSet['making_weight_basis'] ?? null);
        $this->assertArrayNotHasKey('delete_mpin', (array) $juSet);
        $this->assertStringNotContainsString($hash, $boardHtml);

        // 5 wrong current-PIN tries -> 422, 6th try -> 429
        RateLimiter::clear('order-mpin-change:guest|127.0.0.1');
        for ($i = 1; $i <= 5; $i++) {
            $this->postJson(route('vendor.orders.settings.save'), [
                'settings' => [
                    'current_mpin' => '0000',
                    'delete_mpin' => '2468',
                    'delete_mpin_confirmation' => '2468',
                ],
            ])->assertStatus(422);
        }

        $this->postJson(route('vendor.orders.settings.save'), [
            'settings' => [
                'current_mpin' => '1357',
                'delete_mpin' => '2468',
                'delete_mpin_confirmation' => '2468',
            ],
        ])->assertStatus(429)->assertJsonPath('message', 'Too many attempts, try again later');

        RateLimiter::clear('order-mpin-change:guest|127.0.0.1');

        // Valid change with current PIN succeeds and logs MPIN_CHANGED without PIN
        $changeRes = $this->postJson(route('vendor.orders.settings.save'), [
            'settings' => [
                'current_mpin' => '1357',
                'delete_mpin' => '2468',
                'delete_mpin_confirmation' => '2468',
            ],
        ])->assertOk();
        $this->assertStringNotContainsString('1357', $changeRes->getContent());
        $this->assertStringNotContainsString('2468', $changeRes->getContent());
        $this->assertSame(2, OrderLog::where('action', 'MPIN_CHANGED')->count());

        // Create order #1 under gross + tunch_wastage (making = 500*12 = 6000)
        $grossOrder = $this->createOrderWithItem();
        $this->assertSame('6000.00', (string) $grossOrder->total_making);

        // Change calculation settings to net + tunch (no wastage) + round 10
        $this->postJson(route('vendor.orders.settings.save'), [
            'settings' => [
                'making_weight_basis' => 'net',
                'fine_formula' => 'tunch',
                'amount_round' => '10',
            ],
        ])->assertOk();

        // Order #2 uses new settings (fine = 10*0.916 = 9.160, metal = 64120, making = 500*10 = 5000, total = 69120 + 200 = 69320)
        $netOrder = $this->createOrderWithItem();
        $this->assertSame('5000.00', (string) $netOrder->total_making);
        $this->assertSame('69320.00', (string) $netOrder->total_payable);

        // Order #1 still prints its original 6,000 making
        $this->get(route('vendor.orders.print', $grossOrder))
            ->assertOk()
            ->assertSee('₹6,000');
    }

    public function test_receive_updates_order_totals_with_logs_and_refund_requires_tick_and_prints_on_bill(): void
    {
        OrderSetting::saveForShop([
            'making_weight_basis' => 'gross',
            'fine_formula' => 'tunch_wastage',
            'amount_round' => '1',
        ]);

        $karigar = Karigar::create(['shop_id' => 1, 'name' => 'Raju Karigar', 'phone' => '9826099988']);
        $order = $this->createOrderWithItem([], ['cash_adv' => 5000.00, 'misc_charges' => 200.00]);
        $item = $order->items->first();

        // Original: gross=12, less=2, net=10, fine=9.360, metal=65520, making=6000, item_total=71520, total_payable=71720, balance_due=66720
        $this->assertSame('71720.00', (string) $order->total_payable);

        $this->postJson(route('vendor.orders.karigars.issue'), [
            'order_id' => $order->id,
            'karigar_id' => $karigar->id,
            'selected_item_ids' => (string) $item->id,
            'fine_issued_gold' => 9.500,
        ])->assertStatus(201);

        // Receive with heavier gross=14.000, less=2.000 -> net=12.000, wastage=0.300 -> fine=11.292
        // metal = 11.292 * 7000 = 79044, making(gross) = 500 * 14 = 7000 -> item_total = 86044, total_payable = 86244, balance_due = 81244
        $this->postJson(route('vendor.orders.receive', $order), [
            'items' => [[
                'order_item_id' => $item->id,
                'received_gross_wt' => 14.000,
                'received_less_wt' => 2.000,
                'wastage_gm' => 0.300,
                'labour_paid' => 300.00,
            ]],
        ])->assertOk();

        $order->refresh();
        $this->assertSame(Order::STATUS_READY, (int) $order->status);
        $this->assertSame('7000.00', (string) $order->total_making);
        $this->assertSame('86244.00', (string) $order->total_payable);
        $this->assertSame('81244.00', (string) $order->balance_due);

        $receivedLog = OrderLog::where('order_id', $order->id)->where('action', 'RECEIVED')->first();
        $this->assertNotNull($receivedLog);
        $this->assertEquals(71720.00, $receivedLog->old_values['total_payable']);
        $this->assertEquals(86244.00, $receivedLog->new_values['total_payable']);

        // Billing list, detail, and receipt all reflect the updated 86,244 total
        $billingHtml = $this->getJson(route('vendor.orders.billing'))->json('html');
        $this->assertStringContainsString('data-bill="86244"', $billingHtml);
        $this->assertStringContainsString('data-collect="81244"', $billingHtml);
        $this->assertStringContainsString('86,244.00', $this->get(route('vendor.orders.detail', $order))->assertOk()->getContent());
        $this->assertStringContainsString('₹86,244', $this->get(route('vendor.orders.print', $order))->assertOk()->getContent());

        // Overpayment (cash_paid = 82000 -> balance = 86244 - 5000 - 82000 = -756) blocked without allow_refund
        $this->postJson(route('vendor.orders.bill.store', $order), [
            'cash_paid' => 82000.00,
        ])->assertStatus(422)->assertJsonValidationErrors(['paid_now']);

        // With allow_refund = true, bill succeeds and prints "Refund ₹756.00"
        $billRes = $this->postJson(route('vendor.orders.bill.store', $order), [
            'cash_paid' => 82000.00,
            'allow_refund' => true,
        ]);
        $billRes->assertStatus(201);
        $billId = (int) $billRes->json('bill.id');
        $this->assertEquals(-756.00, (float) $billRes->json('bill.balance'));

        $billHtml = $this->get(route('vendor.orders.bill.print', $billId))->assertOk()->getContent();
        $this->assertStringContainsString('Refund ₹756.00', $billHtml);
    }
}

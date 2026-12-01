<?php

namespace Tests\Feature;

use App\Models\Bank;
use App\Models\Customer;
use App\Models\JewelleryProduct;
use App\Models\JewelleryType;
use App\Models\Karigar;
use App\Models\Order;
use App\Models\OrderBill;
use App\Models\OrderItem;
use App\Models\OrderKarigarAssignment;
use App\Models\OrderLog;
use App\Models\OrderPayment;
use App\Models\OrderSetting;
use Database\Seeders\BankSeeder;
use Database\Seeders\JewelleryCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderSchemaAndModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_order_module_tables_exist(): void
    {
        $tables = [
            'banks',
            'jewellery_types',
            'jewellery_products',
            'karigars',
            'orders',
            'order_karigar_assignments',
            'order_items',
            'order_payments',
            'order_bills',
            'order_logs',
            'order_settings',
        ];

        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected table '{$table}' to exist.");
        }

        $this->assertFalse(Schema::hasColumn('orders', 'stage'));
        $this->assertFalse(Schema::hasColumn('karigars', 'gold_udhar'));
        $this->assertFalse(Schema::hasColumn('karigars', 'silver_udhar'));
        $this->assertFalse(Schema::hasColumn('karigars', 'cash_udhar'));
        $this->assertTrue(Schema::hasColumn('order_items', 'karigar_assignment_id'));
    }

    public function test_order_relations_and_view_compatibility_accessors(): void
    {
        $customer = Customer::create([
            'customer_no' => 'CUST-0001',
            'name' => 'Ramesh Patel',
            'party_type' => 'CUSTOMER',
            'mobile' => '9826011122',
            'city' => 'Indore',
        ]);

        // Customer accessors work when accessed, but MUST NOT appear in Customer JSON
        $this->assertSame('Ramesh Patel', $customer->custo_full_name);
        $this->assertSame('9826011122', $customer->custo_fone);
        $this->assertSame('CUST-0001', $customer->custo_num);
        $this->assertSame('9826011122', $customer->mobile_no);
        $this->assertNull($customer->supplier_name);
        $this->assertNull($customer->supplier_num);

        $customerJson = json_decode(json_encode($customer), true);
        $this->assertArrayNotHasKey('custo_full_name', $customerJson);
        $this->assertArrayNotHasKey('custo_fone', $customerJson);
        $this->assertArrayNotHasKey('custo_num', $customerJson);
        $this->assertArrayNotHasKey('supplier_name', $customerJson);
        $this->assertArrayNotHasKey('supplier_num', $customerJson);
        $this->assertArrayNotHasKey('mobile_no', $customerJson);

        $bank = Bank::create([
            'shop_id' => 1,
            'name' => 'SBI',
            'is_active' => true,
        ]);

        $karigar = Karigar::create([
            'shop_id' => 1,
            'name' => 'Mohan Soni',
            'phone' => '9999988888',
            'specialty' => 'Gold Chains',
        ]);

        $order = Order::create([
            'shop_id' => 1,
            'order_unique' => Order::nextOrderNo(),
            'request_token' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'custo_type' => 'c',
            'custo_name' => $customer->name,
            'custo_phone' => $customer->mobile,
            'order_date' => '2026-12-01',
            'delivery_date' => '2026-12-08',
            'is_urgent' => true,
            'rate_type' => 'fixed',
            'metal_rate' => 7500.00,
            'total_making' => 3000.00,
            'misc_charges' => 200.00,
            'total_payable' => 78200.00,
            'cash_adv' => 5000.00,
            'online_adv' => 10000.00,
            'bank_id' => $bank->id,
            'metal_adv_type' => 'both',
            'metal_adv_category' => 'kacha',
            'gold_adv_category' => 'kacha',
            'gold_adv_gross' => 2.500,
            'gold_adv_net' => 2.500,
            'gold_adv_tunch' => 91.67,
            'gold_adv_wt' => 2.292,
            'gold_adv_rate' => 75000.00,
            'gold_adv_amount' => 17190.00,
            'silver_adv_category' => 'bullion',
            'silver_adv_gross' => 10.000,
            'silver_adv_net' => 10.000,
            'silver_adv_tunch' => 100.00,
            'silver_adv_wt' => 10.000,
            'silver_adv_rate' => 900.00,
            'silver_adv_amount' => 900.00,
            'metal_adv_wt' => 12.292,
            'metal_adv_amount' => 18090.00,
            'balance_due' => 45110.00,
            'status' => Order::STATUS_IN_PROCESS,
            'karigar_id' => $karigar->id,
        ]);

        $assignment = OrderKarigarAssignment::create([
            'order_id' => $order->id,
            'karigar_id' => $karigar->id,
            'metal_type' => 'GOLD',
            'approx_weight' => 10.000,
            'less_weight' => 0.000,
            'net_weight' => 10.000,
            'wastage_per' => 2.00,
            'wastage_gm' => 0.200,
            'approx_fine' => 9.367,
            'fine_issued_gm' => 9.367,
            'cash_issued' => 500.00,
            'status' => 'issued',
        ]);

        $item = OrderItem::create([
            'order_id' => $order->id,
            'karigar_assignment_id' => $assignment->id,
            'sort_order' => 1,
            'metal_type' => 'GOLD',
            'jewellery_type' => 'Chain',
            'product_name' => 'Rope Chain',
            'purity' => '22K',
            'touch' => 91.67,
            'qty' => 1,
            'gross_wt' => 10.000,
            'less_wt' => 0.000,
            'net_wt' => 10.000,
            'wastage_per' => 0.200,
            'wastage_percent' => 2.00,
            'fine_wt' => 9.367,
            'rate' => 7500.00,
            'making_charge' => 300.00,
            'making_type' => 'per_gram',
            'labor_charge' => 0.00,
            'total_amount' => 73252.50,
            'item_remarks' => '20 inch length',
            'status' => 'in_process',
        ]);

        $assignment->update(['order_item_id' => [$item->id]]);

        OrderPayment::create([
            'order_id' => $order->id,
            'mode' => 'ONLINE',
            'bank_id' => $bank->id,
            'bank_name' => $bank->name,
            'amount' => 10000.00,
            'source' => 'ORDER_ADVANCE',
            'sort_order' => 1,
            'paid_at' => now(),
        ]);

        $bill = OrderBill::create([
            'order_id' => $order->id,
            'bill_no' => OrderBill::nextBillNo(),
            'bill_date' => '2026-12-08',
            'items_total' => 78000.00,
            'misc_charges' => 200.00,
            'discount' => 0.00,
            'total_amount' => 78200.00,
            'advance_adjusted' => 33090.00,
            'paid_now' => 45110.00,
            'payment_mode' => 'CASH',
            'balance' => 0.00,
        ]);

        OrderLog::create([
            'order_id' => $order->id,
            'action' => 'CREATED',
            'to_stage' => 'order',
            'new_values' => ['order_unique' => $order->order_unique],
        ]);

        $order->refresh();

        $this->assertSame($customer->id, $order->custo_id);
        $this->assertSame('karigar', $order->stage);
        $this->assertSame(2.292, $order->getGoldAdvWeight());
        $this->assertSame(10.0, $order->getSilverAdvWeight());
        $this->assertSame($customer->id, $order->party->id);
        $this->assertSame($bank->id, $order->bank->id);
        $this->assertSame($karigar->id, $order->karigar->id);
        $this->assertCount(1, $order->items);
        $this->assertCount(1, $order->payments);
        $this->assertCount(1, $order->karigarIssues);
        $this->assertCount(1, $order->bills);
        $this->assertCount(1, $order->logs);
        $this->assertSame($bill->id, $order->bills->first()->id);
        $this->assertSame([$item->id], $order->latestIssue->order_item_id);

        // OrderItem $appends inside json_encode($order->items)
        $encodedItems = json_decode(json_encode($order->items), true);
        $this->assertSame($order->id, $encodedItems[0]['jewelry_order_id']);
        $this->assertSame('Mohan Soni', $encodedItems[0]['karigar_name']);
        $this->assertEquals(73252.50, $encodedItems[0]['amount']);
        $this->assertEquals(73252.50, $encodedItems[0]['item_total']);
    }

    public function test_order_and_bill_number_sequence_and_soft_delete(): void
    {
        $customer = Customer::create([
            'customer_no' => 'CUST-0002',
            'name' => 'Sunita Sharma',
            'mobile' => '9893022233',
        ]);

        $no1 = Order::nextOrderNo();
        $this->assertSame('ORD-000001', $no1);

        $order1 = Order::create([
            'shop_id' => 1,
            'order_unique' => $no1,
            'customer_id' => $customer->id,
            'order_date' => '2026-12-01',
            'status' => Order::STATUS_PENDING,
        ]);

        // Soft delete order1; nextOrderNo must still generate ORD-000002 (never reuse)
        $order1->delete();
        $this->assertSoftDeleted('orders', ['id' => $order1->id]);
        $this->assertSame('ORD-000002', Order::nextOrderNo());

        $order1->restore();
        $this->assertNotSoftDeleted('orders', ['id' => $order1->id]);

        $billNo1 = OrderBill::nextBillNo();
        $this->assertSame('BILL-000001', $billNo1);

        OrderBill::create([
            'order_id' => $order1->id,
            'bill_no' => $billNo1,
            'bill_date' => '2026-12-01',
        ]);

        $this->assertSame('BILL-000002', OrderBill::nextBillNo());
    }

    public function test_karigar_aadhaar_and_pan_are_encrypted_and_hidden_and_soft_deletable(): void
    {
        $karigar = Karigar::create([
            'shop_id' => 1,
            'name' => 'Kishan Lal',
            'phone' => '9876543210',
            'adhar' => '123456789012',
            'pan' => 'ABCDE1234F',
        ]);

        $raw = DB::table('karigars')->where('id', $karigar->id)->first();
        $this->assertNotSame('123456789012', $raw->adhar);
        $this->assertNotSame('ABCDE1234F', $raw->pan);

        $karigar->refresh();
        $this->assertSame('123456789012', $karigar->adhar);
        $this->assertSame('ABCDE1234F', $karigar->pan);

        $json = json_decode(json_encode($karigar), true);
        $this->assertArrayNotHasKey('adhar', $json);
        $this->assertArrayNotHasKey('pan', $json);

        $karigar->delete();
        $this->assertSoftDeleted('karigars', ['id' => $karigar->id]);
    }

    public function test_order_settings_mpin_hashing_exclusion_and_calculation_defaults(): void
    {
        // Defaults before any DB row exists
        $defaults = OrderSetting::forShop(1);
        $this->assertSame('gross', $defaults['making_weight_basis']);
        $this->assertSame('tunch_wastage', $defaults['fine_formula']);
        $this->assertSame('1', $defaults['amount_round']);
        $this->assertArrayNotHasKey('delete_mpin', $defaults);
        $this->assertNull(OrderSetting::get('delete_mpin', null, 1));
        $this->assertFalse(OrderSetting::hasDeleteMpin(1));

        // Config fallback works when no custom M-PIN is set
        $this->assertTrue(OrderSetting::checkDeleteMpin(config('order.delete_pin', '1234'), 1));
        $this->assertFalse(OrderSetting::checkDeleteMpin('9999', 1));

        // Save custom M-PIN
        $returned = OrderSetting::saveForShop([
            'delete_mpin' => '5678',
            'making_weight_basis' => 'net',
        ], 1);

        $this->assertArrayNotHasKey('delete_mpin', $returned);
        $this->assertSame('net', $returned['making_weight_basis']);
        $this->assertTrue(OrderSetting::hasDeleteMpin(1));

        // Raw DB row contains Hash::make() of '5678', not plaintext
        $row = OrderSetting::where('shop_id', 1)->firstOrFail();
        $this->assertNotSame('5678', $row->settings['delete_mpin']);
        $this->assertTrue(Hash::check('5678', $row->settings['delete_mpin']));

        // Serializing model or calling forShop()/get() must NEVER expose delete_mpin
        $this->assertArrayNotHasKey('delete_mpin', OrderSetting::forShop(1));
        $this->assertNull(OrderSetting::get('delete_mpin', null, 1));
        $modelArr = $row->toArray();
        $this->assertArrayNotHasKey('delete_mpin', $modelArr['settings']);

        // checkDeleteMpin now checks the saved PIN (and rejects old fallback 1234)
        $this->assertTrue(OrderSetting::checkDeleteMpin('5678', 1));
        $this->assertFalse(OrderSetting::checkDeleteMpin('1234', 1));

        // Updating another setting preserves the stored M-PIN hash
        OrderSetting::saveForShop(['allow_skip' => false], 1);
        $this->assertTrue(OrderSetting::checkDeleteMpin('5678', 1));

        // Invalid M-PIN rejected
        $this->expectException(\InvalidArgumentException::class);
        OrderSetting::saveForShop(['delete_mpin' => '12'], 1);
    }

    public function test_seeders_populate_banks_and_jewellery_catalog(): void
    {
        $this->seed(BankSeeder::class);
        $this->seed(JewelleryCatalogSeeder::class);

        $this->assertCount(3, Bank::all());
        $this->assertGreaterThanOrEqual(4, JewelleryType::where('metal', 'GOLD')->count());
        $this->assertGreaterThanOrEqual(3, JewelleryType::where('metal', 'SILVER')->count());
        $this->assertGreaterThanOrEqual(10, JewelleryProduct::count());
    }
}

<?php

namespace Tests\Feature;

use App\Models\Bank;
use App\Models\BullionStock;
use App\Models\ShopCash;
use App\Models\StockSummaryLog;
use App\Services\StockSummaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StockSummaryTest extends TestCase
{
    use RefreshDatabase;

    private function createBank(array $overrides = []): Bank
    {
        $bank = new Bank();
        $bank->shop_id = $overrides['shop_id'] ?? 1;
        $bank->name = $overrides['name'] ?? 'State Bank of India';
        $bank->account_no = $overrides['account_no'] ?? '123456789012';
        $bank->account_no_masked = $overrides['account_no_masked'] ?? '•••• 9012';
        $bank->balance = $overrides['balance'] ?? 0;
        $bank->is_active = $overrides['is_active'] ?? true;
        $bank->save();

        return $bank;
    }

    public function test_page_returns_200_on_empty_db_and_auto_creates_zero_rows(): void
    {
        $this->assertDatabaseCount('bullion_stocks', 0);
        $this->assertDatabaseCount('shop_cash', 0);

        $response = $this->get(route('vendor.stock_summary.index'));

        $response->assertOk()
            ->assertSee('All Stock')
            ->assertSee('Inventory Stock')
            ->assertSee('Bullion Stock')
            ->assertSee('Kaccha Stock')
            ->assertSee('Girvi Stock')
            ->assertSee('Udhari Summary')
            ->assertSee('Amount Summary')
            ->assertSee('Shop Metal Stock Total')
            ->assertSee('Grand Total Stock Overview');

        $this->assertDatabaseHas('bullion_stocks', ['shop_id' => 1, 'metal' => 'GOLD', 'fine_weight' => '0.000']);
        $this->assertDatabaseHas('bullion_stocks', ['shop_id' => 1, 'metal' => 'SILVER', 'fine_weight' => '0.000']);
        $this->assertDatabaseHas('shop_cash', ['shop_id' => 1, 'amount' => '0.00']);
    }

    public function test_page_displays_existing_database_values_and_helpers(): void
    {
        BullionStock::create(['shop_id' => 1, 'metal' => 'GOLD', 'fine_weight' => 98.000]);
        BullionStock::create(['shop_id' => 1, 'metal' => 'SILVER', 'fine_weight' => 250.500]);
        ShopCash::create(['shop_id' => 1, 'amount' => 5608600]);
        $this->createBank(['name' => 'State Bank of India', 'account_no_masked' => '•••• 4821', 'balance' => 900000]);

        $response = $this->get(route('vendor.stock_summary.index'));

        $response->assertOk()
            ->assertSee('98.000')
            ->assertSee('250.500')
            ->assertSee('₹56,08,600')
            ->assertSee('₹9,00,000')
            ->assertSee('₹65,08,600')
            ->assertSee('•••• 4821');

        $this->assertSame('₹56,08,600', inr(5608600));
        $this->assertSame('− ₹12,005', inr(-12005));
        $this->assertSame('98.000', wt(98));
        $this->assertSame('−3.129', wt(-3.129, true));
    }

    public function test_worked_shop_metal_grand_total_and_liquidity_formulas(): void
    {
        $service = app(StockSummaryService::class);

        $inventory = [
            'gold' => ['gross' => 70.000, 'net' => 63.700, 'fine' => 51.342],
            'silver' => ['gross' => 0.0, 'net' => 0.0, 'fine' => 0.0],
            'artificial' => ['items' => 12, 'cost' => 5000.0],
            'stone' => ['items' => 8, 'net' => 4.250, 'cost' => 15000.0],
            'franchise' => ['net' => 0.0, 'items' => 0, 'cost' => 0.0],
        ];
        $bullion = ['gold_fine' => 98.000, 'silver_fine' => 0.0];
        $kaccha = [
            'gold' => ['weight' => 0.0, 'fine' => 0.0, 'pcs' => 0],
            'silver' => ['weight' => 0.0, 'fine' => 0.0, 'pcs' => 0],
        ];
        $udhari = [
            'amount' => ['out' => 20005.0, 'in' => 8000.0, 'total' => -12005.0],
            'gold' => ['out' => 3.129, 'in' => 0.0, 'total' => -3.129],
            'silver' => ['out' => 0.0, 'in' => 0.0, 'total' => 0.0],
        ];
        $girvi = ['total_given' => 0.0, 'recovered' => 0.0, 'pending' => 0.0, 'total_items' => 0];
        $amount = [
            'shop_cash' => 5608600.0,
            'banks' => [
                ['id' => 1, 'name' => 'SBI', 'account_no_masked' => '•••• 1111', 'balance' => 900000.0],
            ],
            'bank_total' => 900000.0,
            'total' => 6508600.0,
        ];

        $shopMetal = $service->shopMetal(1, $inventory, $bullion, $kaccha);
        $this->assertSame(149.342, $shopMetal['gold']['fine']);
        $this->assertSame(161.700, $shopMetal['gold']['net']);
        $this->assertSame(168.000, $shopMetal['gold']['gross']);

        $grand = $service->grandTotal(1, $inventory, $shopMetal, $udhari, $girvi, $amount);
        $this->assertSame(146.213, $grand['metals']['gold']['fine']);
        $this->assertSame(158.571, $grand['metals']['gold']['net']);
        $this->assertSame(164.871, $grand['metals']['gold']['gross']);
        $this->assertSame(8, $grand['stone_pcs']);
        $this->assertSame(12, $grand['artificial_pcs']);
        $this->assertSame(20, $grand['total_items']);
        $this->assertSame(5608600.0, $grand['cash']);
        $this->assertSame(900000.0, $grand['bank']);
        $this->assertSame(-12005.0, $grand['udhar']);
        $this->assertSame(0.0, $grand['girvi']);
        $this->assertSame(6496595.0, $grand['liquidity']);
    }

    public function test_total_amount_includes_multiple_active_banks_and_excludes_inactive(): void
    {
        ShopCash::create(['shop_id' => 1, 'amount' => 100000]);
        $this->createBank(['name' => 'SBI', 'balance' => 250000.50, 'is_active' => true]);
        $this->createBank(['name' => 'HDFC', 'balance' => 149999.50, 'is_active' => true]);
        $this->createBank(['name' => 'Closed Bank', 'balance' => 999999.00, 'is_active' => false]);

        $summary = app(StockSummaryService::class)->summary(1);

        $this->assertCount(2, $summary['amount']['banks']);
        $this->assertSame(400000.0, $summary['amount']['bank_total']);
        $this->assertSame(500000.0, $summary['amount']['total']);
        $this->assertSame(500000.0, $summary['grand_total']['liquidity']);
    }

    public function test_bullion_update_validates_saves_logs_and_returns_updated_totals(): void
    {
        BullionStock::create(['shop_id' => 1, 'metal' => 'GOLD', 'fine_weight' => 10.500]);

        $url = route('vendor.stock_summary.bullion.update', ['metal' => 'gold']);

        $this->patchJson($url, ['fine_weight' => -1])->assertStatus(422)->assertJsonPath('status', 'error');
        $this->patchJson($url, ['fine_weight' => '12.3456'])->assertStatus(422)->assertJsonPath('status', 'error');
        $this->patchJson($url, ['fine_weight' => 'abc'])->assertStatus(422)->assertJsonPath('status', 'error');

        $res = $this->patchJson($url, [
            'fine_weight' => '98.125',
            'remark' => 'Vault count verified',
        ]);

        $res->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('summary.bullion.gold_fine', 98.125)
            ->assertJsonPath('summary.shop_metal.gold.fine', 98.125)
            ->assertJsonPath('summary.grand_total.metals.gold.fine', 98.125);

        $this->assertDatabaseHas('bullion_stocks', ['shop_id' => 1, 'metal' => 'GOLD', 'fine_weight' => '98.125']);
        $log = StockSummaryLog::query()->where('target', 'BULLION_GOLD')->first();
        $this->assertNotNull($log);
        $this->assertSame('10.500', (string) $log->old_value);
        $this->assertSame('98.125', (string) $log->new_value);
        $this->assertSame('Vault count verified', $log->remark);
    }

    public function test_cash_and_bank_update_validate_save_log_and_recalculate(): void
    {
        ShopCash::create(['shop_id' => 1, 'amount' => 5000]);
        $bank = $this->createBank(['name' => 'ICICI', 'balance' => 10000]);

        $cashUrl = route('vendor.stock_summary.cash.update');
        $this->patchJson($cashUrl, ['amount' => -5])->assertStatus(422)->assertJsonPath('status', 'error');
        $this->patchJson($cashUrl, ['amount' => '100.123'])->assertStatus(422)->assertJsonPath('status', 'error');
        $this->patchJson($cashUrl, ['amount' => 'oops'])->assertStatus(422)->assertJsonPath('status', 'error');

        $this->patchJson($cashUrl, ['amount' => '5608600', 'remark' => 'Opening cash'])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('summary.amount.shop_cash', 5608600)
            ->assertJsonPath('summary.amount.total', 5618600)
            ->assertJsonPath('summary.grand_total.liquidity', 5618600);

        $this->assertDatabaseHas('stock_summary_logs', [
            'target' => 'SHOP_CASH',
            'old_value' => '5000.000',
            'new_value' => '5608600.000',
            'remark' => 'Opening cash',
        ]);

        $bankUrl = route('vendor.stock_summary.bank.update', ['bank' => $bank->id]);
        $this->patchJson($bankUrl, ['amount' => -1])->assertStatus(422)->assertJsonPath('status', 'error');
        $this->patchJson($bankUrl, ['amount' => '9.999'])->assertStatus(422)->assertJsonPath('status', 'error');
        $this->patchJson($bankUrl, ['amount' => 'xyz'])->assertStatus(422)->assertJsonPath('status', 'error');

        $this->patchJson($bankUrl, ['amount' => '900000', 'remark' => 'Bank statement'])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('summary.amount.bank_total', 900000)
            ->assertJsonPath('summary.amount.total', 6508600)
            ->assertJsonPath('summary.grand_total.liquidity', 6508600);

        $this->assertDatabaseHas('banks', ['id' => $bank->id, 'balance' => '900000.00']);
        $this->assertDatabaseHas('stock_summary_logs', [
            'target' => 'BANK',
            'target_id' => $bank->id,
            'old_value' => '10000.000',
            'new_value' => '900000.000',
            'remark' => 'Bank statement',
        ]);
    }

    public function test_unknown_bank_returns_404_json(): void
    {
        $this->patchJson(route('vendor.stock_summary.bank.update', ['bank' => 999999]), [
            'amount' => 100,
        ])
            ->assertStatus(404)
            ->assertJson([
                'status' => 'error',
                'message' => 'Bank not found',
            ]);
    }

    public function test_query_count_does_not_grow_with_number_of_banks(): void
    {
        BullionStock::create(['shop_id' => 1, 'metal' => 'GOLD', 'fine_weight' => 1]);
        BullionStock::create(['shop_id' => 1, 'metal' => 'SILVER', 'fine_weight' => 2]);
        ShopCash::create(['shop_id' => 1, 'amount' => 1000]);

        $this->createBank(['name' => 'Bank 1', 'balance' => 100]);
        $this->createBank(['name' => 'Bank 2', 'balance' => 200]);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get(route('vendor.stock_summary.index'))->assertOk();
        $queriesWith2 = count(DB::getQueryLog());
        DB::disableQueryLog();

        for ($i = 3; $i <= 15; $i++) {
            $this->createBank(['name' => "Bank {$i}", 'balance' => $i * 100]);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get(route('vendor.stock_summary.index'))->assertOk();
        $queriesWith15 = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame($queriesWith2, $queriesWith15);
        $this->assertLessThanOrEqual(5, $queriesWith15);
    }
}

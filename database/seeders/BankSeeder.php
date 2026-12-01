<?php

namespace Database\Seeders;

use App\Models\Bank;
use Illuminate\Database\Seeder;

class BankSeeder extends Seeder
{
    /**
     * Seed default banks for the order module.
     */
    public function run(): void
    {
        $shopId = (int) config('shop.id', 1);

        $banks = [
            ['shop_id' => $shopId, 'name' => 'State Bank of India (SBI)', 'account_no' => 'SBI-1001', 'is_active' => true],
            ['shop_id' => $shopId, 'name' => 'HDFC Bank', 'account_no' => 'HDFC-2002', 'is_active' => true],
            ['shop_id' => $shopId, 'name' => 'ICICI Bank', 'account_no' => 'ICICI-3003', 'is_active' => true],
        ];

        foreach ($banks as $bank) {
            Bank::firstOrCreate(
                ['shop_id' => $bank['shop_id'], 'name' => $bank['name']],
                $bank
            );
        }
    }
}

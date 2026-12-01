<?php

namespace Database\Seeders;

use App\Models\JewelleryProduct;
use App\Models\JewelleryType;
use Illuminate\Database\Seeder;

class JewelleryCatalogSeeder extends Seeder
{
    /**
     * Seed default GOLD and SILVER jewellery types and products.
     */
    public function run(): void
    {
        $catalog = [
            'GOLD' => [
                'Ring' => [
                    ['item_name' => 'Ladies Ring', 'tounch' => 91.67, 'karet' => '22K', 'wastage' => 0.150, 'labour_value' => 300.00],
                    ['item_name' => 'Gents Ring', 'tounch' => 91.67, 'karet' => '22K', 'wastage' => 0.200, 'labour_value' => 350.00],
                ],
                'Chain' => [
                    ['item_name' => 'Rope Chain', 'tounch' => 91.67, 'karet' => '22K', 'wastage' => 0.300, 'labour_value' => 450.00],
                    ['item_name' => 'Box Chain', 'tounch' => 91.67, 'karet' => '22K', 'wastage' => 0.250, 'labour_value' => 400.00],
                ],
                'Bangle' => [
                    ['item_name' => 'Kada', 'tounch' => 91.67, 'karet' => '22K', 'wastage' => 0.400, 'labour_value' => 500.00],
                    ['item_name' => 'Patla', 'tounch' => 91.67, 'karet' => '22K', 'wastage' => 0.350, 'labour_value' => 450.00],
                ],
                'Earring' => [
                    ['item_name' => 'Jhumka', 'tounch' => 75.00, 'karet' => '18K', 'wastage' => 0.200, 'labour_value' => 350.00],
                    ['item_name' => 'Tops', 'tounch' => 91.67, 'karet' => '22K', 'wastage' => 0.100, 'labour_value' => 250.00],
                ],
            ],
            'SILVER' => [
                'Anklet' => [
                    ['item_name' => 'Payal', 'tounch' => 92.50, 'karet' => '925', 'wastage' => 0.500, 'labour_value' => 200.00],
                    ['item_name' => 'Bichiya', 'tounch' => 80.00, 'karet' => '800', 'wastage' => 0.200, 'labour_value' => 100.00],
                ],
                'Bracelet' => [
                    ['item_name' => 'Silver Kada', 'tounch' => 92.50, 'karet' => '925', 'wastage' => 0.400, 'labour_value' => 250.00],
                ],
                'Pooja Item' => [
                    ['item_name' => 'Silver Coin', 'tounch' => 100.00, 'karet' => '999', 'wastage' => 0.000, 'labour_value' => 50.00],
                    ['item_name' => 'Silver Diya', 'tounch' => 92.50, 'karet' => '925', 'wastage' => 0.300, 'labour_value' => 150.00],
                ],
            ],
        ];

        foreach ($catalog as $metal => $types) {
            foreach ($types as $typeName => $products) {
                $type = JewelleryType::firstOrCreate([
                    'metal' => $metal,
                    'name' => $typeName,
                ]);

                foreach ($products as $prod) {
                    JewelleryProduct::firstOrCreate(
                        [
                            'jewellery_type_id' => $type->id,
                            'item_name' => $prod['item_name'],
                        ],
                        $prod
                    );
                }
            }
        }
    }
}

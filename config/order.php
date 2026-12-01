<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Order Module Configuration
    |--------------------------------------------------------------------------
    */

    'delete_pin' => '1234',
    'order_no_prefix' => 'ORD-',
    'bill_no_prefix' => 'BILL-',

    'karats' => [
        'GOLD' => [
            ['title' => '24K', 'karat_code' => 24, 'purity_value' => '100.00', 'is_default' => 0],
            ['title' => '22K', 'karat_code' => 22, 'purity_value' => '91.67', 'is_default' => 1],
            ['title' => '20K', 'karat_code' => 20, 'purity_value' => '83.33', 'is_default' => 0],
            ['title' => '18K', 'karat_code' => 18, 'purity_value' => '72.99', 'is_default' => 0],
        ],
        'SILVER' => [
            ['title' => '999', 'karat_code' => 999, 'purity_value' => '100.00', 'is_default' => 1],
            ['title' => '925', 'karat_code' => 925, 'purity_value' => '92.50', 'is_default' => 0],
            ['title' => '800', 'karat_code' => 800, 'purity_value' => '80.00', 'is_default' => 0],
        ],
    ],
];

<?php

use App\Http\Controllers\Vendor\StockSummaryController;
use Illuminate\Support\Facades\Route;

require_once app_path('Helpers/stock_summary.php');

$missingBankCallback = function () {
    return response()->json([
        'status' => 'error',
        'message' => 'Bank not found',
    ], 404);
};

Route::prefix('vendors/stock-summary')->as('vendor.stock_summary.')->group(function () use ($missingBankCallback) {
    Route::get('/', [StockSummaryController::class, 'index'])
        ->middleware('throttle:120,1')
        ->name('index');

    Route::patch('/bullion/{metal}', [StockSummaryController::class, 'updateBullion'])
        ->whereIn('metal', ['gold', 'silver'])
        ->middleware('throttle:30,1')
        ->name('bullion.update');

    Route::patch('/cash', [StockSummaryController::class, 'updateCash'])
        ->middleware('throttle:30,1')
        ->name('cash.update');

    Route::patch('/bank/{bank}', [StockSummaryController::class, 'updateBank'])
        ->whereNumber('bank')
        ->middleware('throttle:30,1')
        ->name('bank.update')
        ->missing($missingBankCallback);
});

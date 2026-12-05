<?php

use App\Http\Controllers\Vendor\Order\OrderController;
use App\Http\Controllers\Vendor\Order\OrderSettingController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

$missingOrderCallback = function (Request $request) {
    if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
        return response()->json(['message' => 'Order not found'], 404);
    }
    abort(404, 'Order not found');
};

$missingCustomerCallback = function (Request $request) {
    return response()->json(['message' => 'Party not found'], 404);
};

$comingLaterJsonOrView = function (Request $request) {
    if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
        return response()->json([
            'status' => 'error',
            'message' => 'Coming in a later phase',
        ], 501);
    }

    return response()->view('vendors.orders.coming_soon', [], 501);
};

Route::prefix('vendors/orders')->as('vendor.orders.')->group(function () use ($missingOrderCallback, $missingCustomerCallback) {
    // Lists (board views; AJAX returns empty payload until Phase 4)
    Route::get('/', [OrderController::class, 'list'])
        ->middleware('throttle:120,1')
        ->name('list');
    Route::get('/karigar-list', [OrderController::class, 'karigarList'])
        ->middleware('throttle:120,1')
        ->name('karigar_list');
    Route::get('/billing', [OrderController::class, 'billingList'])
        ->middleware('throttle:120,1')
        ->name('billing');

    // Create / Edit / Store / Update (Phase 3)
    Route::get('/create', [OrderController::class, 'create'])
        ->middleware('throttle:120,1')
        ->name('create');
    Route::post('/store', [OrderController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('store');
    Route::get('/{order}/edit', [OrderController::class, 'edit'])
        ->whereNumber('order')
        ->middleware('throttle:120,1')
        ->name('edit')
        ->missing($missingOrderCallback);
    Route::match(['post', 'put', 'patch'], '/{order}/update', [OrderController::class, 'update'])
        ->whereNumber('order')
        ->middleware('throttle:30,1')
        ->name('update')
        ->missing($missingOrderCallback);

    // Party search & udhar
    Route::get('/search-party', [OrderController::class, 'searchParty'])
        ->middleware('throttle:120,1')
        ->name('search_party');
    Route::get('/get-udhar/{customer}', [OrderController::class, 'getUdhar'])
        ->whereNumber('customer')
        ->middleware('throttle:120,1')
        ->name('get_udhar')
        ->missing($missingCustomerCallback);

    // Order settings
    Route::get('/settings', [OrderSettingController::class, 'index'])
        ->middleware('throttle:120,1')
        ->name('settings');
    Route::post('/settings/save', [OrderSettingController::class, 'save'])
        ->middleware('throttle:30,1')
        ->name('settings.save');
    Route::post('/settings/field', [OrderSettingController::class, 'saveField'])
        ->middleware('throttle:30,1')
        ->name('settings.field');

    // Later phases (501 JSON for AJAX / Coming soon for web)
    Route::match(['delete', 'post'], '/{order}/delete', [OrderController::class, 'destroy'])
        ->whereNumber('order')
        ->middleware('throttle:30,1')
        ->name('destroy')
        ->missing($missingOrderCallback);
    Route::post('/bulk-delete', [OrderController::class, 'bulkDelete'])
        ->middleware('throttle:30,1')
        ->name('bulk_delete');
    Route::get('/{order}/detail', [OrderController::class, 'detail'])
        ->whereNumber('order')
        ->middleware('throttle:120,1')
        ->name('detail')
        ->missing(fn () => response()->json(['message' => 'Order not found'], 404));
    Route::get('/{order}/print', [OrderController::class, 'print'])
        ->whereNumber('order')
        ->middleware('throttle:120,1')
        ->name('print')
        ->missing($missingOrderCallback);
    Route::post('/bulk-print', [OrderController::class, 'bulkPrint'])
        ->middleware('throttle:30,1')
        ->name('bulk_print');
    Route::get('/assign/{assignment}/print', [OrderController::class, 'assignPrint'])
        ->whereNumber('assignment')
        ->middleware('throttle:120,1')
        ->name('assign.print');

    // Receive from karigar & Bill & Deliver (Phase 5)
    Route::post('/{order}/receive', [OrderController::class, 'receiveFromKarigar'])
        ->whereNumber('order')
        ->middleware('throttle:30,1')
        ->name('receive')
        ->missing($missingOrderCallback);
    Route::post('/{order}/bill', [OrderController::class, 'billAndDeliver'])
        ->whereNumber('order')
        ->middleware('throttle:30,1')
        ->name('bill.store')
        ->missing($missingOrderCallback);
    Route::get('/bills/{bill}/print', [OrderController::class, 'printBill'])
        ->whereNumber('bill')
        ->middleware('throttle:120,1')
        ->name('bill.print');

    // Karigar workflow routes (Phase 5)
    Route::prefix('karigars')->as('karigars.')->group(function () {
        Route::get('/search', [OrderController::class, 'karigarsSearch'])
            ->middleware('throttle:120,1')
            ->name('search');
        Route::post('/store', [OrderController::class, 'karigarsStore'])
            ->middleware('throttle:30,1')
            ->name('store');
        Route::get('/samples', [OrderController::class, 'karigarsSamples'])
            ->middleware('throttle:120,1')
            ->name('samples');
        Route::post('/issue', [OrderController::class, 'karigarsIssue'])
            ->middleware('throttle:30,1')
            ->name('issue');
        Route::get('/udhar/{karigar}', [OrderController::class, 'karigarUdhar'])
            ->whereNumber('karigar')
            ->middleware('throttle:120,1')
            ->name('udhar');
    });
});

// Shared vendor / master endpoints referenced by order views
Route::get('/vendors/rates/current', [OrderController::class, 'currentRates'])
    ->middleware('throttle:120,1')
    ->name('vendor.rates.current');

Route::get('/get-districts', [OrderController::class, 'getDistricts'])
    ->middleware('throttle:120,1')
    ->name('districts.get');

Route::match(['get', 'post'], '/vendors/billing', $comingLaterJsonOrView)
    ->middleware('throttle:120,1')
    ->name('billing');
Route::get('/vendors/billing/metal-samples', $comingLaterJsonOrView)
    ->middleware('throttle:120,1')
    ->name('billing.metal.samples');
Route::get('/vendors/stock/item-name', $comingLaterJsonOrView)
    ->middleware('throttle:120,1')
    ->name('stock.new.itemname');
Route::get('/vendors/stock/item-group', $comingLaterJsonOrView)
    ->middleware('throttle:120,1')
    ->name('stock.new.itemgroup');

<?php

use App\Http\Controllers\Api\OrderApiController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'throttle:300,1'])->group(function () {
    Route::get('/orders', [OrderApiController::class, 'index'])->name('api.orders.index');
    Route::post('/orders', [OrderApiController::class, 'store'])->name('api.orders.store');
    Route::get('/orders/{resi}', [OrderApiController::class, 'show'])->name('api.orders.show');
});
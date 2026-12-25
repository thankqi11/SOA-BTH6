<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MedicineController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderItemController;
use App\Http\Controllers\ServiceController;
use Illuminate\Support\Facades\Route;

Route::post('login', [AuthController::class, 'store']);
Route::post('logout', [AuthController::class, 'destroy']);
Route::middleware('pims.auth')->group(function () {
    Route::get('session', [AuthController::class, 'session']);
    Route::get('catalog', [MedicineController::class, 'index']);
    Route::get('services', [ServiceController::class, 'index']);

    Route::get('orders', [OrderController::class, 'index']);
    Route::post('orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('orders/{id}', [OrderController::class, 'show'])->whereNumber('id');
    Route::put('orders/{id}', [OrderController::class, 'update'])->whereNumber('id');
    Route::delete('orders/{id}', [OrderController::class, 'destroy'])->whereNumber('id');

    Route::get('order_items', [OrderItemController::class, 'index']);
    Route::post('order_items', [OrderItemController::class, 'store']);
    Route::get('order_items/{id}', [OrderItemController::class, 'show'])->whereNumber('id');
    Route::put('order_items/{id}', [OrderItemController::class, 'update'])->whereNumber('id');
    Route::delete('order_items/{id}', [OrderItemController::class, 'destroy'])->whereNumber('id');
});

<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MedicineController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok']));
Route::get('/login', [AuthController::class, 'create'])->name('login');
Route::post('/login', [AuthController::class, 'store'])->name('login.store');

Route::middleware('pims.auth')->group(function () {
    Route::redirect('/', '/dashboard');
    Route::get('/dashboard', [OrderController::class, 'index'])->name('dashboard');
    Route::get('/don-hang', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/don-hang/tao', [OrderController::class, 'create'])->name('orders.create');
    Route::get('/don-hang/{id}', [OrderController::class, 'show'])->whereNumber('id')->name('orders.show');
    Route::get('/thuoc', [MedicineController::class, 'index'])->name('medicines.index');
    Route::get('/kien-truc-soa', [ServiceController::class, 'index'])->name('services.index');
    Route::get('/bao-cao', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/bao-cao/{type}/csv', [ReportController::class, 'export'])
        ->whereIn('type', ['orders', 'products'])->name('reports.export');
    Route::get('/bao-cao/{type}/{id}', [ReportController::class, 'show'])
        ->whereIn('type', ['orders', 'products'])->whereNumber('id')->name('reports.show');
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
});

// Các API của giao diện dùng cùng phiên Laravel với những trang Blade.
Route::prefix('api')->middleware('pims.json')->group(__DIR__.'/api.php');

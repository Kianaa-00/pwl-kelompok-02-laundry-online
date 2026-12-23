<?php

use App\Http\Controllers\Admin\AdminOrderController;
use App\Http\Controllers\Admin\CashierController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FinanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'index'])->name('dashboard');
Route::get('/layanan', [PageController::class, 'layanan'])->name('layanan');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.process');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.process');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth'])->group(function () {
    Route::get('/pesan', [OrderController::class, 'create'])->name('pesan');
    Route::post('/pesan', [OrderController::class, 'store'])->name('pesan.store');
    Route::get('/lacak', [OrderController::class, 'lacakIndex'])->name('lacak');
    Route::get('/lacak/{resi}', [OrderController::class, 'lacakDetail'])->name('lacak.detail');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboardadmn', [DashboardController::class, 'index'])->name('dashboardadmn');

    Route::get('/kasir', [CashierController::class, 'index'])->name('kasir');
    Route::post('/kasir/store', [CashierController::class, 'store'])->name('kasir.store');

    Route::get('/pesanan', [AdminOrderController::class, 'index'])->name('pesanan.index');
    Route::get('/datapesan', [AdminOrderController::class, 'index'])->name('datapesan');
    Route::patch('/pesanan/{id}/status', [AdminOrderController::class, 'updateStatus'])->name('pesanan.update');

    Route::get('/laporan', [FinanceController::class, 'index'])->name('laporan');
});
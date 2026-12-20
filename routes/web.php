<?php

use App\Http\Controllers\AdminSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\SaleCheckoutController;
use App\Http\Controllers\SaleHistoryController;
use App\Http\Controllers\SaleInventoryController;
use App\Http\Controllers\ShopGoldRateController;
use App\Http\Controllers\ShopReceiptProfileController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');
Route::get('/login', [AdminSessionController::class, 'show'])->middleware('guest')->name('login');
Route::post('/login', [AdminSessionController::class, 'store'])->middleware('guest');
Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'can:access-admin'])->name('dashboard');
Route::post('/dashboard/gold-rates/refresh', [DashboardController::class, 'refresh'])->middleware(['auth', 'can:access-admin'])->name('dashboard.gold-rates.refresh');
Route::middleware(['auth', 'can:access-admin'])->group(function (): void {
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::get('/inventory/register', [InventoryController::class, 'create'])->name('inventory.create');
    Route::post('/inventory', [InventoryController::class, 'store'])->name('inventory.store');
    Route::get('/inventory/{code}/edit', [InventoryController::class, 'edit'])->name('inventory.edit');
    Route::put('/inventory/{code}', [InventoryController::class, 'update'])->name('inventory.update');
    Route::patch('/inventory/{code}/availability', [InventoryController::class, 'availability'])->name('inventory.availability');
    Route::delete('/inventory/{code}', [InventoryController::class, 'destroy'])->name('inventory.destroy');
    Route::get('/inventory/{code}/photo/{photo}', [InventoryController::class, 'photo'])->whereUuid('photo')->name('inventory.photo');
    Route::get('/inventory/{code}/label', [InventoryController::class, 'label'])->name('inventory.label');
    Route::get('/inventory/{code}', [InventoryController::class, 'show'])->name('inventory.show');
    Route::get('/shop-settings', [ShopReceiptProfileController::class, 'show'])->name('shop-settings.show');
    Route::patch('/shop-settings', [ShopReceiptProfileController::class, 'update'])->name('shop-settings.update');
    Route::get('/shop-rates', [ShopGoldRateController::class, 'show'])->name('shop-rates.show');
    Route::patch('/shop-rates', [ShopGoldRateController::class, 'daily'])->name('shop-rates.daily');
    Route::patch('/shop-rates/local', [ShopGoldRateController::class, 'follow'])->name('shop-rates.local');
    Route::get('/shop-rates/purities', [ShopGoldRateController::class, 'purities'])->name('shop-rates.purities.show');
    Route::post('/shop-rates/purities', [ShopGoldRateController::class, 'createPurity'])->name('shop-rates.purities.create');
    Route::patch('/shop-rates/purities/{grade}', [ShopGoldRateController::class, 'purityStatus'])->whereNumber('grade')->name('shop-rates.purities.status');
    Route::post('/sales/rates', [ShopGoldRateController::class, 'forSale'])->name('sales.rates');
    Route::get('/sales/history', [SaleHistoryController::class, 'show'])->name('sales.history');
    Route::post('/sales/history/search', [SaleHistoryController::class, 'search'])->name('sales.history.search');
    Route::get('/sales/history/receipts/{code}', [SaleCheckoutController::class, 'historyReceipt'])->whereUlid('code')->name('sales.history.receipt');
    Route::post('/sales/checkout', [SaleCheckoutController::class, 'confirm'])->name('sales.checkout');
    Route::get('/sales/receipts/{code}', [SaleCheckoutController::class, 'receipt'])->whereUlid('code')->name('sales.receipt');
    Route::get('/sales/new', [SaleInventoryController::class, 'show'])->name('sales.new');
    Route::get('/sales/inventory', [SaleInventoryController::class, 'index'])->name('sales.inventory.index');
    Route::get('/sales/inventory/{code}', [SaleInventoryController::class, 'lookup'])
        ->where('code', 'JSS-[A-F0-9]{12}')->name('sales.inventory.lookup');
});
Route::post('/logout', [AdminSessionController::class, 'destroy'])->middleware('auth')->name('logout');

<?php

use App\Http\Controllers\AdminSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\SaleInventoryController;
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
    Route::get('/inventory/{code}/label', [InventoryController::class, 'label'])->name('inventory.label');
    Route::get('/inventory/{code}', [InventoryController::class, 'show'])->name('inventory.show');
    Route::get('/sales/new', [SaleInventoryController::class, 'show'])->name('sales.new');
    Route::get('/sales/inventory', [SaleInventoryController::class, 'index'])->name('sales.inventory.index');
    Route::get('/sales/inventory/{code}', [SaleInventoryController::class, 'lookup'])
        ->where('code', 'JSS-[A-F0-9]{12}')->name('sales.inventory.lookup');
});
Route::post('/logout', [AdminSessionController::class, 'destroy'])->middleware('auth')->name('logout');

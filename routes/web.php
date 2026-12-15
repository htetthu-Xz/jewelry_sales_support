<?php

use App\Http\Controllers\AdminSessionController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');
Route::get('/login', [AdminSessionController::class, 'show'])->middleware('guest')->name('login');
Route::post('/login', [AdminSessionController::class, 'store'])->middleware('guest');
Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'can:access-admin'])->name('dashboard');
Route::post('/logout', [AdminSessionController::class, 'destroy'])->middleware('auth')->name('logout');

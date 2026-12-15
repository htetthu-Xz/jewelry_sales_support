<?php

use App\Http\Controllers\AdminSessionController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');
Route::get('/login', [AdminSessionController::class, 'show'])->middleware('guest')->name('login');
Route::post('/login', [AdminSessionController::class, 'store'])->middleware('guest');
Route::get('/dashboard', [AdminSessionController::class, 'dashboard'])->middleware('auth')->name('dashboard');
Route::post('/logout', [AdminSessionController::class, 'destroy'])->middleware('auth')->name('logout');

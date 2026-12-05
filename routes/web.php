<?php

use App\Http\Controllers\ApexController as Apex;
use App\Http\Controllers\AuthFlowController;
use App\Http\Middleware\ActiveAccount;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::view('/login', 'login')->name('login');
    Route::post('/login', [Apex::class, 'login'])->middleware('throttle:8,1');
    Route::view('/register', 'register')->name('register');
    Route::post('/register', [AuthFlowController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
    Route::view('/forgot-password', 'forgot-password')->name('password.request');
    Route::post('/forgot-password', [AuthFlowController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', fn (\Illuminate\Http\Request $request) => view('reset-password', ['request' => $request]))->name('password.reset');
    Route::post('/reset-password', [AuthFlowController::class, 'resetPassword'])->middleware('throttle:5,1')->name('password.update');
});
Route::middleware('auth')->post('/logout', [Apex::class, 'logout']);
Route::middleware(['auth', ActiveAccount::class])->group(function () {
    Route::get('/', [Apex::class, 'dashboard']);
    Route::get('/orders', [Apex::class, 'orders']);
    Route::get('/orders/create', [Apex::class, 'orderForm']);
    Route::post('/orders', [Apex::class, 'saveOrder']);
    Route::get('/orders/{id}', [Apex::class, 'showOrder'])->whereNumber('id');
    Route::get('/orders/{id}/edit', [Apex::class, 'orderForm'])->whereNumber('id');
    Route::put('/orders/{id}', [Apex::class, 'saveOrder'])->whereNumber('id');
    Route::delete('/orders/{id}', [Apex::class, 'deleteOrder'])->whereNumber('id');
    Route::post('/orders/{id}/stage', [Apex::class, 'stage'])->whereNumber('id');
    Route::post('/orders/{id}/revisions', [Apex::class, 'revision'])->whereNumber('id');
    Route::get('/orders/{id}/specifications', [Apex::class, 'specifications'])->whereNumber('id');
    Route::get('/designs/{id}', [Apex::class, 'design'])->whereNumber('id');
    Route::get('/availability', [Apex::class, 'availability']);
    Route::get('/directory/{section}', [Apex::class, 'directory'])->whereIn('section', ['clients', 'employees', 'categories', 'materials']);
    Route::post('/directory/{section}/{id?}', [Apex::class, 'saveDirectory'])->whereIn('section', ['clients', 'employees', 'categories', 'materials'])->whereNumber('id');
    Route::get('/billing', [Apex::class, 'billing']);
    Route::post('/orders/{id}/invoice', [Apex::class, 'invoice'])->whereNumber('id');
    Route::post('/invoices/{id}/payments', [Apex::class, 'payment'])->whereNumber('id');
    Route::get('/billing/{type}/{id}', [Apex::class, 'document'])->whereIn('type', ['invoice', 'receipt'])->whereNumber('id');
    Route::get('/reports/{report?}/{format?}', [Apex::class, 'reports'])->whereIn('report', ['sales', 'pipeline', 'unpaid', 'revenue'])->whereIn('format', ['csv', 'xlsx', 'pdf']);
});

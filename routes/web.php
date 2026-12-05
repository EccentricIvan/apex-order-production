<?php

use App\Http\Controllers\AuthFlowController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DirectoryController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ReportController;
use App\Http\Middleware\ActiveAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::view('/login', 'login')->name('login');
    Route::post('/login', [AuthFlowController::class, 'login'])->middleware('throttle:8,1')->name('login.store');
    Route::view('/register', 'register')->name('register');
    Route::post('/register', [AuthFlowController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
    Route::view('/forgot-password', 'forgot-password')->name('password.request');
    Route::post('/forgot-password', [AuthFlowController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', fn (Request $request) => view('reset-password', ['request' => $request]))->name('password.reset');
    Route::post('/reset-password', [AuthFlowController::class, 'resetPassword'])->middleware('throttle:5,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthFlowController::class, 'logout'])->name('logout');
});

Route::middleware(['auth', ActiveAccount::class])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    // Orders: everyone can browse what their role is allowed to see.
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{id}', [OrderController::class, 'show'])->whereNumber('id')->name('orders.show');

    // Orders: only administrators and sales managers may change orders.
    Route::middleware('role:admin,sales')->group(function () {
        Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
        Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
        Route::get('/orders/{id}/edit', [OrderController::class, 'edit'])->whereNumber('id')->name('orders.edit');
        Route::put('/orders/{id}', [OrderController::class, 'update'])->whereNumber('id')->name('orders.update');
        Route::delete('/orders/{id}', [OrderController::class, 'destroy'])->whereNumber('id')->name('orders.destroy');
    });

    Route::middleware('role:admin,designer,craftsman')->group(function () {
        Route::post('/orders/{id}/stage', [OrderController::class, 'stage'])->whereNumber('id')->name('orders.stage');
    });
    Route::middleware('role:admin,designer')->group(function () {
        Route::post('/orders/{id}/revisions', [OrderController::class, 'storeRevision'])->whereNumber('id')->name('orders.revisions.store');
    });

    Route::get('/orders/{id}/specifications', [OrderController::class, 'specifications'])->whereNumber('id')->name('orders.specifications');
    Route::get('/designs/{id}', [OrderController::class, 'design'])->whereNumber('id')->name('designs.show');
    Route::get('/availability', AvailabilityController::class)->middleware('role:admin,sales')->name('availability');

    // Administration directory.
    Route::middleware('role:admin')->group(function () {
        Route::get('/directory/clients/{id}', [DirectoryController::class, 'client'])->whereNumber('id')->name('directory.client');
        Route::get('/directory/{section}', [DirectoryController::class, 'show'])->whereIn('section', ['clients', 'employees', 'categories', 'materials'])->name('directory.show');
        Route::post('/directory/{section}/{id?}', [DirectoryController::class, 'save'])->whereIn('section', ['clients', 'employees', 'categories', 'materials'])->whereNumber('id')->name('directory.save');
        Route::delete('/directory/{section}/{id}', [DirectoryController::class, 'destroy'])->whereIn('section', ['clients', 'employees', 'categories', 'materials'])->whereNumber('id')->name('directory.destroy');
    });

    // Billing and documents.
    Route::middleware('role:admin,accountant,client')->group(function () {
        Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
        Route::get('/billing/{type}/{id}', [BillingController::class, 'document'])->whereIn('type', ['invoice', 'receipt'])->whereNumber('id')->name('billing.document');
    });
    Route::middleware('role:accountant')->group(function () {
        Route::post('/orders/{id}/invoice', [BillingController::class, 'invoice'])->whereNumber('id')->name('orders.invoice');
        Route::post('/invoices/{id}/payments', [BillingController::class, 'payment'])->whereNumber('id')->name('invoices.payments.store');
    });

    // Reports.
    Route::get('/reports/{report?}/{format?}', [ReportController::class, 'index'])
        ->whereIn('report', ['sales', 'pipeline', 'unpaid', 'revenue'])->whereIn('format', ['csv', 'xlsx', 'pdf'])
        ->middleware('role:admin,accountant')->name('reports.index');
});

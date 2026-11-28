<?php

use App\Http\Controllers\Admin\ImportController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuotationController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])->name('password.email');
    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'store'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard'));
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');

    Route::resource('customers', CustomerController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('packages', PackageController::class)->only(['index', 'store', 'update', 'destroy']);

    foreach ([
        'invoices' => InvoiceController::class,
        'quotations' => QuotationController::class,
        'contracts' => ContractController::class,
    ] as $name => $controller) {
        Route::resource($name, $controller)->except(['edit'])->names([
            'index' => "$name.index", 'create' => "$name.create", 'store' => "$name.store",
            'show' => "$name.show", 'update' => "$name.update", 'destroy' => "$name.destroy",
        ]);
        Route::get("$name/{id}/edit", [$controller, 'edit'])->name("$name.edit");
        Route::patch("$name/{id}/status", [$controller, 'status'])->name("$name.status");
        Route::get("$name/{id}/pdf", [$controller, 'pdf'])->name("$name.pdf");
        Route::post("$name/{id}/email", [$controller, 'email'])->name("$name.email");
    }
    Route::get('contracts/{id}/file', [ContractController::class, 'file'])->name('contracts.file');

    Route::middleware('role:super_admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::post('users', [UserController::class, 'store'])->name('users.store');
        Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('users/{user}/invite', [UserController::class, 'invite'])->name('users.invite');
        Route::delete('users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        Route::get('import', [ImportController::class, 'index'])->name('import.index');
        Route::post('import/preview', [ImportController::class, 'preview'])->name('import.preview');
        Route::post('import/run', [ImportController::class, 'run'])->name('import.run');
    });
});

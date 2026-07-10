<?php

use App\Http\Controllers\Control\AdminController;
use App\Http\Controllers\Control\Auth\LoginController;
use App\Http\Controllers\Control\ManagementController;
use App\Http\Controllers\Control\SubscriptionManagementController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest:control')->group(function () {
    Route::get('/', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/', [LoginController::class, 'login'])->name('login.store');
    
    Route::get('/reset-password', [LoginController::class, 'reset'])->name('reset.password');
    Route::post('/reset-password', [LoginController::class, 'resetPassword'])->name('reset.password.store');
});

Route::middleware(['control', 'active'])->group(function () {
    Route::get('/dashboard', [AdminController::class, 'index'])->name('dashboard');

    Route::get('/users', [ManagementController::class, 'users'])->name('users');
    Route::get('/orders', [ManagementController::class, 'orders'])->name('orders');
    Route::get('/organizations', [ManagementController::class, 'organizations'])->name('organizations');
    Route::get('/permissions', [ManagementController::class, 'permissions'])->name('permissions');
    Route::get('/field-tasks', [ManagementController::class, 'fieldTasks'])->name('field-tasks');
    Route::get('/messages', [ManagementController::class, 'messages'])->name('messages');
    Route::get('/messages/{message}', [ManagementController::class, 'message'])->name('messages.show');
    Route::get('/invoices', [ManagementController::class, 'invoices'])->name('invoices');
    Route::get('/invoices/{invoice}', [ManagementController::class, 'invoice'])->name('invoices.show');

    // Subscription & Plan Management
    Route::prefix('/subscriptions')->name('subscriptions.')->group(function () {
        Route::get('/', [SubscriptionManagementController::class, 'index'])->name('index');
        Route::get('/plans', [SubscriptionManagementController::class, 'plans'])->name('plans');
        Route::get('/user/{user}', [SubscriptionManagementController::class, 'userSubscriptions'])->name('user');
        Route::get('/assign/{user}', [SubscriptionManagementController::class, 'assignForm'])->name('assign');
        Route::post('/assign/{user}', [SubscriptionManagementController::class, 'assignPlan'])->name('assign.store');
        Route::post('/{subscription}/cancel', [SubscriptionManagementController::class, 'cancel'])->name('cancel');
        Route::post('/{subscription}/reactivate', [SubscriptionManagementController::class, 'reactivate'])->name('reactivate');
        Route::post('/{subscription}/extend', [SubscriptionManagementController::class, 'extend'])->name('extend');
    });

    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/logout', [LoginController::class, 'logout'])->name('logout.get');
});

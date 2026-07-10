<?php

use Illuminate\Support\Facades\Route;

Route::middleware('guest:user')->prefix('nx/auth')->controller('Auth\LoginController')->group(function () {
    Route::get('/login', 'showLoginForm')->name('login');
    Route::post('/login', 'login')->name('login.store');
});

Route::middleware('guest:user')->controller('Auth\RegisterController')->prefix('nx/auth/register')->group(function () {
    Route::get('/', 'showRegistrationForm')->name('register');
    Route::post('/', 'register')->name('register.store');
});

Route::middleware('guest:user')->controller('Auth\SocialAuthController')->prefix('auth')->name('social.')->group(function () {
    Route::get('/{provider}/redirect', 'redirect')->name('redirect');
    Route::get('/{provider}/callback', 'callback')->name('callback');
});

// Password Reset Routes (OTP-based)
Route::middleware('guest:user')->controller('Auth\ForgotPasswordController')->prefix('password')->name('password.')->group(function () {
    Route::get('/reset', 'showLinkRequestForm')->name('request');
    Route::post('/email', 'sendResetLinkEmail')->name('email');
    Route::post('/verify-code', 'verifyResetCode')->name('verify-code');
    Route::post('/reset', 'resetPassword')->name('update');
});

Route::middleware('guard:user')->controller('Auth\LoginController')->group(function () {
    Route::any('/auth/logout', 'logout')->name('logout');
});

// Email Verification Routes (OTP-based)
Route::middleware('guard:user')->controller('Auth\EmailVerificationController')->prefix('email')->name('verification.')->group(function () {
    Route::get('/verify', 'notice')->name('notice');
    Route::post('/verify', 'verify')->name('verify');
    Route::post('/verification-notification', 'resend')->name('resend');
});

// Two-Factor Authentication Routes
Route::middleware(['guest:user', 'throttle:10,1'])->controller('Auth\TwoFactorChallengeController')->prefix('two-factor')->name('2fa.')->group(function () {
    Route::get('/challenge', 'create')->name('challenge');
    Route::post('/challenge', 'store')->name('challenge.verify');
});



Route::middleware(['guard:user', 'check.email', 'single.session:user', 'check.kyc'])->prefix('project/{uuid?}')->group(function () {
    Route::controller('MainController')->group(function () {
        Route::get('/dashboard', 'dashboard')->name('dashboard');
        Route::get('/services', 'services')->name('services');
        Route::get('/packages', 'packages')->name('packages');
    });

    Route::controller('ProfileController')->prefix('profile')->name('profile')->group(function () {
        Route::get('/', 'index')->name('');
        Route::post('/', 'update')->name('.update');
        Route::post('/change-password', 'changePassword')->name('.change-password');
    });

    // KYC Management - Available even without KYC
    Route::controller('KycController')->prefix('kyc')->name('kyc')->group(function () {
        Route::get('/', 'index')->name('');
        Route::get('/create', 'create')->name('.create');
        Route::post('/', 'store')->name('.store')->middleware('throttle:5,1');
        Route::get('/{kyc}/edit', 'edit')->name('.edit');
        Route::put('/{kyc}', 'update')->name('.update')->middleware('throttle:5,1');
    });

    Route::controller('SubscriptionController')->prefix('subscriptions')->name('subscriptions')->group(function () {
        Route::get('/', 'index')->name('');
        Route::get('/pricing', 'pricing')->name('.pricing');
        Route::post('/checkout', 'checkout')->name('.checkout');
        Route::get('/success', 'success')->name('.success');
        Route::get('/cancelled', 'checkoutCancelled')->name('.checkout-cancelled');
        Route::post('/{subscription}/cancel', 'cancel')->name('.cancel');
    });

    Route::controller('VerificationOrderController')->prefix('orders')->name('orders')->group(function () {
        Route::get('/', 'index')->name('');
        Route::get('/create', 'create')->name('.create');
        Route::post('/create', 'store')->name('.store');
        Route::get('/payment-success', 'paymentSuccess')->name('.payment-success');
        Route::get('/{order}', 'show')->name('.show');
    });

    Route::controller('MainController')->prefix('reports')->name('reports')->group(function () {
        Route::get('/', 'reports')->name('');
        Route::get('/{report}', 'show')->name('.show');
    });

    Route::middleware('check.plan:site-visits')->controller('SiteVisitsController')->prefix('site-visits')->name('site-visits')->group(function () {
        Route::get('/', 'index')->name('');
        Route::get('/{visit}', 'show')->name('.show');
    });

    Route::middleware('check.plan:bridge-ai')->controller('BrideAIController')->prefix('bridge-ai')->name('bridge-ai')->group(function () {
        Route::get('/', 'index')->name('');
        Route::get('/insights', 'insights')->name('.insights');
        Route::get('/{visit}/report', 'visitReport')->name('.visit-report');
        Route::post('collate-report', 'collateReport')->name('.collate-report');
    });

    // Analytics — requires monitoring tier or above
    Route::middleware('check.plan:analytics')->get('/analytics', 'MainController@analytics')->name('analytics');

    // Live Oversight — requires monitoring tier or above
    Route::middleware('check.plan:oversight')->get('/oversight', 'SiteVisitsController@overview')->name('oversight');

});

// Project Management - Available even without KYC
Route::middleware(['guard:user', 'check.email', 'single.session:user'])->controller('ProjectController')->prefix('projects')->name('projects')->group(function () {
    Route::get('/', 'index')->name('');
    Route::get('/create', 'create')->name('.create');
    Route::post('/create', 'store')->name('.store')->middleware('throttle:10,1');
    Route::get('/{project}/edit', 'edit')->name('.edit');
    Route::put('/{project}', 'update')->name('.update')->middleware('throttle:10,1');
});

// Account Management - Profile, Billing, Settings (not project-specific)
Route::middleware(['guard:user', 'check.email', 'single.session:user'])->group(function () {
    Route::controller('ProfileController')->prefix('account/profile')->name('profile')->group(function () {
        Route::get('/', 'index')->name('');
        Route::post('/', 'update')->name('.update')->middleware('throttle:10,1');
        Route::post('/change-password', 'changePassword')->name('.change-password')->middleware('throttle:5,1');
    });

    Route::controller('ProfileController')->prefix('account/billing')->name('billing')->group(function () {
        Route::get('/', 'billing')->name('');
    });

    Route::controller('ProfileController')->prefix('account/settings')->name('settings')->group(function () {
        Route::get('/', 'settings')->name('');
        Route::post('/', 'saveSettings')->name('.save')->middleware('throttle:10,1');
    });

    Route::controller('InvoiceController')->prefix('account/invoices')->name('invoices')->group(function () {
        Route::get('/', 'index')->name('');
    });

    Route::controller('MessageController')->prefix('account/messages')->name('messages')->group(function () {
        Route::get('/', 'index')->name('');
        Route::get('/create', 'create')->name('.create');
        Route::post('/', 'store')->name('.store');
        Route::get('/{message}', 'show')->name('.show');
    });

    Route::controller('OrganizationController')->prefix('account/organizations')->name('organizations')->group(function () {
        Route::get('/', 'index')->name('');
    });

    Route::controller('FieldTaskController')->prefix('account/tasks')->name('tasks')->group(function () {
        Route::get('/', 'index')->name('');
    });
});
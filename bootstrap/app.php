<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

/**
 * Application bootstrap — the single wiring point for:
 *  - Multi-guard route group registration (user / staff / control / api / ipn)
 *  - Middleware alias definitions
 *  - CSRF exclusions for webhook endpoints
 *
 * Laravel 11 ships without Http/Kernel.php — all of this lives here.
 */
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        using: function () {
            Route::namespace('App\Http\Controllers')->group(function () {

                // Web portal groups — each guard gets its own prefix and named-route prefix
                Route::middleware(['web'])->group(function () {

                    Route::namespace('Control')
                        ->name('control.')
                        ->prefix('control')
                        ->group(base_path('routes/control.php'));

                    Route::namespace('User')
                        ->name('user.')
                        ->prefix('user')
                        ->group(base_path('routes/user.php'));

                    Route::namespace('Staff')
                        ->name('staff.')
                        ->prefix('staff')
                        ->group(base_path('routes/staff.php'));
                });

                // JSON API (token-guarded)
                Route::namespace('Api')
                    ->middleware(['api'])
                    ->name('api.')
                    ->prefix('api')
                    ->group(base_path('routes/api.php'));

                // Stripe webhook — VerifyStripeWebhook middleware applied via 'Ipn' group alias
                Route::namespace('Ipn')
                    ->middleware(['Ipn'])
                    ->name('ipn')
                    ->prefix('ipn')
                    ->group(base_path('routes/ipn.php'));

                // Public-facing web routes
                Route::middleware(['web'])->group(base_path('routes/web.php'));
            });
        }
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(\App\Http\Middleware\ForceSSL::class);

        // Stripe webhooks cannot provide a CSRF token — exclude the IPN prefix
        $middleware->validateCsrfTokens(except: ['ipn/*']);

        $middleware->alias([
            // Core auth guards
            'guard'                => \App\Http\Middleware\Guard::class,
            'guest'                => \App\Http\Middleware\Guest::class,

            // Portal-specific checks (user guard)
            'check.email'          => \App\Http\Middleware\CheckEmailVerification::class,
            'check.kyc'            => \App\Http\Middleware\CheckKYC::class,
            'check.plan'           => \App\Http\Middleware\CheckPlanPermission::class,
            'check.password.expiry'=> \App\Http\Middleware\CheckPasswordExpiry::class,
            'single.session'       => \App\Http\Middleware\SingleSession::class,
            'require.2fa'          => \App\Http\Middleware\RequireTwoFactor::class,
            'check.registration'   => \App\Http\Middleware\CheckRegistration::class,

            // Staff & control portal guards
            'staff'                => \App\Http\Middleware\EnsureStaffGuard::class,
            'control'              => \App\Http\Middleware\EnsureControlGuard::class,
            'active'               => \App\Http\Middleware\EnsureActiveAccount::class,

            // Infrastructure
            'role'                 => \App\Http\Middleware\CheckUserRole::class,
            'maintenance'          => \App\Http\Middleware\MaintenanceMode::class,
            'force.ssl'            => \App\Http\Middleware\ForceSSL::class,

            // Resolves the 'Ipn' middleware group — applies Stripe signature verification
            'Ipn'                  => \App\Http\Middleware\VerifyStripeWebhook::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();

<?php

use App\Http\Controllers\AffiliateAccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommissionRuleController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RevenueController;
use App\Http\Controllers\TrackingCodeController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — Affiliate Revenue Tracking & Attribution
|--------------------------------------------------------------------------
| Base URL: /api/v1
| Auth:     Laravel Sanctum (Bearer token)
| Roles:    admin, manager, referrer, affiliate  (enforced by RequireRole)
|
| Public postback endpoint is in routes/web.php (no Sanctum, no CSRF)
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // ── Public ──────────────────────────────────────────────────────────────
    Route::post('auth/login', [AuthController::class, 'login']);

    // ── Authenticated ────────────────────────────────────────────────────────
    Route::middleware('auth:sanctum')->group(function () {

        Route::post('auth/logout', [AuthController::class, 'logout']);

        // ── Admin only ───────────────────────────────────────────────────────
        Route::middleware('role:admin')->group(function () {
            // Users
            Route::get('users',         [UserController::class, 'index']);
            Route::get('users/{id}',    [UserController::class, 'show']);
            Route::post('users',        [UserController::class, 'store']);
            Route::put('users/{id}',    [UserController::class, 'update']);
            Route::delete('users/{id}', [UserController::class, 'destroy']);

            // Commission Rules
            Route::get('commission-rules',         [CommissionRuleController::class, 'index']);
            Route::post('commission-rules',        [CommissionRuleController::class, 'store']);
            Route::put('commission-rules/{id}',    [CommissionRuleController::class, 'update']);
            Route::delete('commission-rules/{id}', [CommissionRuleController::class, 'destroy']);

            // Revenue — admin-only views
            Route::get('revenue/profit', [RevenueController::class, 'profit']);

            // Weekly Reports
            Route::get('reports/weekly',                   [ReportController::class, 'index']);
            Route::get('reports/weekly/{id}/download',     [ReportController::class, 'download']);
            Route::post('reports/generate',                [ReportController::class, 'generate']);
        });

        // ── Admin + Manager — READ ONLY ────────────────────────────────────────
        Route::middleware('role:admin,manager')->group(function () {
            Route::get('affiliate-accounts',         [AffiliateAccountController::class, 'index']);
            Route::get('affiliate-accounts/{id}',    [AffiliateAccountController::class, 'show']);

            Route::get('tracking-codes',             [TrackingCodeController::class, 'index']);
            Route::get('tracking-codes/{id}',        [TrackingCodeController::class, 'show']);
        });

        // ── Admin only — WRITE (Accounts & Tracking Codes) ────────────────────
        Route::middleware('role:admin')->group(function () {
            Route::post('affiliate-accounts',                        [AffiliateAccountController::class, 'store']);
            Route::put('affiliate-accounts/{id}',                    [AffiliateAccountController::class, 'update']);
            Route::delete('affiliate-accounts/{id}',                 [AffiliateAccountController::class, 'destroy']);
            Route::post('affiliate-accounts/{id}/members',           [AffiliateAccountController::class, 'addMember']);
            Route::delete('affiliate-accounts/{id}/members/{userId}',[AffiliateAccountController::class, 'removeMember']);

            Route::post('tracking-codes',           [TrackingCodeController::class, 'store']);
            Route::put('tracking-codes/{id}',       [TrackingCodeController::class, 'update']);
            Route::delete('tracking-codes/{id}',    [TrackingCodeController::class, 'destroy']);
        });

        // ── All authenticated roles (data filtered by service layer) ─────────
        Route::get('revenue/summary',       [RevenueController::class, 'summary']);
        Route::get('revenue/distributions', [RevenueController::class, 'distributions']);

        // ── Admin only ─────────────────────────────────────────────────────────
        Route::middleware('role:admin')->group(function () {
            Route::get('revenue/profit',           [RevenueController::class, 'profit']);
            Route::get('revenue/recent-activity',  [RevenueController::class, 'recentActivity']);
        });
    });
});

<?php

use App\Http\Controllers\Api\V1\AccountApiController;
use App\Http\Controllers\Api\V1\AuthApiController;
use App\Http\Controllers\Api\V1\CategoryApiController;
use App\Http\Controllers\Api\V1\DashboardApiController;
use App\Http\Controllers\Api\V1\NotificationApiController;
use App\Http\Controllers\Api\V1\ProfileApiController;
use App\Http\Controllers\Api\V1\RecurringApiController;
use App\Http\Controllers\Api\V1\TransactionApiController;
use App\Http\Controllers\Api\V1\WorkspaceApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public Mobile Auth Endpoints
    Route::post('/auth/login', [AuthApiController::class, 'login'])->middleware('throttle:12,1');
    Route::post('/auth/register', [AuthApiController::class, 'register'])->middleware('throttle:6,1');

    // Authenticated Sanctum Mobile API Endpoints
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthApiController::class, 'me']);
        Route::post('/auth/logout', [AuthApiController::class, 'logout']);

        // Dashboard
        Route::get('/dashboard', [DashboardApiController::class, 'index']);

        // Transactions
        Route::get('/transactions', [TransactionApiController::class, 'index']);
        Route::post('/transactions', [TransactionApiController::class, 'store']);
        Route::put('/transactions/{transaction}', [TransactionApiController::class, 'update']);
        Route::patch('/transactions/{transaction}/status', [TransactionApiController::class, 'updateStatus']);
        Route::delete('/transactions/{transaction}', [TransactionApiController::class, 'destroy']);

        // Recurring Transactions
        Route::get('/recurring', [RecurringApiController::class, 'index']);
        Route::post('/recurring', [RecurringApiController::class, 'store']);
        Route::put('/recurring/{recurringTransaction}', [RecurringApiController::class, 'update']);
        Route::patch('/recurring/{recurringTransaction}/toggle', [RecurringApiController::class, 'toggle']);
        Route::delete('/recurring/{recurringTransaction}', [RecurringApiController::class, 'destroy']);

        // Accounts
        Route::get('/accounts', [AccountApiController::class, 'index']);
        Route::post('/accounts', [AccountApiController::class, 'store']);
        Route::put('/accounts/{account}', [AccountApiController::class, 'update']);
        Route::delete('/accounts/{account}', [AccountApiController::class, 'destroy']);

        // Categories
        Route::get('/categories', [CategoryApiController::class, 'index']);
        Route::post('/categories', [CategoryApiController::class, 'store']);
        Route::put('/categories/{category}', [CategoryApiController::class, 'update']);
        Route::delete('/categories/{category}', [CategoryApiController::class, 'destroy']);

        // Workspace & Mode (Solo / Couple)
        Route::get('/workspace', [WorkspaceApiController::class, 'show']);
        Route::put('/workspace', [WorkspaceApiController::class, 'update']);
        Route::post('/workspace/join', [WorkspaceApiController::class, 'join']);
        Route::post('/workspace/regenerate-code', [WorkspaceApiController::class, 'regenerateCode']);
        Route::post('/workspace/{workspace}/switch', [WorkspaceApiController::class, 'switch']);

        // Profile & Avatar
        Route::post('/profile', [ProfileApiController::class, 'update']);
        Route::put('/profile/password', [ProfileApiController::class, 'updatePassword']);

        // Notifications & Native Expo Push Tokens
        Route::get('/notifications', [NotificationApiController::class, 'index']);
        Route::post('/notifications/read-all', [NotificationApiController::class, 'markAllAsRead']);
        Route::post('/notifications/{notification}/read', [NotificationApiController::class, 'markAsRead']);
        Route::post('/notifications/test', [NotificationApiController::class, 'sendTest']);
        Route::post('/device-tokens', [NotificationApiController::class, 'registerDeviceToken']);
        Route::delete('/device-tokens', [NotificationApiController::class, 'removeDeviceToken']);
    });
});

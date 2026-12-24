<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasskeyController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecurringTransactionController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\TransactionImportController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return view('welcome');
});

Route::view('/privacy', 'privacy')->name('privacy');
Route::view('/politica-de-privacidade', 'privacy');
Route::view('/delete-account', 'delete-account')->name('delete-account');
Route::view('/exclusao-de-conta', 'delete-account');

// Biometric Passkey Sign-In (Guest WebAuthn)
Route::middleware('guest')->group(function () {
    Route::post('/auth/passkey/options', [PasskeyController::class, 'authenticationOptions'])->name('passkeys.auth.options');
    Route::post('/auth/passkey/verify', [PasskeyController::class, 'verify'])->name('passkeys.auth.verify');
});

Route::middleware(['auth', 'verified'])->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Transactions & Statement Import (OFX / CSV)
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/import', [TransactionImportController::class, 'create'])->name('transactions.import.create');
    Route::post('/transactions/import/preview', [TransactionImportController::class, 'preview'])->name('transactions.import.preview');
    Route::post('/transactions/import/confirm', [TransactionImportController::class, 'store'])->name('transactions.import.store');
    Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
    Route::put('/transactions/{transaction}', [TransactionController::class, 'update'])->name('transactions.update');
    Route::patch('/transactions/{transaction}/status', [TransactionController::class, 'updateStatus'])->name('transactions.update-status');
    Route::delete('/transactions/{transaction}', [TransactionController::class, 'destroy'])->name('transactions.destroy');

    // Recurring Transactions (Fixed Bills & Subscriptions)
    Route::get('/recurring', [RecurringTransactionController::class, 'index'])->name('recurring.index');
    Route::post('/recurring', [RecurringTransactionController::class, 'store'])->name('recurring.store');
    Route::put('/recurring/{recurringTransaction}', [RecurringTransactionController::class, 'update'])->name('recurring.update');
    Route::patch('/recurring/{recurringTransaction}/toggle', [RecurringTransactionController::class, 'toggle'])->name('recurring.toggle');
    Route::delete('/recurring/{recurringTransaction}', [RecurringTransactionController::class, 'destroy'])->name('recurring.destroy');

    // Categories
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

    // Accounts
    Route::get('/accounts', [AccountController::class, 'index'])->name('accounts.index');
    Route::post('/accounts', [AccountController::class, 'store'])->name('accounts.store');
    Route::put('/accounts/{account}', [AccountController::class, 'update'])->name('accounts.update');
    Route::delete('/accounts/{account}', [AccountController::class, 'destroy'])->name('accounts.destroy');

    // Workspaces
    Route::post('/workspaces/join', [WorkspaceController::class, 'join'])->name('workspaces.join');
    Route::post('/workspaces/{workspace}/switch', [WorkspaceController::class, 'switch'])->name('workspaces.switch');
    Route::post('/workspaces/regenerate-code', [WorkspaceController::class, 'regenerateInviteCode'])->name('workspaces.regenerate-code');
    Route::get('/workspaces/settings', [WorkspaceController::class, 'settings'])->name('workspaces.settings');
    Route::put('/workspaces/settings', [WorkspaceController::class, 'update'])->name('workspaces.update');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Biometric Passkeys Management
    Route::post('/profile/passkeys/options', [PasskeyController::class, 'registrationOptions'])->name('passkeys.register.options');
    Route::post('/profile/passkeys', [PasskeyController::class, 'store'])->name('passkeys.store');
    Route::delete('/profile/passkeys/{passkey}', [PasskeyController::class, 'destroy'])->name('passkeys.destroy');

    // Notifications & Web Push Subscriptions
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/push/subscribe', [NotificationController::class, 'subscribe'])->name('push.subscribe');
    Route::post('/push/unsubscribe', [NotificationController::class, 'unsubscribe'])->name('push.unsubscribe');
    Route::post('/push/test', [NotificationController::class, 'sendTest'])->name('push.test');
});

require __DIR__.'/auth.php';

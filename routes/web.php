<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\FinanceReportController;
use App\Http\Controllers\HabitController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TodoController;
use App\Http\Controllers\WalletController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Todos
    Route::get('/todos', [TodoController::class, 'index'])->name('todos.index');
    Route::get('/todos/create', [TodoController::class, 'create'])->name('todos.create');
    Route::post('/todos', [TodoController::class, 'store'])->name('todos.store');
    Route::get('/todos/{todo}/edit', [TodoController::class, 'edit'])->name('todos.edit');
    Route::put('/todos/{todo}', [TodoController::class, 'update'])->name('todos.update');
    Route::patch('/todos/{todo}/toggle', [TodoController::class, 'toggle'])->name('todos.toggle');
    Route::post('/todos/{todo}/sync', [TodoController::class, 'sync'])->name('todos.sync');
    Route::post('/todos/sync-all', [TodoController::class, 'syncAll'])->name('todos.sync-all');
    Route::delete('/todos/{todo}', [TodoController::class, 'destroy'])->name('todos.destroy');

    // Habits
    Route::get('/habits', [HabitController::class, 'index'])->name('habits.index');
    Route::post('/habits', [HabitController::class, 'store'])->name('habits.store');
    Route::get('/habits/{habit}/edit', [HabitController::class, 'edit'])->name('habits.edit');
    Route::put('/habits/{habit}', [HabitController::class, 'update'])->name('habits.update');
    Route::post('/habits/{habit}/toggle', [HabitController::class, 'toggle'])->name('habits.toggle');
    Route::delete('/habits/{habit}', [HabitController::class, 'destroy'])->name('habits.destroy');

    // Finance & Receipts
    Route::get('/finance', [FinanceController::class, 'index'])->name('finance.index');
    Route::get('/finance/scan', [FinanceController::class, 'scanForm'])->name('finance.scan');
    Route::post('/finance/scan', [FinanceController::class, 'scanProcess'])->name('finance.scan.process');
    Route::post('/finance/scan/retry', [FinanceController::class, 'retryScan'])->name('finance.scan.retry');
    Route::get('/finance/create', [FinanceController::class, 'create'])->name('finance.create');
    Route::post('/finance', [FinanceController::class, 'store'])->name('finance.store');
    Route::get('/finance/report/pdf', [FinanceReportController::class, 'pdf'])->name('finance.report.pdf');
    Route::get('/finance/{transaction}', [FinanceController::class, 'show'])->name('finance.show');
    Route::get('/finance/{transaction}/edit', [FinanceController::class, 'edit'])->name('finance.edit');
    Route::put('/finance/{transaction}', [FinanceController::class, 'update'])->name('finance.update');
    Route::delete('/finance/{transaction}', [FinanceController::class, 'destroy'])->name('finance.destroy');

    // Wallets
    Route::get('/wallets', [WalletController::class, 'index'])->name('wallets.index');
    Route::post('/wallets', [WalletController::class, 'store'])->name('wallets.store');
    Route::put('/wallets/{wallet}', [WalletController::class, 'update'])->name('wallets.update');
    Route::delete('/wallets/{wallet}', [WalletController::class, 'destroy'])->name('wallets.destroy');

    // Categories (Todo, Habit, Finance)
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('/habit-categories', [CategoryController::class, 'habitIndex'])->name('habit-categories.index');
    Route::get('/finance-categories', [CategoryController::class, 'financeIndex'])->name('finance-categories.index');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

    // Settings & Integrations
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings/whatsapp', [SettingsController::class, 'updateWhatsApp'])->name('settings.whatsapp');
    Route::post('/settings/whatsapp/test', [SettingsController::class, 'testWhatsApp'])->name('settings.whatsapp.test');
    Route::post('/settings/whatsapp/morning-now', [SettingsController::class, 'sendMorningSummaryNow'])->name('settings.whatsapp.morning-now');
    Route::post('/settings/whatsapp/run-now', [SettingsController::class, 'runNotificationsNow'])->name('settings.whatsapp.run-now');
    Route::post('/settings/whatsapp/finance-now', [SettingsController::class, 'sendFinanceRecapNow'])->name('settings.whatsapp.finance-now');
    Route::post('/settings/finance', [SettingsController::class, 'updateFinance'])->name('settings.finance');
    Route::post('/settings/google', [SettingsController::class, 'updateGoogle'])->name('settings.google');
    Route::get('/google/connect', [SettingsController::class, 'redirectToGoogle'])->name('google.connect');
    Route::get('/google/callback', [SettingsController::class, 'handleGoogleCallback'])->name('google.callback');
    Route::post('/google/disconnect', [SettingsController::class, 'disconnectGoogle'])->name('google.disconnect');
    Route::post('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password');
    Route::post('/settings/theme', [SettingsController::class, 'updateTheme'])->name('settings.theme');
});

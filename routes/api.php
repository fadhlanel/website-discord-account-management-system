<?php

use App\Http\Controllers\BotApiController;
use Illuminate\Support\Facades\Route;

Route::middleware(['bot.auth', 'throttle:60,1'])->prefix('bot')->group(function (): void {
    Route::get('/status', [BotApiController::class, 'status'])->name('bot.status');
    Route::get('/accounts', [BotApiController::class, 'accounts'])->name('bot.accounts');
    Route::get('/accounts/{account:code}', [BotApiController::class, 'account'])->name('bot.accounts.show');
    Route::post('/customers', [BotApiController::class, 'customers'])->name('bot.customers.store');
    Route::post('/orders', [BotApiController::class, 'createOrder'])->name('bot.orders.store');
    Route::get('/orders/{order:order_number}', [BotApiController::class, 'order'])->name('bot.orders.show');
    Route::patch('/transactions/{transaction:reference}', [BotApiController::class, 'updateTransaction'])->name('bot.transactions.update');
});

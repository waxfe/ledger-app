<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\TransactionController;
use Illuminate\Support\Facades\Route;

Route::middleware(\App\Http\Middleware\BasicAuthMiddleware::class)->group(function () {
    Route::post('/transactions/create', [TransactionController::class, 'store']);
    Route::get('/accounts/{id}/balance', [AccountController::class, 'balance']);
});
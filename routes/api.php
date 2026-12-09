<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DuitkuWebhookController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\TelegramLookupController;
use Illuminate\Support\Facades\Route;

// ---- Pesanan (boleh tanpa login) ----
Route::post('/orders', [OrderController::class, 'store']);
Route::get('/orders/{invoice}', [OrderController::class, 'show']);
Route::post('/orders/{invoice}/cancel', [OrderController::class, 'cancel']);

// ---- Cek username Telegram penerima (dibatasi 30x per menit per IP) ----
Route::get('/telegram/lookup', TelegramLookupController::class)->middleware('throttle:30,1');

// ---- Callback payment gateway ----
Route::post('/webhook/duitku', DuitkuWebhookController::class);

// ---- Login Telegram (dibatasi 10x per menit per IP) ----
Route::post('/auth/telegram', [AuthController::class, 'telegram'])->middleware('throttle:10,1');

// ---- Wajib login (header Authorization: Bearer <token>) ----
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AccountController::class, 'me']);
    Route::patch('/me', [AccountController::class, 'update']);
    Route::get('/my/orders', [AccountController::class, 'orders']);
});
<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\OrderController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/orders', [OrderController::class, 'store']);
Route::get('/orders/{invoice}', [OrderController::class, 'show']);
Route::post('/orders/{invoice}/cancel', [OrderController::class, 'cancel']);
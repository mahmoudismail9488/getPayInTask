<?php

use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\HoldController;

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\OrderController;

// 1. View Product
Route::get('/products/{id}', [ProductController::class, 'show']);

// 2. Reserve Stock (Hold)
Route::post('/holds', [HoldController::class, 'store']);

// 3. Create Order (Confirm Hold)
Route::post('/orders', [OrderController::class, 'store']);

// 4. Payment Webhook
Route::post('/payments/webhook', [OrderController::class, 'webhook']);

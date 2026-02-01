<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected routes
Route::middleware('auth:api')->group(function () {
    // Authentication routes
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Order routes
    Route::apiResource('orders', OrderController::class);

    // Payment routes
    Route::post('/payments/process', [PaymentController::class, 'processPayment']);
    Route::get('/payments', [PaymentController::class, 'index']);
    Route::get('/payments/gateways', [PaymentController::class, 'getAvailableGateways']);
    Route::get('/orders/{orderId}/payments', [PaymentController::class, 'getOrderPayments']);
});

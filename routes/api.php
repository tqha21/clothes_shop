<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PaymentWebhookController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// SePay Webhook nhận biến động số dư tự động (VietQR Techcombank)
Route::post('/webhooks/sepay', [PaymentWebhookController::class, 'sepayWebhook'])->name('api.webhooks.sepay');

// VNPAY IPN URL (Server-to-server callback chuẩn VNPAY v2.1.0)
Route::match(['get', 'post'], '/vnpay-ipn', [\App\Http\Controllers\CheckoutController::class, 'vnpayIpn'])->name('api.vnpay.ipn');

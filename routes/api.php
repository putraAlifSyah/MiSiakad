<?php

use App\Http\Controllers\Api\PembayaranCallbackController;
use Illuminate\Support\Facades\Route;

// Callback payment gateway (Midtrans/Xendit). Stateless, tanpa CSRF.
Route::post('pembayaran/callback', [PembayaranCallbackController::class, 'handle'])
    ->name('api.pembayaran.callback');

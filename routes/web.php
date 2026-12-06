<?php

use App\Http\Controllers\SkrillPaymentController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SkrillPaymentController::class, 'index'])->name('skrill.index');
Route::post('/skrill/pay', [SkrillPaymentController::class, 'pay'])->name('skrill.pay');
Route::get('/skrill/completed', [SkrillPaymentController::class, 'completed'])->name('skrill.completed');
Route::get('/skrill/cancelled', [SkrillPaymentController::class, 'cancelled'])->name('skrill.cancelled');
Route::post('/skrill/ipn', [SkrillPaymentController::class, 'ipn'])->name('skrill.ipn');
// Demo only: protect this route (auth, admin role) in a real app
Route::post('/skrill/payments/{payment}/refund', [SkrillPaymentController::class, 'refund'])->name('skrill.refund');

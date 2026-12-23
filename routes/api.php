<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DepositController;
use App\Http\Controllers\Api\FulfillmentController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ProgramController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SavingController;
use App\Http\Controllers\Api\TermsController;
use App\Http\Controllers\Api\InitialDepositController;
use App\Http\Controllers\Api\RegistrationController;
use App\Http\Controllers\Api\PaymentSubmissionController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\UserDashboardController;
use Illuminate\Support\Facades\Route;

// Endpoint publik (limiter ada di AppServiceProvider)
Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:register');
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login');
Route::post('/auth/forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:forgot-password');
Route::post('/auth/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:forgot-password');

Route::get('/program', [ProgramController::class, 'show']);

// Endpoint yang membutuhkan login
Route::middleware('auth:sanctum')->group(function () {
    // Autentikasi
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // Syarat & ketentuan
    Route::get('/terms/status', [TermsController::class, 'status']);

    // Profil pengguna
    Route::put('/user/profile', [ProfileController::class, 'update']);
    Route::put('/user/password', [ProfileController::class, 'updatePassword']);

    // Tabungan
    Route::post('/savings', [SavingController::class, 'store']);
    Route::get('/savings/current', [SavingController::class, 'current']);
    Route::get('/savings/{id}/deposits', [DepositController::class, 'index'])->whereNumber('id');

    // Persiapan dan laporan qurban
    Route::get('/savings/{id}/fulfillment', [FulfillmentController::class, 'show'])->whereNumber('id');
    Route::get('/savings/{id}/report', [ReportController::class, 'show'])->whereNumber('id');

    // Transaksi
    Route::get('/transactions', [TransactionController::class, 'index']);

    // Dashboard pengguna
    Route::get('/user/dashboard', [UserDashboardController::class, 'index']);

    // Pendaftaran dan donasi awal
Route::get('/registration/status', [RegistrationController::class, 'status']);
Route::post('/registration/initial-deposit', [InitialDepositController::class, 'store'])
    ->middleware('throttle:payment-submission');

// Pengajuan pembayaran dan riwayat
Route::get('/savings/{id}/payment-submissions', [PaymentSubmissionController::class, 'index'])
    ->whereNumber('id');

Route::post('/savings/{id}/payment-submissions', [PaymentSubmissionController::class, 'store'])
    ->whereNumber('id')
    ->middleware('throttle:payment-submission');


});
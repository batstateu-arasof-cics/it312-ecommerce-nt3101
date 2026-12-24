
<?php

use App\Modules\Users\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;
use App\Modules\Users\Http\Controllers\ProfileController;
use App\Modules\Users\Http\Controllers\AddressController;

// Users team - Users & Auth

Route::middleware('guest')->group(function () {
    // Login
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    // Register
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    // Forgot Password
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])
        ->name('password.request');

    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])
        ->name('password.email');

    // Reset Password
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])
        ->name('password.reset');

    Route::post('/reset-password', [AuthController::class, 'resetPassword'])
        ->name('password.update');
});

// Logout
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Profile routes
Route::middleware('auth')->group(function () {
    Route::get('/account', [ProfileController::class, 'edit'])
        ->name('account.edit');

    Route::put('/account', [ProfileController::class, 'update'])
        ->name('account.update');

    // Address Book
    Route::get('/account/addresses', [AddressController::class, 'index'])
        ->name('account.addresses.index');

    Route::get('/account/addresses/create', [AddressController::class, 'create'])
        ->name('account.addresses.create');

    Route::post('/account/addresses', [AddressController::class, 'store'])
        ->name('account.addresses.store');

    Route::get('/account/addresses/{address}/edit', [AddressController::class, 'edit'])
        ->name('account.addresses.edit');

    Route::put('/account/addresses/{address}', [AddressController::class, 'update'])
        ->name('account.addresses.update');

    Route::delete('/account/addresses/{address}', [AddressController::class, 'destroy'])
        ->name('account.addresses.destroy');

    Route::patch('/account/addresses/{address}/default', [AddressController::class, 'setDefault'])
        ->name('account.addresses.default');
});

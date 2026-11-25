<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\MembershipController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Public booking (no account). Links use the secret token, never the id.
Route::post('/rezervo/seance', [BookingController::class, 'store'])->name('bookings.store');
Route::get('/rezervimi/{booking:token}', [BookingController::class, 'show'])->name('bookings.show');

Route::post('/rezervo/mujore', [MembershipController::class, 'store'])->name('memberships.store');
Route::get('/anetaresimi/{membership:token}', [MembershipController::class, 'show'])->name('memberships.show');

// Studio admin. Login only: accounts are created with `php artisan admin:create`.
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'create'])->name('login');
        Route::post('/login', [AuthController::class, 'store'])->name('login.store');
    });

    Route::middleware('auth')->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    });
});

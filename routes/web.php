<?php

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

<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MembershipController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// Public booking (no account). Links use the secret token, never the id.
// Forms are protected against bots and limited per IP address.
Route::middleware(['throttle:bookings', 'spam'])->group(function () {
    Route::post('/rezervo/seance', [BookingController::class, 'store'])->name('bookings.store');
    Route::post('/rezervo/mujore', [MembershipController::class, 'store'])->name('memberships.store');
});

Route::get('/rezervimi/{booking:token}', [BookingController::class, 'show'])->name('bookings.show');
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
        Route::get('/fjalekalimi', [Admin\PasswordController::class, 'edit'])->name('password.edit');
        Route::put('/fjalekalimi', [Admin\PasswordController::class, 'update'])->name('password.update');

        // Single sessions
        Route::post('/rezervime', [Admin\BookingController::class, 'store'])->name('bookings.store');
        Route::post('/rezervime/{booking}/anulo', [Admin\BookingController::class, 'cancel'])->name('bookings.cancel');
        Route::delete('/rezervime/{booking}', [Admin\BookingController::class, 'destroy'])->name('bookings.destroy');

        // Monthly packages
        Route::get('/pako-mujore', [Admin\MembershipController::class, 'index'])->name('memberships.index');
        Route::post('/pako-mujore', [Admin\MembershipController::class, 'store'])->name('memberships.store');
        Route::post('/pako-mujore/{membership}/paguar', [Admin\MembershipController::class, 'markPaid'])->name('memberships.paid');
        Route::post('/pako-mujore/{membership}/vazhdo', [Admin\MembershipController::class, 'renew'])->name('memberships.renew');
        Route::post('/pako-mujore/{membership}/anulo', [Admin\MembershipController::class, 'cancel'])->name('memberships.cancel');
        Route::delete('/pako-mujore/{membership}', [Admin\MembershipController::class, 'destroy'])->name('memberships.destroy');

        // Settings: schedule, instructors, prices
        Route::get('/cilesimet', [Admin\SettingsController::class, 'index'])->name('settings.index');
        Route::post('/cilesimet/orari', [Admin\SettingsController::class, 'storeSlot'])->name('settings.slots.store');
        Route::put('/cilesimet/orari/{timeSlot}', [Admin\SettingsController::class, 'updateSlot'])->name('settings.slots.update');
        Route::post('/cilesimet/orari/{timeSlot}/statusi', [Admin\SettingsController::class, 'toggleSlot'])->name('settings.slots.toggle');
        Route::post('/cilesimet/instruktoret', [Admin\SettingsController::class, 'storeInstructor'])->name('settings.instructors.store');
        Route::put('/cilesimet/instruktoret/{instructor}', [Admin\SettingsController::class, 'updateInstructor'])->name('settings.instructors.update');
        Route::post('/cilesimet/instruktoret/{instructor}/statusi', [Admin\SettingsController::class, 'toggleInstructor'])->name('settings.instructors.toggle');
        Route::put('/cilesimet/cmimet/{package}', [Admin\SettingsController::class, 'updatePrice'])->name('settings.prices.update');
    });
});

// Nightly backup download for GitHub Actions (secret token, see config/backup.php).
Route::get('/backup', BackupController::class)->middleware('throttle:10,1')->name('backup');

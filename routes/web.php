<?php

use App\Http\Controllers\Web\Auth\LoginController;
use App\Http\Controllers\Web\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('web.login');
});

// Guest-only routes (Login page)
Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'showLoginForm'])->name('web.login');
    Route::post('login', [LoginController::class, 'login'])->name('web.login.submit');
});

// Authenticated routes
Route::middleware(['auth'])->group(function () {

    Route::post('logout', [LoginController::class, 'logout'])->name('web.logout');

    // Admin-only Dashboard area
    Route::middleware('role:admin')->prefix('dashboard')->name('web.')->group(function () {

        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        // ملاحظة: باقي الصفحات (Categories, Events, Bookings, Reviews,
        // Notifications, Reports, Payments) هتتضاف هنا تباعًا في كل خطوة قادمة.
    });
});
<?php

use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Auth\EmailVerificationController;
use App\Http\Controllers\Api\Booking\BookingController;
use App\Http\Controllers\Api\Category\CategoryController;
use App\Http\Controllers\Api\Dashboard\DashboardController;
use App\Http\Controllers\Api\Event\EventController;
use App\Http\Controllers\Api\Notification\NotificationController;
use App\Http\Controllers\Api\Payment\PaymentController;
use App\Http\Controllers\Api\Report\ReportController;
use App\Http\Controllers\Api\Review\ReviewController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
//use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;




//Authentication Routes
//Route::post('/verify-otp', [EmailVerificationController::class, 'verifyEmail']);
Route::post('verifyEmail',  [EmailVerificationController::class, 'verifyEmail'])
    ->middleware('throttle:5,1');

Route::controller(AuthController::class)->group(function () {

    Route::post('register', 'register');
    Route::post('login', 'login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', 'logout');
    });
});



// Category Routes


// Public routes
Route::controller(CategoryController::class)->group(function () {

    Route::get('category.all', 'index')->name('category.all');
    Route::get('category.show/{id}', 'show')->name('category.show');
});


// Admin routes
Route::middleware(['auth:sanctum', 'role:admin'])->controller(CategoryController::class)->group(function () {

    Route::post('category.create', 'create');
    Route::delete('category.destroy/{id}', 'destroy');
    Route::put('category.update/{id}', 'update');

    Route::get('category.allevents', 'categoryAllEvents')->name('category.allevents');
    Route::get('category.show.w.events/{id}', 'showCategoryWithEvents')->name('category.show.w.events');
});



 //Event Routes


// Public routes
Route::controller(EventController::class)->group(function () {

    Route::get('event.all', 'index')->name('event.all');
    Route::get('event.show/{id}', 'show')->name('event.show');
    Route::get('event.search', 'search')->name('event.search');
});


// Admin only routes (management / reporting views)
Route::middleware(['auth:sanctum', 'role:admin'])->controller(EventController::class)->group(function () {

    Route::get('event.withcategories', 'eventAllCategories')->name('event.allcategories');
    Route::get('event.show.w.categories/{id}', 'eventWithCategories')->name('event.show.w.categories');
});


// Admin & Organizer routes (create / update / delete events)
Route::middleware(['auth:sanctum', 'role:admin,organizer'])->controller(EventController::class)->group(function () {

    Route::post('event.create', 'create');
    Route::delete('event.destroy/{id}', 'destroy');
    Route::put('event.update/{id}', 'update');

    Route::delete('event.delete/{id}', 'delete');
});




// Booking Routes


// Admin routes
Route::middleware(['auth:sanctum', 'role:admin'])->controller(BookingController::class)->group(function () {

    Route::get('booking.alldata', 'allWData');
    Route::get('booking.with.data.show/{id}', 'showWithData');
    Route::put('booking.update/{id}', 'update');

    Route::post('booking.verify/{qrCode}', 'verify');
});


// User routes
// User routes
Route::middleware(['auth:sanctum', 'role:user'])->controller(BookingController::class)->group(function () {

    Route::get('booking.all', 'index');
    Route::get('booking.show/{id}', 'show');

    Route::post('booking.create/{eventId}', 'create');

    Route::get('booking.qrcode/{id}', 'qrCode');

    // QR Image
    Route::get('booking.qr-image/{id}', 'qrImage');

    Route::delete('booking.delete/{id}', 'destroy');

});
    


    
// Dashboard Routes


// Admin routes
Route::middleware(['auth:sanctum', 'role:admin'])->controller(DashboardController::class)->group(function () {

    Route::get('dashboard.stats', 'stats')->name('dashboard.stats');
});


// Review Routes


// Public route
Route::controller(ReviewController::class)->group(function () {

    Route::get('event.reviews/{eventId}', 'index')->name('event.reviews');
});


// Authenticated routes (any logged in user who booked the event)
Route::middleware(['auth:sanctum'])->controller(ReviewController::class)->group(function () {

    Route::post('review.create/{eventId}', 'store');
    Route::put('review.update/{id}', 'update');
    Route::delete('review.delete/{id}', 'destroy');
});


// Notification Routes


// Authenticated routes (any logged in user)
Route::middleware(['auth:sanctum'])->controller(NotificationController::class)->group(function () {

    Route::get('notification.all', 'index');
    Route::get('notification.unread', 'unread');
    Route::put('notification.read/{id}', 'markAsRead');
    Route::put('notification.read.all', 'markAllAsRead');
    Route::delete('notification.delete/{id}', 'destroy');
});


// Payment Routes


// Authenticated routes (any logged in user)
Route::middleware(['auth:sanctum'])->controller(PaymentController::class)->group(function () {

    Route::post('payment.checkout/{bookingId}', 'checkout')->middleware('throttle:10,1');
    Route::get('payment.show/{bookingId}', 'show');
});

// Stripe Webhook (no auth - Stripe servers call this directly)
Route::post('payment.webhook', [PaymentController::class, 'webhook']);


// Report Routes


// Admin routes
Route::middleware(['auth:sanctum', 'role:admin'])->controller(ReportController::class)->group(function () {

    Route::get('report.events', 'events');
    Route::get('report.revenue', 'revenue');
    Route::get('report.bookings', 'bookings');

    Route::get('report.events.export.csv', 'exportEventsCsv');
    Route::get('report.revenue.export.pdf', 'exportRevenuePdf');
});

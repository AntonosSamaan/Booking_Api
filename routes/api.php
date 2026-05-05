<?php

use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Auth\EmailVerificationController;
use App\Http\Controllers\Api\Booking\BookingController;
use App\Http\Controllers\Api\Category\CategoryController;
use App\Http\Controllers\Api\Event\EventController;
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
});


// Admin routes
Route::middleware(['auth:sanctum', 'role:admin'])->controller(EventController::class)->group(function () {

    Route::post('event.create', 'create');
    Route::delete('event.destroy/{id}', 'destroy');
    Route::put('event.update/{id}', 'update');

    Route::get('event.withcategories', 'eventAllCategories')->name('event.allcategories');
    Route::get('event.show.w.categories/{id}', 'eventWithCategories')->name('event.show.w.categories');

    Route::delete('event.delete/{id}', 'delete');
});




// Booking Routes


// Admin routes
Route::middleware(['auth:sanctum', 'role:admin'])->controller(BookingController::class)->group(function () {

    Route::get('booking.alldata', 'allWData');
    Route::get('booking.with.data.show/{id}', 'showWithData');
    Route::put('booking.update/{id}', 'update');
});


// User routes
Route::middleware(['auth:sanctum', 'role:user'])->controller(BookingController::class)->group(function () {

    Route::get('booking.all', 'index');
    Route::get('booking.show/{id}', 'show');

    Route::post('booking.create/{eventId}', 'create');
//Route::get('booking.all/{eventId}', 'book');
    Route::delete('booking.delete/{id}', 'destroy');
  
});
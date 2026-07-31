<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'message' => 'Smart Barber Management System API',
        'status' => 'running',
    ]);
});
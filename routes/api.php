<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TourController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\HotelController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\UserHotelBookingController;

// --- ĐÃ SỬA LẠI ĐƯỜNG DẪN IMPORT (BỎ CHỮ API) ---
use App\Http\Controllers\HotelBookingController; 
use App\Http\Controllers\RoomController;
// ------------------------------------------------

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/
// Public routes
Route::prefix('v1')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/register', [AuthController::class, 'register']);
    
    Route::get('/user/{userId}/hotel-bookings', [UserHotelBookingController::class, 'myBookings']);
    Route::get('/hotel-bookings/{id}', [UserHotelBookingController::class, 'show']);

    Route::get('/tours', [TourController::class, 'index']);
    Route::get('/tours/featured', [TourController::class, 'featured']);
    Route::get('/tours/{id}', [TourController::class, 'show']);
    
    Route::get('/hotels', [HotelController::class, 'index']);
    Route::get('/hotels/{id}', [HotelController::class, 'show']);
    
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/{id}', [CategoryController::class, 'show']);
    
    Route::get('/vehicles', [VehicleController::class, 'index']);
    Route::get('/vehicles/{id}', [VehicleController::class, 'show']);
    
    Route::get('/reviews', [ReviewController::class, 'index']);
    Route::get('/tours/{tourId}/reviews', [ReviewController::class, 'tourReviews']);

    // Diagnostic endpoint to check app and DB status
    Route::get('/diagnostics', function () {
        try {
            \DB::connection()->getPdo();
            $dbStatus = 'connected';
        } catch (\Exception $e) {
            $dbStatus = 'error: ' . $e->getMessage();
        }

        return response()->json([
            'success' => true,
            'app_env' => env('APP_ENV'),
            'app_debug' => env('APP_DEBUG'),
            'php_version' => phpversion(),
            'laravel_version' => app()->version(),
            'db_status' => $dbStatus,
        ]);
    });
    
    Route::post('/contact', [ContactController::class, 'sendContact']);
});

// User routes
Route::prefix('v1')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::put('/auth/profile', [AuthController::class, 'updateProfile']);
    
    Route::get('/bookings/my', [BookingController::class, 'myBookings']);
    Route::post('/bookings', [BookingController::class, 'store']);
    Route::get('/bookings/{id}', [BookingController::class, 'show']);

    // --- ROUTE ĐẶT PHÒNG KHÁCH SẠN ---
    Route::post('/hotel-bookings', [HotelBookingController::class, 'store']);
    
    Route::post('/reviews', [ReviewController::class, 'store']);
    Route::put('/reviews/{id}', [ReviewController::class, 'update']);
    Route::delete('/reviews/{id}', [ReviewController::class, 'destroy']);
});

// Admin routes
Route::prefix('v1/admin')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/dashboard/statistics', [DashboardController::class, 'statistics']);
    
    Route::apiResource('tours', TourController::class);
    Route::apiResource('hotels', HotelController::class);
    Route::apiResource('categories', CategoryController::class);
    Route::apiResource('vehicles', VehicleController::class);
    
    Route::apiResource('bookings', BookingController::class);
    Route::get('/bookings/statistics', [BookingController::class, 'statistics']);

    // --- ROUTE ADMIN KHÁCH SẠN (MỚI) ---
    Route::get('/hotel-bookings', [HotelBookingController::class, 'index']);
    Route::put('/hotel-bookings/{id}', [HotelBookingController::class, 'update']);

    // --- ROUTE QUẢN LÝ PHÒNG (MỚI) ---
    Route::apiResource('rooms', RoomController::class);
    
    Route::apiResource('reviews', ReviewController::class);
});

Route::fallback(function () {
    return response()->json(['success' => false, 'message' => 'API endpoint not found'], 404);
});
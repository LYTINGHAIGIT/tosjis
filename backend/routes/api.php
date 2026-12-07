<?php

use App\Http\Controllers\Api\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Api\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Api\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Api\Admin\EmployeeController as AdminEmployeeController;
use App\Http\Controllers\Api\Admin\LocationController as AdminLocationController;
use App\Http\Controllers\Api\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Api\Admin\RentalController as AdminRentalController;
use App\Http\Controllers\Api\Admin\VehicleController as AdminVehicleController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\CatalogController;
use Illuminate\Support\Facades\Route;

// Public Auth Routes
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

// Public Storefront Catalog
Route::get('/locations', [CatalogController::class, 'locations']);
Route::get('/categories', [CatalogController::class, 'categories']);
Route::get('/vehicles', [CatalogController::class, 'vehicles']);
Route::get('/vehicles/{id}', [CatalogController::class, 'vehicleShow']);

// Authenticated User Routes
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/change-password', [AuthController::class, 'changePassword']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::get('/my-rentals', [BookingController::class, 'myRentals']);
    Route::post('/bookings', [BookingController::class, 'store'])->middleware('throttle:5,1');
    Route::post('/my-rentals/{id}/cancel', [BookingController::class, 'cancel']);
});

// Staff / Admin Dashboard Routes
Route::middleware(['auth:sanctum', 'staff'])->prefix('admin')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index']);

    Route::apiResource('vehicles', AdminVehicleController::class);
    Route::apiResource('categories', AdminCategoryController::class)->only(['index', 'show']);
    Route::apiResource('locations', AdminLocationController::class)->only(['index', 'show']);
    Route::apiResource('customers', AdminCustomerController::class);
    Route::post('/customers/{id}/unsuspend', [AdminCustomerController::class, 'unsuspend']);
    Route::post('/customers/{id}/unban', [AdminCustomerController::class, 'unban']);
    Route::apiResource('employees', AdminEmployeeController::class)->only(['index', 'show']);

    Route::middleware('admin')->group(function () {
        Route::apiResource('categories', AdminCategoryController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('locations', AdminLocationController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('employees', AdminEmployeeController::class)->only(['store', 'update', 'destroy']);
    });

    Route::apiResource('rentals', AdminRentalController::class);
    Route::post('/rentals/{id}/checkout', [AdminRentalController::class, 'checkout']);
    Route::post('/rentals/{id}/return', [AdminRentalController::class, 'returnVehicle']);
    Route::post('/rentals/{id}/no-show', [AdminRentalController::class, 'markNoShow']);

    Route::apiResource('payments', AdminPaymentController::class)->except(['update']);
});
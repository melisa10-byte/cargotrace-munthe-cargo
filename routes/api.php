<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CarrierController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ExceptionController;
use App\Http\Controllers\Api\ExternalIntegrationController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ShipmentController;
use App\Http\Controllers\Api\TrackingEventController;
use Illuminate\Support\Facades\Route;

Route::name('api.')->group(function () {
    // Public Authentication Routes
    Route::post('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/login', [AuthController::class, 'login'])->name('login');

    // Protected Sanctum API Routes
    Route::middleware(['auth:sanctum', 'role'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/user', [AuthController::class, 'user'])->name('user');

        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Shipments & Tracking
        Route::apiResource('shipments', ShipmentController::class);
        Route::get('/shipments/{shipment}/tracking', [TrackingEventController::class, 'index'])->name('shipments.tracking.index');
        Route::post('/shipments/{shipment}/tracking', [TrackingEventController::class, 'store'])->name('shipments.tracking.store');

        // Exceptions
        Route::get('/shipments/{shipment}/exceptions', [ExceptionController::class, 'index'])->name('shipments.exceptions.index');
        Route::post('/shipments/{shipment}/exceptions', [ExceptionController::class, 'store'])->name('shipments.exceptions.store');
        Route::patch('/exceptions/{exception}', [ExceptionController::class, 'update'])->name('exceptions.update');

        // Carriers & Locations
        Route::apiResource('carriers', CarrierController::class);
        Route::apiResource('locations', LocationController::class);

        // Notifications
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

        // External API Integrations (Geocoding & Weather)
        Route::get('/external/geocode', [ExternalIntegrationController::class, 'geocode'])->name('external.geocode');
        Route::get('/external/weather', [ExternalIntegrationController::class, 'weather'])->name('external.weather');
    });
});

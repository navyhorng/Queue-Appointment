<?php

use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AvailabilityController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\StaffAppointmentController;
use App\Http\Controllers\Api\StaffQueueController;
use Illuminate\Support\Facades\Route;

// Authentication
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Public salon catalog & availability
Route::get('/services', [ServiceController::class, 'index']);
Route::get('/services/{service}', [ServiceController::class, 'show']);
Route::get('/availability', [AvailabilityController::class, 'index']);

// Authenticated routes (active account required)
Route::middleware(['auth:sanctum', 'role'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // Owner-only service management
    Route::middleware('role:owner')->group(function (): void {
        Route::post('/services', [ServiceController::class, 'store']);
        Route::put('/services/{service}', [ServiceController::class, 'update']);
        Route::patch('/services/{service}/status', [ServiceController::class, 'updateStatus']);
    });

    // Customer appointments
    Route::middleware('role:customer')->prefix('appointments')->group(function (): void {
        Route::get('/', [AppointmentController::class, 'index']);
        Route::post('/', [AppointmentController::class, 'store']);
        Route::get('/{appointment}', [AppointmentController::class, 'show']);
        Route::patch('/{appointment}/cancel', [AppointmentController::class, 'cancel']);
    });

    // Staff & Owner appointment management
    Route::middleware('role:staff,owner')->prefix('staff/appointments')->group(function (): void {
        Route::get('/', [StaffAppointmentController::class, 'index']);
        Route::patch('/{appointment}/confirm', [StaffAppointmentController::class, 'confirm']);
        Route::patch('/{appointment}/reject', [StaffAppointmentController::class, 'reject']);
        Route::patch('/{appointment}/check-in', [StaffAppointmentController::class, 'checkIn']);
        Route::patch('/{appointment}/cancel', [StaffAppointmentController::class, 'cancel']);
    });

    // Staff & Owner daily queue management
    Route::middleware('role:staff,owner')->prefix('staff/queue')->group(function (): void {
        Route::get('/', [StaffQueueController::class, 'index']);
        Route::post('/call-next', [StaffQueueController::class, 'callNext']);
        Route::patch('/{appointment}/start', [StaffQueueController::class, 'start']);
        Route::patch('/{appointment}/complete', [StaffQueueController::class, 'complete']);
        Route::patch('/{appointment}/no-show', [StaffQueueController::class, 'noShow']);
    });
});

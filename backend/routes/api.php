<?php

use App\Http\Controllers\Api\AdminDashboardController;
use App\Http\Controllers\Api\AdminSettingController;
use App\Http\Controllers\Api\AdminStaffController;
use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AvailabilityController;
use App\Http\Controllers\Api\CustomerQueueController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\StaffAppointmentController;
use App\Http\Controllers\Api\StaffQueueController;
use App\Http\Controllers\Api\TelegramAuthController;
use App\Http\Controllers\Api\TelegramWebhookController;
use Illuminate\Support\Facades\Route;

// Telegram authenticates updates with a dedicated webhook secret.
Route::post('/telegram/webhook', TelegramWebhookController::class)->name('telegram.webhook');

// Authentication
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::middleware('throttle:10,1,telegram-launch')->group(function (): void {
    Route::post('/auth/telegram', [TelegramAuthController::class, 'authenticate']);
    Route::post('/auth/telegram/link', [TelegramAuthController::class, 'authenticate'])->name('telegram.link');
});

// Public salon catalog & availability
Route::get('/services', [ServiceController::class, 'index']);
Route::get('/services/{service}', [ServiceController::class, 'show']);
Route::get('/availability', [AvailabilityController::class, 'index']);

// Authenticated routes (active account required)
Route::middleware(['auth:sanctum', 'role'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // Owner-only service management & admin dashboard APIs
    Route::middleware('role:owner')->group(function (): void {
        Route::post('/services', [ServiceController::class, 'store']);
        Route::put('/services/{service}', [ServiceController::class, 'update']);
        Route::patch('/services/{service}/status', [ServiceController::class, 'updateStatus']);

        Route::prefix('admin')->group(function (): void {
            Route::get('/dashboard', [AdminDashboardController::class, 'index']);
            Route::get('/staff', [AdminStaffController::class, 'index']);
            Route::post('/staff', [AdminStaffController::class, 'store']);
            Route::patch('/staff/{user}/status', [AdminStaffController::class, 'updateStatus']);
            Route::get('/settings', [AdminSettingController::class, 'show']);
            Route::put('/settings', [AdminSettingController::class, 'update']);
        });
    });

    // Customer appointments & queue tracking
    Route::middleware('role:customer')->group(function (): void {
        Route::post('/user/web-credentials', [TelegramAuthController::class, 'setWebCredentials'])
            ->middleware('throttle:5,1,telegram-credentials');

        Route::prefix('appointments')->group(function (): void {
            Route::get('/', [AppointmentController::class, 'index']);
            Route::post('/', [AppointmentController::class, 'store']);
            Route::get('/{appointment}', [AppointmentController::class, 'show']);
            Route::patch('/{appointment}/cancel', [AppointmentController::class, 'cancel']);
        });

        Route::get('/queue/my-status', [CustomerQueueController::class, 'myStatus']);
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

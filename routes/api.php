<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Academy\AcademyInfoController;
use App\Http\Controllers\Api\V1\Academy\BannerApiController;
use App\Http\Controllers\Api\V1\Academy\ContentApiController;
use App\Http\Controllers\Api\V1\AppConfigController;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\MeController;
use App\Http\Controllers\Api\V1\Auth\PasswordResetController;
use App\Http\Controllers\Api\V1\Auth\RegisterController;
use App\Http\Controllers\Api\V1\Coach\CoachDashboardController;
use App\Http\Controllers\Api\V1\Coach\CoachEvaluationController;
use App\Http\Controllers\Api\V1\Coach\CoachLineupController;
use App\Http\Controllers\Api\V1\DeviceController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\NotificationApiController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\PlayerAttendanceController;
use App\Http\Controllers\Api\V1\PlayerEvaluationController;
use App\Http\Controllers\Api\V1\PlayerHomeController;
use App\Http\Controllers\Api\V1\PlayerProfileController;
use App\Http\Controllers\Api\V1\PlayerRegistrationController;
use App\Http\Controllers\Api\V1\PlayerScheduleController;
use App\Http\Controllers\Api\V1\PlayerSubscriptionController;
use App\Http\Controllers\Api\V1\PrivateBookingController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', HealthController::class);
    Route::get('/app/config', AppConfigController::class);

    Route::prefix('academy')->group(function (): void {
        Route::get('/banners', [BannerApiController::class, 'index']);
        Route::post('/banners/{id}/click', [BannerApiController::class, 'click']);
        Route::get('/news', [ContentApiController::class, 'news']);
        Route::get('/news/{id}', [ContentApiController::class, 'newsShow']);
        Route::get('/trips', [ContentApiController::class, 'trips']);
        Route::get('/tournaments', [ContentApiController::class, 'tournaments']);

        Route::prefix('info')->group(function (): void {
            Route::get('/articles/{slug}', [AcademyInfoController::class, 'article']);
            Route::get('/achievements', [AcademyInfoController::class, 'achievements']);
            Route::get('/first-team', [AcademyInfoController::class, 'firstTeam']);
            Route::get('/pitches', [AcademyInfoController::class, 'pitches']);
            Route::get('/programs', [AcademyInfoController::class, 'programs']);
            Route::get('/partners/{kind}', [AcademyInfoController::class, 'partners']);
            Route::get('/contact', [AcademyInfoController::class, 'contact']);
            Route::get('/events', [AcademyInfoController::class, 'events']);
        });
    });

    Route::middleware('throttle:10,1')->group(function (): void {
        Route::post('/auth/login', LoginController::class);
        Route::post('/auth/register', RegisterController::class);
        Route::post('/auth/password/forgot', [PasswordResetController::class, 'forgot']);
        Route::post('/auth/password/reset', [PasswordResetController::class, 'reset']);
    });

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/auth/me', [MeController::class, 'show']);
        Route::post('/auth/logout', [MeController::class, 'logout']);
        Route::delete('/auth/account', [MeController::class, 'destroy']);

        Route::post('/players', [PlayerRegistrationController::class, 'store']);
        Route::get('/players/{playerId}/home', PlayerHomeController::class);
        Route::get('/players/{playerId}/schedule', PlayerScheduleController::class);
        Route::get('/players/{playerId}/attendance', PlayerAttendanceController::class);
        Route::get('/players/{playerId}/evaluation', PlayerEvaluationController::class);
        Route::get('/players/{playerId}', [PlayerProfileController::class, 'show']);
        Route::get('/players/{playerId}/subscriptions', PlayerSubscriptionController::class);

        Route::prefix('coach')->group(function (): void {
            Route::get('/today', [CoachDashboardController::class, 'today']);
            Route::get('/sessions/{sessionId}/roster', [CoachDashboardController::class, 'roster']);
            Route::post('/sessions/{sessionId}/attendance', [CoachDashboardController::class, 'saveAttendance']);
            Route::get('/evaluations/pending', [CoachEvaluationController::class, 'pending']);
            Route::post('/evaluations', [CoachEvaluationController::class, 'store']);
            Route::get('/matches/{matchId}/lineup', [CoachLineupController::class, 'show']);
            Route::put('/matches/{matchId}/lineup', [CoachLineupController::class, 'update']);
        });

        Route::post('/payments', [PaymentController::class, 'store']);
        Route::post('/payments/{paymentId}/proof', [PaymentController::class, 'uploadProof']);

        Route::post('/private-bookings', [PrivateBookingController::class, 'store']);

        Route::post('/devices', [DeviceController::class, 'store']);
        Route::delete('/devices/{token}', [DeviceController::class, 'destroy'])->where('token', '.*');

        Route::middleware('throttle:10,1')->post('/academy/complaints', [ContentApiController::class, 'storeComplaint']);

        Route::get('/notifications', [NotificationApiController::class, 'index']);
        Route::post('/notifications/read', [NotificationApiController::class, 'markRead']);
    });
});

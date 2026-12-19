<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClassStateController;
use App\Http\Middleware\EnsureActiveUser;

Route::view('/', 'class')->name('class.home');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth');

Route::middleware(['auth', EnsureActiveUser::class])->prefix('api')->group(function () {
    Route::get('/session', [AuthController::class, 'session']);
    Route::get('/class-state', [ClassStateController::class, 'show']);
    Route::put('/academic-periods/active', [ClassStateController::class, 'activateAcademicPeriod']);
    Route::put('/academic-periods/assignments', [ClassStateController::class, 'syncKomtiCourseAssignments']);

    Route::post('/rooms', [ClassStateController::class, 'storeRoom']);
    Route::put('/rooms/{roomId}', [ClassStateController::class, 'updateRoom']);
    Route::delete('/rooms/{roomId}', [ClassStateController::class, 'destroyRoom']);

    Route::post('/courses', [ClassStateController::class, 'storeCourse']);
    Route::put('/courses/{courseId}', [ClassStateController::class, 'updateCourse']);
    Route::delete('/courses/{courseId}', [ClassStateController::class, 'destroyCourse']);

    Route::post('/users', [ClassStateController::class, 'storeUser']);
    Route::put('/users/{userId}', [ClassStateController::class, 'updateUser']);
    Route::delete('/users/{userId}', [ClassStateController::class, 'destroyUser']);

    Route::post('/bookings', [ClassStateController::class, 'storeBooking']);
    Route::patch('/bookings/{bookingId}/decision', [ClassStateController::class, 'decideBooking']);
    Route::post('/bookings/{bookingId}/reschedule', [ClassStateController::class, 'requestReschedule']);
    Route::post('/notifications/read-all', [ClassStateController::class, 'markNotificationsRead']);
});

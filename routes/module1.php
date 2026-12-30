<?php

use App\Http\Controllers\Module1\Dashboard\StaffDashboardSearchController;
use App\Http\Controllers\Module1\Equipment\EquipmentController;
use App\Http\Controllers\Module1\Equipment\EquipmentQrController;
use App\Http\Controllers\Module1\Profile\ProfileController;
use App\Http\Controllers\Module1\Users\UserController;
use App\Http\Controllers\Module1\Verification\StudentVerificationController;
use App\Http\Controllers\Module1\Verification\VerificationReviewController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/*
| Module 1: user management, profiles, borrowing verification and the equipment register.
| Loaded by routes/web.php inside the "auth" group; every route name starts with "m1.".
*/

Route::name('m1.')->group(function () {
    // Every signed-in role
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');
    Route::post('/profile/photo', [ProfileController::class, 'updatePhoto'])->name('profile.photo.update');
    Route::delete('/profile/photo', [ProfileController::class, 'destroyPhoto'])->name('profile.photo.destroy');
    Route::get('/users/{user}/photo', [ProfileController::class, 'photo'])->name('users.photo');

    Route::get('/equipment/qr/{reference}', [EquipmentQrController::class, 'identify'])
        ->where('reference', '[A-Za-z0-9\-%]+')
        ->name('equipment.identify');

    // System Administrator
    Route::middleware('role:'.User::ROLE_SYSTEM_ADMINISTRATOR)->prefix('admin')->group(function () {
        Route::resource('users', UserController::class)->except('destroy');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::post('/users/{user}/approve', [UserController::class, 'approve'])->name('users.approve');
        Route::post('/users/{user}/reject', [UserController::class, 'reject'])->name('users.reject');
    });

    // Lab Technical Staff
    Route::middleware('role:'.User::ROLE_LAB_TECHNICAL_STAFF)->prefix('staff')->group(function () {
        Route::get('/dashboard/search/reviews', [StaffDashboardSearchController::class, 'reviews'])->name('dashboard.search.reviews');
        Route::get('/dashboard/search/registrations', [StaffDashboardSearchController::class, 'registrations'])->name('dashboard.search.registrations');

        Route::resource('equipment', EquipmentController::class)->parameters(['equipment' => 'equipment']);
        Route::get('/equipment/{equipment}/label', [EquipmentQrController::class, 'label'])->name('equipment.label');
        Route::get('/qr-lookup', [EquipmentQrController::class, 'lookup'])->name('qr.lookup');

        Route::get('/verifications', [VerificationReviewController::class, 'index'])->name('verifications.index');
        Route::get('/verifications/{verification}', [VerificationReviewController::class, 'show'])->name('verifications.show');
        Route::post('/verifications/{verification}/approve', [VerificationReviewController::class, 'approve'])->name('verifications.approve');
        Route::post('/verifications/{verification}/reject', [VerificationReviewController::class, 'reject'])->name('verifications.reject');
        Route::get('/verifications/{verification}/documents/{document}', [VerificationReviewController::class, 'document'])
            ->whereIn('document', ['student_id_document', 'course_enrollment_document'])
            ->name('verifications.document');
    });

    // Student
    Route::middleware('role:'.User::ROLE_STUDENT)->prefix('student')->group(function () {
        Route::get('/verification', [StudentVerificationController::class, 'index'])->name('verification.index');
        Route::post('/verification', [StudentVerificationController::class, 'store'])->name('verification.store');
        Route::get('/verification/{verification}/documents/{document}', [StudentVerificationController::class, 'document'])
            ->whereIn('document', ['student_id_document', 'course_enrollment_document'])
            ->name('verification.document');
    });
});

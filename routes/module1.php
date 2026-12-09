<?php

use App\Http\Controllers\Module1\Equipment\EquipmentController;
use App\Http\Controllers\Module1\Equipment\EquipmentQrController;
use App\Http\Controllers\Module1\Users\UserController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/*
| Module 1: user management, profiles, borrowing verification and the equipment register.
| Loaded by routes/web.php inside the "auth" group; every route name starts with "m1.".
*/

Route::name('m1.')->group(function () {
    // Every signed-in role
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
        Route::resource('equipment', EquipmentController::class)->parameters(['equipment' => 'equipment']);
        Route::get('/equipment/{equipment}/label', [EquipmentQrController::class, 'label'])->name('equipment.label');
        Route::get('/qr-lookup', [EquipmentQrController::class, 'lookup'])->name('qr.lookup');
    });
});

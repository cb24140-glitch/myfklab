<?php

use App\Http\Controllers\Module1\Users\UserController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/*
| Module 1: user management, profiles, borrowing verification and the equipment register.
| Loaded by routes/web.php inside the "auth" group; every route name starts with "m1.".
*/

Route::name('m1.')->group(function () {
    // System Administrator
    Route::middleware('role:'.User::ROLE_SYSTEM_ADMINISTRATOR)->prefix('admin')->group(function () {
        Route::resource('users', UserController::class)->except('destroy');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::post('/users/{user}/approve', [UserController::class, 'approve'])->name('users.approve');
        Route::post('/users/{user}/reject', [UserController::class, 'reject'])->name('users.reject');
    });
});

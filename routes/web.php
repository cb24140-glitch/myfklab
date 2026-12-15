<?php

use App\Http\Controllers\Module1\Auth\LoginController;
use App\Http\Controllers\Module1\Auth\RegisterController;
use App\Http\Controllers\Workspace\DashboardController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('landing');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.attempt');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('register.store');

    Route::view('/register/pending', 'module1.auth.pending')->name('registration.pending');
});

Route::middleware('auth')->group(function () {
    Route::get('/home', [DashboardController::class, 'home'])->name('home');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::middleware('role:'.User::ROLE_STUDENT)->prefix('student')->name('student.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'student'])->name('dashboard');
    });

    Route::middleware('role:'.User::ROLE_LAB_TECHNICAL_STAFF)->prefix('staff')->name('staff.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'staff'])->name('dashboard');
    });

    Route::middleware('role:'.User::ROLE_SYSTEM_ADMINISTRATOR)->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');
    });

    // Each module keeps its routes in its own file (routes/moduleN.php), loaded here inside "auth".
    require __DIR__.'/module1.php';
    require __DIR__.'/module2.php';
    require __DIR__.'/module3.php';
    require __DIR__.'/module4.php';

});

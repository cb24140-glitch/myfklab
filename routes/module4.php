<?php

use App\Http\Controllers\Module4\PenaltyController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // For Student: To view penalties and restrictions
    Route::middleware('role:' . User::ROLE_STUDENT)
        ->prefix('student')
        ->name('m4.student.')
        ->group(function () {
            Route::get('/penalties', [PenaltyController::class, 'studentIndex'])->name('penalties.index');
            Route::get('/penalties/{penalty}', [PenaltyController::class, 'show'])->name('penalties.show');
        });

    // For Staff & Admin: Issue, search, filter, and view penalty records
    Route::middleware('role:' . User::ROLE_STAFF . ',' . User::ROLE_ADMIN)
        ->prefix('penalties')
        ->name('m4.')
        ->group(function () {
            Route::get('/', [PenaltyController::class, 'index'])->name('penalties.index');
            Route::get('/create', [PenaltyController::class, 'create'])->name('penalties.create');
            Route::post('/', [PenaltyController::class, 'store'])->name('penalties.store');
            Route::get('/{penalty}', [PenaltyController::class, 'show'])->name('penalties.show');
        });

    // For Admin: Config penalty rules, clear/waive, and access penalty reports
    Route::middleware('role:' . User::ROLE_ADMIN)
        ->prefix('admin/penalties')
        ->name('m4.admin.')
        ->group(function () {
            Route::post('/{penalty}/clear', [PenaltyController::class, 'clear'])->name('penalties.clear');
            Route::post('/{penalty}/waive', [PenaltyController::class, 'waive'])->name('penalties.waive');

            Route::get('/rules', [PenaltyController::class, 'rulesIndex'])->name('rules.index');
            Route::post('/rules', [PenaltyController::class, 'storeRule'])->name('rules.store');
            Route::put('/rules/{rule}', [PenaltyController::class, 'updateRule'])->name('rules.update');

            Route::get('/reports', [PenaltyController::class, 'reports'])->name('reports.index');
    
        });
});
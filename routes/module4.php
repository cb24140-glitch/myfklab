<?php

use App\Http\Controllers\Module4\PenaltyController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::middleware('role:' . User::ROLE_STUDENT)
    ->prefix('student')
    ->name('m4.student.')
    ->group(function () {
        Route::get('/penalties', [PenaltyController::class, 'studentIndex'])->name('penalties.index');
        Route::get('/penalties/{penalty}', [PenaltyController::class, 'show'])->name('penalties.show');
    });

Route::middleware('role:' . User::ROLE_LAB_TECHNICAL_STAFF . ',' . User::ROLE_SYSTEM_ADMINISTRATOR)
    ->prefix('penalties')
    ->name('m4.')
    ->group(function () {
        Route::get('/related-records', [PenaltyController::class, 'relatedRecords'])->name('penalties.related-records');
        Route::get('/', [PenaltyController::class, 'index'])->name('penalties.index');
        Route::get('/create', [PenaltyController::class, 'create'])->name('penalties.create');
        Route::post('/', [PenaltyController::class, 'store'])->name('penalties.store');
        Route::get('/{penalty}', [PenaltyController::class, 'show'])->name('penalties.show');
    });

Route::middleware('role:' . User::ROLE_STUDENT . ',' . User::ROLE_LAB_TECHNICAL_STAFF . ',' . User::ROLE_SYSTEM_ADMINISTRATOR)
    ->prefix('penalty-reports')
    ->name('m4.reports.')
    ->group(function () {
        Route::get('/', [PenaltyController::class, 'reports'])->name('index');
        Route::get('/download', [PenaltyController::class, 'downloadReport'])->name('download');
    });

Route::middleware('role:' . User::ROLE_LAB_TECHNICAL_STAFF . ',' . User::ROLE_SYSTEM_ADMINISTRATOR)
    ->prefix('penalty-rules')
    ->name('m4.admin.')
    ->group(function () {
        Route::get('/', [PenaltyController::class, 'rulesIndex'])->name('rules.index');
        Route::post('/', [PenaltyController::class, 'storeRule'])->name('rules.store');
        Route::put('/{rule}', [PenaltyController::class, 'updateRule'])->name('rules.update');
    });

Route::middleware('role:' . User::ROLE_SYSTEM_ADMINISTRATOR)
    ->prefix('admin/penalties')
    ->name('m4.admin.')
    ->group(function () {
        Route::post('/{penalty}/clear', [PenaltyController::class, 'clear'])->name('penalties.clear');
        Route::post('/{penalty}/waive', [PenaltyController::class, 'waive'])->name('penalties.waive');

        Route::get('/reports', [PenaltyController::class, 'reports'])->name('reports.index');
    });
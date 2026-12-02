<?php

use App\Http\Controllers\BackupDestinationController;
use App\Http\Controllers\BackupPlanController;
use App\Http\Controllers\BackupRunController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DatabaseServerController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::resource('backup-plans', BackupPlanController::class);
    Route::post('backup-plans/{backup_plan}/run', [BackupPlanController::class, 'run'])
        ->middleware('throttle:10,1')
        ->name('backup-plans.run');

    Route::get('backup-runs/{backup_run}/download', [BackupRunController::class, 'download'])->name('backup-runs.download');

    Route::resource('database-servers', DatabaseServerController::class)->except('show');
    Route::post('database-servers/{database_server}/test', [DatabaseServerController::class, 'test'])
        ->middleware('throttle:20,1')
        ->name('database-servers.test');

    Route::resource('backup-destinations', BackupDestinationController::class)->except('show');
    Route::post('backup-destinations/{backup_destination}/test', [BackupDestinationController::class, 'test'])
        ->middleware('throttle:20,1')
        ->name('backup-destinations.test');
});

require __DIR__.'/settings.php';

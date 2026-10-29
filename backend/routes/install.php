<?php

use App\Http\Controllers\Install\InstallController;
use Illuminate\Support\Facades\Route;

// M14 — gated server-side by EnsureApplicationIsInstalled, not by hiding
// this file's routes. Rate-limited: the install flow performs real
// database/config writes and creates the first Super Admin.
// M18 §B — license verification is deliberately the first step: nothing
// after it (including database setup) is reachable without a real,
// KMD-Platform-confirmed license. See InstallController::showLicense()'s
// docblock for why, and PreDbLicenseVerifier for how a step this early can
// verify anything at all before the application database exists.
Route::middleware('throttle:20,1')->prefix('install')->name('install.')->group(function () {
    Route::get('license', [InstallController::class, 'showLicense'])->name('license');
    Route::post('license', [InstallController::class, 'storeLicense'])->name('license.store');

    Route::get('/', [InstallController::class, 'welcome'])->name('welcome');

    Route::get('database', [InstallController::class, 'showDatabase'])->name('database');
    Route::post('database/test', [InstallController::class, 'testDatabase'])->name('database.test');
    Route::post('database', [InstallController::class, 'storeDatabase'])->name('database.store');

    Route::get('application', [InstallController::class, 'showApplication'])->name('application');
    Route::post('application', [InstallController::class, 'storeApplication'])->name('application.store');

    Route::get('admin', [InstallController::class, 'showAdmin'])->name('admin');
    Route::post('admin', [InstallController::class, 'storeAdmin'])->name('admin.store');

    Route::get('complete', [InstallController::class, 'complete'])->name('complete');
});

<?php

use App\Http\Controllers\Archive\StorageBoxController;
use App\Http\Controllers\Archive\StorageLocationController;
use App\Http\Controllers\ArsipController;
use Illuminate\Support\Facades\Route;

Route::prefix('archive')->middleware('auth')->group(function () {
    Route::get('/export', [ArsipController::class, 'export'])
        ->middleware('permission:arsip.index')
        ->name('arsip.export');

    Route::get('/print', [ArsipController::class, 'print'])
        ->middleware('permission:arsip.index')
        ->name('arsip.print');

    Route::get('/', [ArsipController::class, 'index'])
        ->middleware('permission:arsip.index')
        ->name('arsip.index');

    Route::get('/records', [ArsipController::class, 'records'])
        ->middleware('permission:arsip.index')
        ->name('arsip.records');

    Route::get('/locations/{location}', [StorageLocationController::class, 'show'])
        ->middleware('permission:arsip.index')
        ->name('arsip.locations.show');

    Route::get('/locations/{location}/boxes/{box}', [StorageBoxController::class, 'show'])
        ->middleware('permission:arsip.index')
        ->name('arsip.boxes.show');

    Route::post('/locations', [StorageLocationController::class, 'store'])
        ->middleware('permission:arsip.store')
        ->name('arsip.locations.store');

    Route::patch('/locations/{location}', [StorageLocationController::class, 'update'])
        ->middleware('permission:arsip.edit')
        ->name('arsip.locations.update');

    Route::delete('/locations/{location}', [StorageLocationController::class, 'destroy'])
        ->middleware('permission:arsip.delete')
        ->name('arsip.locations.destroy');

    Route::post('/locations/{location}/boxes', [StorageBoxController::class, 'store'])
        ->middleware('permission:arsip.store')
        ->name('arsip.boxes.store');

    Route::patch('/locations/{location}/boxes/{box}', [StorageBoxController::class, 'update'])
        ->middleware('permission:arsip.edit')
        ->name('arsip.boxes.update');

    Route::delete('/locations/{location}/boxes/{box}', [StorageBoxController::class, 'destroy'])
        ->middleware('permission:arsip.delete')
        ->name('arsip.boxes.destroy');

    Route::patch('/{letter_id}/metadata', [ArsipController::class, 'updateMetadata'])
        ->middleware('permission:arsip.edit')
        ->name('arsip.metadata.update');

    Route::post('/{letter_id}/loans', [ArsipController::class, 'storeLoan'])
        ->middleware('permission:arsip.store')
        ->name('arsip.loan.store');

    Route::patch('/{letter_id}/loans/{loan}/return', [ArsipController::class, 'returnLoan'])
        ->middleware('permission:arsip.update')
        ->name('arsip.loan.return');

    Route::post('/{letter_id}/dispose', [ArsipController::class, 'dispose'])
        ->middleware('permission:arsip.delete')
        ->name('arsip.dispose');

    Route::get('/{letter_id}', [ArsipController::class, 'show'])
        ->middleware('permission:arsip.show')
        ->name('arsip.show');
});

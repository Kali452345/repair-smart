<?php

use App\Http\Controllers\Counter\CounterBootstrapController;
use App\Http\Controllers\Counter\CounterCatalogController;
use App\Http\Controllers\Counter\CounterChangesController;
use App\Http\Controllers\Counter\CounterCommandController;
use App\Http\Controllers\Counter\CounterConfigController;
use App\Http\Controllers\Counter\CounterFinanceController;
use App\Http\Controllers\Counter\CounterLookupController;
use App\Http\Controllers\Counter\CounterRepairController;
use App\Http\Controllers\Counter\CounterSessionController;
use App\Http\Controllers\Counter\CounterTrackingLinkController;
use App\Http\Controllers\Counter\CounterUnlockController;
use App\Http\Middleware\ProtectTrackingResponse;
use Illuminate\Support\Facades\Route;

Route::get('/session', CounterSessionController::class)
    ->middleware('throttle:counter-session')
    ->name('session');

Route::match(['PUT', 'DELETE', 'POST'], '/shops/{shopSlug}/branches/{branchId}/repairs/{repairId}/unlock', CounterUnlockController::class)
    ->where('shopSlug', '[a-z0-9]+(?:-[a-z0-9]+)*')->whereUuid('branchId')->whereUuid('repairId')
    ->middleware([ProtectTrackingResponse::class, 'throttle:counter-repair'])->name('repairs.unlock');

Route::get('/catalog', CounterCatalogController::class)
    ->middleware('throttle:counter-catalog')
    ->name('catalog');

Route::get('/shops/{shopSlug}/branches/{branchId}/bootstrap', CounterBootstrapController::class)
    ->where('shopSlug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->whereUuid('branchId')
    ->middleware('throttle:counter-bootstrap')
    ->name('bootstrap');

Route::get('/shops/{shopSlug}/branches/{branchId}/changes', CounterChangesController::class)
    ->where('shopSlug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->whereUuid('branchId')
    ->middleware('throttle:counter-changes')
    ->name('changes');

Route::get('/shops/{shopSlug}/branches/{branchId}/repairs/{repairId}', CounterRepairController::class)
    ->where('shopSlug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->whereUuid('branchId')
    ->whereUuid('repairId')
    ->middleware('throttle:counter-repair')
    ->name('repairs.show');

Route::get('/shops/{shopSlug}/branches/{branchId}/repairs/{repairId}/tracking-link', CounterTrackingLinkController::class)
    ->where('shopSlug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->whereUuid('branchId')
    ->whereUuid('repairId')
    ->middleware([ProtectTrackingResponse::class, 'throttle:counter-tracking-link'])
    ->name('repairs.tracking-link');

Route::get('/shops/{shopSlug}/branches/{branchId}/lookup', CounterLookupController::class)
    ->where('shopSlug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->whereUuid('branchId')
    ->middleware('throttle:counter-lookup')
    ->name('lookup');

Route::get('/shops/{shopSlug}/branches/{branchId}/config', CounterConfigController::class)
    ->where('shopSlug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->whereUuid('branchId')
    ->middleware('throttle:counter-config')
    ->name('config');

Route::post('/shops/{shopSlug}/branches/{branchId}/commands', CounterCommandController::class)
    ->where('shopSlug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->whereUuid('branchId')
    ->middleware('throttle:counter-commands')
    ->name('commands');

Route::get('/shops/{shopSlug}/branches/{branchId}/finance', CounterFinanceController::class)
    ->whereUuid('branchId')->middleware('throttle:counter-repair')->name('finance.totals');

Route::match(['GET', 'POST'], '/shops/{shopSlug}/branches/{branchId}/repairs/{repairId}/finance', CounterFinanceController::class)
    ->whereUuid('branchId')->whereUuid('repairId')->middleware('throttle:counter-repair')->name('finance.repair');

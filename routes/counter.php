<?php

use App\Http\Controllers\Counter\CounterBootstrapController;
use App\Http\Controllers\Counter\CounterChangesController;
use App\Http\Controllers\Counter\CounterCommandController;
use App\Http\Controllers\Counter\CounterConfigController;
use App\Http\Controllers\Counter\CounterLookupController;
use App\Http\Controllers\Counter\CounterRepairController;
use App\Http\Controllers\Counter\CounterSessionController;
use App\Http\Controllers\Counter\CounterTrackingLinkController;
use App\Http\Middleware\ProtectTrackingResponse;
use Illuminate\Support\Facades\Route;

Route::get('/session', CounterSessionController::class)
    ->middleware('throttle:60,1')
    ->name('session');

Route::get('/shops/{shopSlug}/branches/{branchId}/bootstrap', CounterBootstrapController::class)
    ->where('shopSlug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->whereUuid('branchId')
    ->middleware('throttle:120,1')
    ->name('bootstrap');

Route::get('/shops/{shopSlug}/branches/{branchId}/changes', CounterChangesController::class)
    ->where('shopSlug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->whereUuid('branchId')
    ->middleware('throttle:120,1')
    ->name('changes');

Route::get('/shops/{shopSlug}/branches/{branchId}/repairs/{repairId}', CounterRepairController::class)
    ->where('shopSlug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->whereUuid('branchId')
    ->whereUuid('repairId')
    ->middleware('throttle:120,1')
    ->name('repairs.show');

Route::get('/shops/{shopSlug}/branches/{branchId}/repairs/{repairId}/tracking-link', CounterTrackingLinkController::class)
    ->where('shopSlug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->whereUuid('branchId')
    ->whereUuid('repairId')
    ->middleware([ProtectTrackingResponse::class, 'throttle:60,1'])
    ->name('repairs.tracking-link');

Route::get('/shops/{shopSlug}/branches/{branchId}/lookup', CounterLookupController::class)
    ->where('shopSlug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->whereUuid('branchId')
    ->middleware('throttle:60,1')
    ->name('lookup');

Route::get('/shops/{shopSlug}/branches/{branchId}/config', CounterConfigController::class)
    ->where('shopSlug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->whereUuid('branchId')
    ->middleware('throttle:120,1')
    ->name('config');

Route::post('/shops/{shopSlug}/branches/{branchId}/commands', CounterCommandController::class)
    ->where('shopSlug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->whereUuid('branchId')
    ->middleware('throttle:120,1')
    ->name('commands');

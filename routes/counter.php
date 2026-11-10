<?php

use App\Http\Controllers\Counter\CounterCommandController;
use App\Http\Controllers\Counter\CounterSessionController;
use Illuminate\Support\Facades\Route;

Route::get('/session', CounterSessionController::class)->name('session');

Route::post('/shops/{shopSlug}/branches/{branchId}/commands', CounterCommandController::class)
    ->where('shopSlug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->whereUuid('branchId')
    ->name('commands');

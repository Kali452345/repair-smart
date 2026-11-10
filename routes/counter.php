<?php

use App\Http\Controllers\Counter\CounterCommandController;
use App\Http\Controllers\Counter\CounterSessionController;
use Illuminate\Support\Facades\Route;

Route::get('/session', CounterSessionController::class)->name('session');

Route::post('/commands', CounterCommandController::class)->name('commands');

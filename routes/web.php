<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('public.home');
});

Route::view('/account', 'account.show')
    ->middleware('auth')
    ->name('account');

<?php

use App\Models\Shop;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('public.home');
});

Route::get('/account', function () {
    return view('account.show', [
        'ownerShops' => auth()->user()->getTenants(Filament::getPanel('shop')),
    ]);
})->middleware('auth')->name('account');

Route::middleware('auth')
    ->get('/shop/{shop:slug}/admin', fn (Shop $shop) => redirect()->route('filament.shop.pages.dashboard', [
        'tenant' => $shop->slug,
    ]))
    ->name('shop.admin');

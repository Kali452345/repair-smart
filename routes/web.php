<?php

use App\Http\Controllers\CatalogImageController;
use App\Http\Controllers\CatalogImagePreviewController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\PublicLogoController;
use App\Http\Controllers\PublicShopController;
use App\Http\Controllers\PublicTrackingController;
use App\Http\Controllers\RepairLabelController;
use App\Http\Middleware\ProtectInvitationResponse;
use App\Http\Middleware\ProtectPublicPageResponse;
use App\Http\Middleware\ProtectTrackingResponse;
use App\Models\Shop;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('public.home');
});

Route::get('/counter/shops/{shopSlug}/branches/{branchId}/repairs/{repairId}/label', RepairLabelController::class)
    ->where('shopSlug', '[a-z0-9]+(?:-[a-z0-9]+)*')->whereUuid('branchId')->whereUuid('repairId')
    ->middleware(['auth', ProtectTrackingResponse::class, 'throttle:120,1'])->name('repairs.label');

Route::get('/s/{shopSlug}/t/{token}', PublicTrackingController::class)
    ->where('shopSlug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->where('token', '[A-Za-z0-9_-]{32}')
    ->middleware([ProtectTrackingResponse::class, 'throttle:public-tracking'])
    ->name('public.tracking');

Route::get('/s/{shopSlug}/q/{token}', PublicTrackingController::class)
    ->where('shopSlug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->where('token', '[A-Za-z0-9_-]{32}')
    ->middleware([ProtectTrackingResponse::class, 'throttle:public-tracking'])
    ->name('public.quote');

Route::post('/s/{shopSlug}/q/{token}', PublicTrackingController::class)
    ->where('shopSlug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->where('token', '[A-Za-z0-9_-]{32}')
    ->middleware([ProtectTrackingResponse::class, 'throttle:12,1'])
    ->name('public.quote.respond');

Route::get('/s/{shopSlug}', PublicShopController::class)
    ->where('shopSlug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->middleware([ProtectPublicPageResponse::class, 'throttle:public-shop'])
    ->name('public.shop');

Route::get('/s/{shop:slug}/logo/{digest}', PublicLogoController::class)
    ->where('digest', '[a-f0-9]{64}')
    ->middleware('throttle:120,1')
    ->name('public.logo');

Route::get('/catalog-images/{image}', CatalogImageController::class)
    ->whereUuid('image')
    ->middleware('throttle:120,1')
    ->name('catalog-images.show');

Route::get('/catalog-images/{image}/preview', CatalogImagePreviewController::class)
    ->middleware(['auth', 'throttle:120,1'])
    ->name('catalog-images.preview');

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

Route::middleware(ProtectInvitationResponse::class)->group(function (): void {
    Route::get('/invite/{token}', [InvitationController::class, 'show'])
        ->where('token', '[A-Za-z0-9_-]{32,128}')
        ->middleware('throttle:30,1')
        ->name('invite.show');

    Route::post('/invite/{token}', [InvitationController::class, 'redeem'])
        ->where('token', '[A-Za-z0-9_-]{32,128}')
        ->middleware('throttle:10,1')
        ->name('invite.redeem');

    Route::post('/invite/{token}/login', [InvitationController::class, 'authenticate'])
        ->where('token', '[A-Za-z0-9_-]{32,128}')
        ->middleware('throttle:10,1')
        ->name('invite.authenticate');
});

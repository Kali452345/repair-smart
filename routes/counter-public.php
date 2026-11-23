<?php

use App\Http\Controllers\CounterReleaseController;
use Illuminate\Support\Facades\Route;

// Data-free GET/HEAD resources only. Background PWA loads must not create
// sessions or overwrite a staff cookie; authenticated APIs live in counter.php.
Route::get('/counter/sw.js', function () {
    return response(file_get_contents(resource_path('counter/sw.js')), 200, [
        'Content-Type' => 'application/javascript; charset=UTF-8',
        'Cache-Control' => 'no-cache',
        'Service-Worker-Allowed' => '/counter',
    ]);
})->name('counter.service-worker');

Route::get('/counter/release.json', CounterReleaseController::class)->name('counter.release');

Route::get('/counter/manifest.webmanifest', function () {
    return response(file_get_contents(public_path('pwa/manifest.webmanifest')), 200, [
        'Content-Type' => 'application/manifest+json',
        'Cache-Control' => 'no-cache',
    ]);
})->name('counter.manifest');

Route::view('/counter', 'counter.shell')->name('counter.shell');

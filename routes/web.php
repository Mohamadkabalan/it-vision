<?php

use App\Http\Controllers\CareerController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\ServicesController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::view('/', 'home.index');
Route::view('/about', 'about.index');
Route::view('/works', 'works.index');
Route::view('/career', 'career.index');
Route::view('/contact-us', 'contact-us.index');

Route::get('/services', [ServicesController::class, 'index'])
    ->name('services.index');
Route::get('/service-details/{id}', [ServicesController::class, 'serviceDetails'])
    ->whereNumber('id')
    ->name('services.service-details');

// Public form endpoints: rate limited per IP (see RouteServiceProvider).
Route::middleware('throttle:forms')->group(function () {
    Route::post('/career/create', [CareerController::class, 'store'])
        ->name('career.store');
    Route::post('/contact/create', [ContactController::class, 'store'])
        ->name('contact.store');
});

Route::group(['prefix' => 'admin'], function () {
    Voyager::routes();
});

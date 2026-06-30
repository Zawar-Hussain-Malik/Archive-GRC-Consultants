<?php

use App\Http\Controllers\Admin\ClientController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EnquiryController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/admin/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/admin/login', [AuthController::class, 'login'])->name('login.store');
});

Route::post('/admin/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::prefix('admin')
    ->as('admin.')
    ->middleware('auth')
    ->group(function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::resource('requests', EnquiryController::class)
            ->parameters(['requests' => 'enquiry'])
            ->except(['destroy']);
        Route::post('requests/{enquiry}/activity', [EnquiryController::class, 'activity'])
            ->name('requests.activity');
        Route::post('requests/{enquiry}/convert', [EnquiryController::class, 'convert'])
            ->name('requests.convert');

        Route::resource('clients', ClientController::class)->except(['destroy']);
        Route::resource('pages', PageController::class)->only(['index', 'edit', 'update']);
    });

Route::post('/enquiries', [SiteController::class, 'storeEnquiry'])->name('site.enquiries.store');
Route::get('/', [SiteController::class, 'home'])->name('site.home');
Route::get('/{slug}', [SiteController::class, 'show'])
    ->where('slug', '^(?!admin|enquiries|up).*$')
    ->name('site.page');

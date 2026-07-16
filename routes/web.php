<?php

use App\Http\Controllers\Admin\ClientController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EngagementController;
use App\Http\Controllers\Admin\EnquiryController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Portal\AuthController as ClientAuthController;
use App\Http\Controllers\Portal\DashboardController as ClientDashboardController;
use App\Http\Controllers\Portal\HistoryController as ClientHistoryController;
use App\Http\Controllers\Portal\RequestController as ClientRequestController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/admin/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/admin/login', [AuthController::class, 'login'])->name('login.store');
});

Route::post('/admin/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::prefix('portal')
    ->as('portal.')
    ->group(function (): void {
        Route::get('login', [ClientAuthController::class, 'showLogin'])->name('login');
        Route::post('login', [ClientAuthController::class, 'login'])->name('login.store');
        Route::post('logout', [ClientAuthController::class, 'logout'])
            ->middleware('auth:client')
            ->name('logout');
    });

Route::prefix('portal')
    ->as('portal.')
    ->middleware('auth:client')
    ->group(function (): void {
        Route::get('dashboard', ClientDashboardController::class)->name('dashboard');
        Route::get('history', ClientHistoryController::class)->name('history');
        Route::get('request', [ClientRequestController::class, 'create'])->name('request.create');
        Route::post('request', [ClientRequestController::class, 'store'])->name('request.store');
    });

Route::prefix('admin')
    ->as('admin.')
    ->middleware('auth')
    ->group(function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('requests/export', [EnquiryController::class, 'export'])->name('requests.export');
        Route::resource('requests', EnquiryController::class)
            ->parameters(['requests' => 'enquiry']);
        Route::post('requests/{enquiry}/activity', [EnquiryController::class, 'activity'])
            ->name('requests.activity');
        Route::post('requests/{enquiry}/convert', [EnquiryController::class, 'convert'])
            ->name('requests.convert');

        Route::get('clients/export', [ClientController::class, 'export'])->name('clients.export');
        Route::resource('clients', ClientController::class);
        Route::get('clients/{client}/engagements/create', [EngagementController::class, 'create'])
            ->name('clients.engagements.create');
        Route::post('clients/{client}/engagements', [EngagementController::class, 'store'])
            ->name('clients.engagements.store');
        Route::get('engagements/{engagement}/edit', [EngagementController::class, 'edit'])
            ->name('engagements.edit');
        Route::patch('engagements/{engagement}', [EngagementController::class, 'update'])
            ->name('engagements.update');
        Route::resource('pages', PageController::class)->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);
    });

Route::post('/enquiries', [SiteController::class, 'storeEnquiry'])->name('site.enquiries.store');
Route::get('/', [SiteController::class, 'home'])->name('site.home');
Route::get('/frameworks', [SiteController::class, 'standards'])->name('site.standards');
Route::get('/{slug}', [SiteController::class, 'show'])
    ->where('slug', '^(?!admin(?:/|$)|portal(?:/|$)|enquiries(?:/|$)|up(?:/|$)).*$')
    ->name('site.page');

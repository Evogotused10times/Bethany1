<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Public controllers
use App\Http\Controllers\PublicController;
// Your "Apply" controller lives under Admin; alias it for public use:
use App\Http\Controllers\Admin\ApplicationController as PublicApplyController;
use App\Http\Controllers\AnnouncementController;                    // public


// Admin controllers
use App\Http\Controllers\Admin\ApplicationAdminController;
use App\Http\Controllers\Admin\PlotAdminController;
use App\Http\Controllers\Admin\ReservationAdminController;
use App\Http\Controllers\Admin\MapController;
use App\Http\Controllers\Admin\AnnouncementController as AdminAC;   // admin

// Auth
use App\Http\Controllers\Auth\AuthenticatedSessionController;

use App\Http\Controllers\Admin\IntermentAdminController;
use App\Http\Controllers\Admin\DashboardController;

Route::get('/', fn () => Inertia::render('Public/Home'));
Route::get('/about', fn () => Inertia::render('Public/About'));
Route::get('/legal', fn () => Inertia::render('Public/Legal'));
Route::get('/careers', fn () => Inertia::render('Public/Careers'));

/*
|--------------------------------------------------------------------------
| Public
|--------------------------------------------------------------------------
*/
Route::get('/', [\App\Http\Controllers\PublicController::class, 'Landing'])->name('landing');

Route::get('/announcements', [\App\Http\Controllers\AnnouncementController::class, 'index'])
    ->name('announcements.index');
Route::get('/announcements/{announcement:slug?}', [\App\Http\Controllers\AnnouncementController::class, 'show'])
    ->name('announcements.show');

Route::get('/', [PublicController::class, 'Landing'])->name('landing');

// Public Apply — keep your original capitalized paths...
Route::get('/Public/Apply',  [PublicApplyController::class, 'create'])->name('apply.create');
Route::post('/Public/Apply', [PublicApplyController::class, 'store'])
    ->name('apply.store')
    ->middleware('throttle:60,1');  // limit to 60 requests per minute

// ...and add lowercase aliases so route('apply.*') works everywhere
Route::get('/apply',  [PublicApplyController::class, 'create']);
Route::post('/apply', [PublicApplyController::class, 'store'])
    ->middleware('throttle:60,1');  // limit to 60 requests per minute

/*
|--------------------------------------------------------------------------
| Auth
|--------------------------------------------------------------------------
*/
Route::get('/login',  [AuthenticatedSessionController::class, 'create'])->name('login');
Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.attempt');
Route::match(['post','get'], '/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

/*
|--------------------------------------------------------------------------
| Admin (protected)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->as('admin.')->middleware(['auth','verified','admin'])->group(function () {

    // Dashboard
    // Route::get('/', [ApplicationAdminController::class, 'index'])->name('dashboard');
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Applications CRUD
    Route::get('/applications',                  [ApplicationAdminController::class, 'index'])->name('applications.index');
    Route::get('/applications/{application}',    [ApplicationAdminController::class, 'show'])->name('applications.show');
    Route::post('/applications',                 [ApplicationAdminController::class, 'store'])->name('applications.store');
    Route::patch('/applications/{application}',  [ApplicationAdminController::class, 'update'])->name('applications.update');
    Route::delete('/applications/{application}', [ApplicationAdminController::class, 'destroy'])->name('applications.destroy');

    // Applications: Approve / Deny (POST for SPA friendliness)
    Route::post('/applications/{application}/approved', [ApplicationAdminController::class, 'approve'])->name('applications.approve');
    Route::post('/applications/{application}/denied',   [ApplicationAdminController::class, 'deny'])->name('applications.deny');

    // Reservations
    Route::get('/reservations',  [ReservationAdminController::class, 'index'])->name('reservations.index');
    Route::post('/reservations', [ReservationAdminController::class, 'store'])->name('reservations.store');

    // Update reservation status (true PATCH) + POST fallback for method spoofing
    Route::patch('/reservations/{reservation}/status', [ReservationAdminController::class, 'updateStatus'])->name('reservations.status');
    Route::post ('/reservations/{reservation}/status', [ReservationAdminController::class, 'updateStatus']); // fallback

    Route::delete('/reservations/{reservation}', [ReservationAdminController::class, 'destroy'])->name('reservations.destroy');

    // Plots
    Route::get('/plots/create', fn () => Inertia::render('Admin/AddPlot'))->name('plots.create');
    Route::get('/plots',          [PlotAdminController::class, 'index'])->name('plots.index');
    Route::post('/plots/import',  [PlotAdminController::class, 'import'])->name('plots.import');
    Route::post('/plots',         [PlotAdminController::class, 'store'])->name('plots.store');
    Route::patch('/plots/{plot}', [PlotAdminController::class, 'update'])->name('plots.update');
    Route::delete('/plots/{plot}',[PlotAdminController::class, 'destroy'])->name('plots.destroy');

    Route::middleware(['auth:sanctum','verified','admin'])->group(function () {
    // You probably already have GET /api/plots somewhere for the map.
    Route::delete('/plots/{plot}', [PlotAdminController::class, 'destroy']);
});
    // Map
    Route::get('/map', fn () => Inertia::render('Admin/MapView'))->name('map');
    Route::get('/map-gl', [MapController::class, 'showGL'])->name('map.gl');

    // Announcements (Admin)
    Route::get('/announcements',  [AdminAC::class, 'index'])->name('announcements.index');
    Route::post('/announcements', [AdminAC::class, 'store'])->name('announcements.store');
    Route::patch ('/announcements/{announcement}',                [\App\Http\Controllers\Admin\AnnouncementController::class, 'update'])->name('announcements.update');
    Route::post  ('/announcements/{announcement}/toggle-publish', [\App\Http\Controllers\Admin\AnnouncementController::class, 'togglePublish'])->name('announcements.toggle-publish');
    Route::post  ('/announcements/{announcement}/toggle-pin',     [\App\Http\Controllers\Admin\AnnouncementController::class, 'togglePin'])->name('announcements.toggle-pin');
    Route::delete('/announcements/{announcement}', [AdminAC::class, 'destroy'])->name('announcements.destroy');
    // Interments (Admin)
    Route::get('/interments',                             [IntermentAdminController::class, 'index'])->name('interments.index');
    Route::post('/interments',                            [IntermentAdminController::class, 'store'])->name('interments.store');
    Route::patch('/interments/{interment}',               [IntermentAdminController::class, 'update'])->name('interments.update');
    Route::patch('/interments/{interment}/status',        [IntermentAdminController::class, 'updateStatus'])->name('interments.status');
    Route::post ('/interments/{interment}/status',        [IntermentAdminController::class, 'updateStatus']); // method-spoof fallback
    Route::delete('/interments/{interment}',              [IntermentAdminController::class, 'destroy'])->name('interments.destroy');

    Route::get('/applications/{application}/inspect', [\App\Http\Controllers\Admin\ApplicationAdminController::class, 'inspect'])
        ->name('applications.inspect');
    // Route::get('/applications', [ApplicationController::class, 'index'])->name('applications.index');
    // Route::get('/applications/{id}', [ApplicationController::class, 'show'])->name('applications.show');

    // // optional action endpoints if you wire them:
    // Route::post('/applications/{id}/approve', [ApplicationController::class, 'approve'])->name('applications.approve');
    // Route::post('/applications/{id}/deny',    [ApplicationController::class, 'deny'])->name('applications.deny');
    // Route::delete('/applications/{id}',       [ApplicationController::class, 'destroy'])->name('applications.destroy');
});

Route::get('/brochure', fn () => Inertia::render('Brochure', [
    'products' => [
        [
            'key' => 'mausoleum',
            'title' => 'Mausoleum',
            'summary' => 'Private family mausoleums with premium materials and serene placement.',
            'bullets' => ['Family-capacity', 'Custom design options', 'Prime locations'],
            'cta' => route('apply.create') . '?service_type=Mausoleum',
        ],
        [
            'key' => 'lawn',
            'title' => 'Lawn Lot',
            'summary' => 'Dignified single plots with uniform lawn-level markers.',
            'bullets' => ['Standard sizes', 'Orderly rows', 'Staff-assigned option'],
            'cta' => route('apply.create') . '?service_type=Lawn%20Lot',
        ],
        [
            'key' => 'vaults',
            'title' => 'Community Vaults',
            'summary' => 'Shared vault systems with secure and respectful arrangements.',
            'bullets' => ['Efficient', 'Secure', 'Community-managed'],
            'cta' => route('apply.create') . '?service_type=Community%20Vaults',
        ],
        [
            'key' => 'garden',
            'title' => 'Garden Lot',
            'summary' => 'Select garden plots with thoughtful landscaping and access.',
            'bullets' => ['Upgraded locations', 'Landscape proximity', 'Visitor-friendly'],
            'cta' => route('apply.create') . '?service_type=Garden%20Lot',
        ],
    ]
]))->name('brochure');
// For code that redirects to route('dashboard')
Route::get('/dashboard', fn () => redirect()->route('admin.dashboard'))->name('dashboard');

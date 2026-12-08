<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CarrierController;
use App\Http\Controllers\CurrencyFxController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExceptionController;
use App\Http\Controllers\FreightNewsController;
use App\Http\Controllers\LocationWeatherController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\TrackingController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - NadiaCargoTrace (Global Shipment Visibility Platform)
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return Auth::check() ? redirect()->route('dashboard') : redirect()->route('login');
});

Route::get('/home', function () {
    return redirect()->route('dashboard');
});

// Autentikasi Publik
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Halaman Terotentikasi Umum (Admin, Operator, Customer)
Route::middleware('auth')->group(function () {
    // 1. Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // 2. Shipments Directory
    Route::get('/shipments', [ShipmentController::class, 'index'])->name('shipments.index');
    Route::get('/shipments-export', [ReportController::class, 'exportCsv'])->name('shipments.export');
    Route::get('/shipments/{id}', [ShipmentController::class, 'show'])->name('shipments.show');

    // 3. Live Tracking
    Route::get('/tracking', [TrackingController::class, 'index'])->name('tracking.index');

    // 4. Exceptions Management
    Route::get('/exceptions', [ExceptionController::class, 'index'])->name('exceptions.index');

    // 5. Carriers Management
    Route::get('/carriers', [CarrierController::class, 'index'])->name('carriers.index');

    // 6. Reports & Export
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'exportCsv'])->name('reports.export');

    // In-App Notifications
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.markAllRead');

    // Global Intelligence Features (Currency FX, Location Weather, Freight News)
    Route::get('/currency-fx', [CurrencyFxController::class, 'index'])->name('currency-fx.index');
    Route::get('/currency-fx/rates', [CurrencyFxController::class, 'rates'])->name('currency-fx.rates');

    Route::get('/location-weather', [LocationWeatherController::class, 'index'])->name('location-weather.index');
    Route::get('/location-weather/search', [LocationWeatherController::class, 'search'])->name('location-weather.search');
    Route::get('/location-weather/forecast', [LocationWeatherController::class, 'forecast'])->name('location-weather.forecast');

    Route::get('/freight-news', [FreightNewsController::class, 'index'])->name('freight-news.index');
    Route::get('/freight-news/feed', [FreightNewsController::class, 'feed'])->name('freight-news.feed');

    // Rute Operasional Khusus (Admin & Operator)
    Route::middleware('role:admin,operator')->group(function () {
        Route::get('/shipments-create', [ShipmentController::class, 'create'])->name('shipments.create');
        Route::post('/shipments', [ShipmentController::class, 'store'])->name('shipments.store');
        Route::post('/shipments/{id}/tracking', [ShipmentController::class, 'addTrackingEvent'])->name('shipments.tracking.store');
        Route::patch('/exceptions/{id}/resolve', [ExceptionController::class, 'resolve'])->name('exceptions.resolve');
    });

    // 7. Audit Logs (Khusus Admin)
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index')->middleware('role:admin');
});

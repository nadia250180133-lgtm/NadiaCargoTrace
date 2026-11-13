<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - NadiaCargoTrace
|--------------------------------------------------------------------------
*/

// Redirect halaman depan langsung ke login / dashboard
Route::get('/', function () {
    return redirect()->route('login');
});

// Autentikasi Publik (Guest Only)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

// Logout (Hanya User Terotentikasi)
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Halaman Sementara Dashboard (Akan kita buat lengkap di Langkah 17)
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard.index');
    })->name('dashboard');

    Route::get('/shipments', function () {
        return "Halaman Shipments (Segera Hadir)";
    })->name('shipments.index');

    Route::get('/audit-logs', function () {
        return "Halaman Audit Logs (Segera Hadir)";
    })->name('audit-logs.index')->middleware('role:admin');
});
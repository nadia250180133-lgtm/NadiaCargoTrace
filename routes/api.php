<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ResourceApiController;
use App\Http\Controllers\Api\ShipmentApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| REST API Routes - NadiaCargoTrace (Slide 12 & 13)
|--------------------------------------------------------------------------
*/

// 1. Authentication Endpoints (Slide 12)
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// 2. Protected Endpoints (Bearer Token Sanctum Wajib Disertakan)
Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Shipments Core Endpoints (Slide 12)
    Route::get('/shipments', [ShipmentApiController::class, 'index']);
    Route::post('/shipments', [ShipmentApiController::class, 'store']);
    Route::get('/shipments/{id}', [ShipmentApiController::class, 'show']);
    Route::match(['put', 'patch'], '/shipments/{id}', [ShipmentApiController::class, 'update']);
    Route::delete('/shipments/{id}', [ShipmentApiController::class, 'destroy']);

    // Tracking Events Endpoints (Slide 12)
    Route::get('/shipments/{id}/tracking', [ShipmentApiController::class, 'tracking']);
    Route::post('/shipments/{id}/tracking', [ShipmentApiController::class, 'addTracking']);

    // Exceptions Endpoints (Slide 12)
    Route::get('/shipments/{id}/exceptions', [ShipmentApiController::class, 'exceptions']);
    Route::post('/shipments/{id}/exceptions', [ShipmentApiController::class, 'addException']);
    Route::patch('/exceptions/{id}', [ResourceApiController::class, 'resolveException']);

    // Related Resources (Carriers & Locations - Slide 12)
    Route::get('/carriers', [ResourceApiController::class, 'getCarriers']);
    Route::post('/carriers', [ResourceApiController::class, 'storeCarrier']);
    Route::get('/locations', [ResourceApiController::class, 'getLocations']);
    Route::post('/locations', [ResourceApiController::class, 'storeLocation']);
});
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\ShipmentException;
use App\Models\User;
use App\Services\ExceptionService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ResourceApiController extends Controller
{
    protected ExceptionService $exceptionService;

    public function __construct(ExceptionService $exceptionService)
    {
        $this->exceptionService = $exceptionService;
    }

    /**
     * GET /api/carriers - Daftar Master Carrier (Slide 12).
     */
    public function getCarriers(): JsonResponse
    {
        $carriers = Carrier::where('status', true)->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'message' => 'Data carrier berhasil diambil.',
            'data' => $carriers,
        ], 200);
    }

    /**
     * POST /api/carriers - Tambah Carrier Baru (Slide 12 - Khusus Admin).
     */
    public function storeCarrier(Request $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (!$user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak: Hanya Administrator yang berwenang menambahkan carrier.',
            ], 403);
        }

        try {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'code' => ['required', 'string', 'max:20', 'unique:carriers,code'],
                'phone' => ['nullable', 'string', 'max:50'],
                'email' => ['nullable', 'email', 'max:255'],
                'status' => ['nullable', 'boolean'],
            ]);

            $carrier = Carrier::create($validated);

            return response()->json([
                'success' => true,
                'message' => 'Carrier berhasil ditambahkan.',
                'data' => $carrier,
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal.',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    /**
     * GET /api/locations - Daftar Master Lokasi Pelabuhan (Slide 12).
     */
    public function getLocations(): JsonResponse
    {
        $locations = Location::orderBy('name')->get();

        return response()->json([
            'success' => true,
            'message' => 'Data lokasi pelabuhan berhasil diambil.',
            'data' => $locations,
        ], 200);
    }

    /**
     * POST /api/locations - Tambah Master Lokasi Baru (Slide 12 - Khusus Admin).
     */
    public function storeLocation(Request $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (!$user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak: Hanya Administrator yang berwenang menambahkan lokasi.',
            ], 403);
        }

        try {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'country' => ['required', 'string', 'max:100'],
                'city' => ['required', 'string', 'max:100'],
                'latitude' => ['nullable', 'numeric'],
                'longitude' => ['nullable', 'numeric'],
            ]);

            $location = Location::create($validated);

            return response()->json([
                'success' => true,
                'message' => 'Lokasi pelabuhan berhasil ditambahkan.',
                'data' => $location,
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal.',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    /**
     * PATCH /api/exceptions/{id} - Resolusi Masalah Gangguan Kargo (Slide 8 & 12).
     */
    public function resolveException(Request $request, $id): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if ($user->isCustomer()) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak: Customer tidak berwenang menyelesaikan exception.',
            ], 403);
        }

        $exception = ShipmentException::find($id);
        if (!$exception) {
            return response()->json([
                'success' => false,
                'message' => "Exception dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        try {
            $validated = $request->validate([
                'resolution_notes' => ['required', 'string', 'max:1000'],
            ]);

            $resolved = $this->exceptionService->updateStatus(
                $exception,
                'RESOLVED',
                $validated['resolution_notes'],
                $user
            );

            return response()->json([
                'success' => true,
                'message' => "Exception {$resolved->type} berhasil diselesaikan (RESOLVED).",
                'data' => $resolved,
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal.',
                'errors' => $e->errors(),
            ], 422);
        }
    }
}
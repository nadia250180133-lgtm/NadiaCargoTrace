<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Services\ExceptionService;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use DomainException;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ShipmentApiController extends Controller
{
    protected ShipmentService $shipmentService;
    protected TrackingService $trackingService;
    protected ExceptionService $exceptionService;

    public function __construct(
        ShipmentService $shipmentService,
        TrackingService $trackingService,
        ExceptionService $exceptionService
    ) {
        $this->shipmentService = $shipmentService;
        $this->trackingService = $trackingService;
        $this->exceptionService = $exceptionService;
    }

    /**
     * GET /api/shipments - Daftar Shipment dengan Filter, Search, dan Pagination (Slide 12).
     */
    public function index(Request $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $perPage = (int) $request->input('per_page', 10);
        $shipments = $this->shipmentService->getFilteredShipments($request->all(), $user, $perPage);

        return response()->json([
            'success' => true,
            'message' => 'Daftar pengiriman berhasil diambil.',
            'data' => $shipments->items(),
            'meta' => [
                'current_page' => $shipments->currentPage(),
                'last_page' => $shipments->lastPage(),
                'per_page' => $shipments->perPage(),
                'total' => $shipments->total(),
            ]
        ], 200);
    }

    /**
     * POST /api/shipments - Buat Kargo Baru (Slide 12 - Operator & Admin).
     */
    public function store(Request $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if ($user->isCustomer()) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak: Customer tidak berwenang membuat pengiriman baru.',
            ], 403);
        }

        try {
            $validated = $request->validate([
                'customer_id' => ['required', 'exists:users,id'],
                'carrier_id' => ['required', 'exists:carriers,id'],
                'origin_id' => ['required', 'exists:locations,id', 'different:destination_id'],
                'destination_id' => ['required', 'exists:locations,id'],
                'cargo_type' => ['required', 'string', 'max:255'],
                'weight' => ['required', 'numeric', 'min:1'],
                'volume' => ['required', 'numeric', 'min:0.1'],
                'expected_departure' => ['required', 'date'],
                'expected_arrival' => ['required', 'date', 'after:expected_departure'],
                'estimated_arrival' => ['nullable', 'date'],
                'items' => ['nullable', 'array'],
                'items.*.item_name' => ['required_with:items', 'string', 'max:255'],
                'items.*.quantity' => ['required_with:items', 'integer', 'min:1'],
                'items.*.weight' => ['required_with:items', 'numeric', 'min:0.1'],
                'items.*.hs_code' => ['nullable', 'string', 'max:50'],
            ]);

            $shipment = $this->shipmentService->createShipment($validated, $user);

            return response()->json([
                'success' => true,
                'message' => "Shipment {$shipment->shipment_number} berhasil dibuat.",
                'data' => $shipment->load(['customer', 'carrier', 'origin', 'destination', 'items']),
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal.',
                'errors' => $e->errors(),
            ], 422);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat pengiriman: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * GET /api/shipments/{id} - Detail Lengkap Shipment + Peta + Timeline (Slide 12).
     */
    public function show(Request $request, $id): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $shipment = Shipment::with([
            'customer', 'carrier', 'origin', 'destination', 'items', 'exceptions'
        ])->find($id);

        if (!$shipment) {
            return response()->json([
                'success' => false,
                'message' => "Shipment dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        if ($user->isCustomer() && $shipment->customer_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak: Anda tidak memiliki wewenang untuk memeriksa kargo ini.',
            ], 403);
        }

        $mapData = $this->trackingService->getMapData($shipment);
        $timeline = $this->trackingService->getTimeline($shipment);

        return response()->json([
            'success' => true,
            'message' => 'Detail pengiriman berhasil diambil.',
            'data' => [
                'shipment' => $shipment,
                'map_data' => $mapData,
                'timeline' => $timeline,
            ]
        ], 200);
    }

    /**
     * PUT/PATCH /api/shipments/{id} - Update Status Kargo dengan State Machine (Slide 6 & 12).
     */
    public function update(Request $request, $id): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if ($user->isCustomer()) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak: Customer tidak berwenang mengubah status kargo.',
            ], 403);
        }

        $shipment = Shipment::find($id);
        if (!$shipment) {
            return response()->json([
                'success' => false,
                'message' => "Shipment dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        $request->validate([
            'status' => ['required', 'string'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $updated = $this->shipmentService->updateStatus(
                $shipment,
                strtoupper($request->input('status')),
                $request->input('notes'),
                $user
            );

            return response()->json([
                'success' => true,
                'message' => "Status kargo berhasil diubah menjadi {$updated->current_status}.",
                'data' => $updated,
            ], 200);
        } catch (DomainException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * DELETE /api/shipments/{id} - Hapus Kargo (Slide 12 - Khusus Admin).
     */
    public function destroy(Request $request, $id): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (!$user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak: Hanya Administrator yang berwenang menghapus pengiriman.',
            ], 403);
        }

        $shipment = Shipment::find($id);
        if (!$shipment) {
            return response()->json([
                'success' => false,
                'message' => "Shipment dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        $shipmentNumber = $shipment->shipment_number;
        $shipment->delete();

        return response()->json([
            'success' => true,
            'message' => "Shipment {$shipmentNumber} berhasil dihapus dari sistem.",
        ], 200);
    }

    /**
     * GET /api/shipments/{id}/tracking - Ambil Timeline Perjalanan (Slide 12).
     */
    public function tracking(Request $request, $id): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $shipment = Shipment::find($id);
        if (!$shipment) {
            return response()->json([
                'success' => false,
                'message' => "Shipment dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        if ($user->isCustomer() && $shipment->customer_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak: Anda tidak memiliki wewenang untuk memeriksa kargo ini.',
            ], 403);
        }

        $timeline = $this->trackingService->getTimeline($shipment);

        return response()->json([
            'success' => true,
            'message' => 'Timeline tracking berhasil diambil.',
            'data' => $timeline,
        ], 200);
    }

    /**
     * POST /api/shipments/{id}/tracking - Tambah Event Tracking Baru (Slide 7 & 12).
     */
    public function addTracking(Request $request, $id): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if ($user->isCustomer()) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak: Customer tidak berwenang mencatat tracking event.',
            ], 403);
        }

        $shipment = Shipment::find($id);
        if (!$shipment) {
            return response()->json([
                'success' => false,
                'message' => "Shipment dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        try {
            $validated = $request->validate([
                'status' => ['required', 'string'],
                'location_name' => ['required', 'string', 'max:255'],
                'location_id' => ['nullable', 'exists:locations,id'],
                'latitude' => ['nullable', 'numeric'],
                'longitude' => ['nullable', 'numeric'],
                'occurred_at' => ['required', 'date'],
                'description' => ['required', 'string'],
                'is_exception' => ['nullable', 'boolean'],
            ]);

            $event = $this->trackingService->addEvent($shipment, $validated, $user);

            return response()->json([
                'success' => true,
                'message' => 'Tracking event berhasil dicatat.',
                'data' => $event,
            ], 201);
        } catch (DomainException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal.',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    /**
     * GET /api/shipments/{id}/exceptions - Ambil Daftar Gangguan Kargo (Slide 12).
     */
    public function exceptions(Request $request, $id): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $shipment = Shipment::find($id);
        if (!$shipment) {
            return response()->json([
                'success' => false,
                'message' => "Shipment dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        if ($user->isCustomer() && $shipment->customer_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak: Anda tidak memiliki wewenang untuk memeriksa kargo ini.',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'message' => 'Daftar exception berhasil diambil.',
            'data' => $shipment->exceptions()->with(['reporter', 'resolver'])->get(),
        ], 200);
    }

    /**
     * POST /api/shipments/{id}/exceptions - Laporkan Exception Baru (Slide 8 & 12).
     */
    public function addException(Request $request, $id): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if ($user->isCustomer()) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak: Customer tidak berwenang mencatat exception.',
            ], 403);
        }

        $shipment = Shipment::find($id);
        if (!$shipment) {
            return response()->json([
                'success' => false,
                'message' => "Shipment dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        try {
            $validated = $request->validate([
                'type' => ['required', 'string'],
                'severity' => ['required', 'in:LOW,MEDIUM,HIGH'],
                'description' => ['required', 'string'],
                'detected_at' => ['nullable', 'date'],
                'location_name' => ['nullable', 'string'],
                'latitude' => ['nullable', 'numeric'],
                'longitude' => ['nullable', 'numeric'],
            ]);

            $exception = $this->exceptionService->reportException($shipment, $validated, $user);

            return response()->json([
                'success' => true,
                'message' => "Exception {$exception->type} berhasil dilaporkan.",
                'data' => $exception,
            ], 201);
        } catch (DomainException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal.',
                'errors' => $e->errors(),
            ], 422);
        }
    }
}
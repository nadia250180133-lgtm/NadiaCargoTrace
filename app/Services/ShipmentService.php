<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ShipmentService
{
    /**
     * Peta Transisi Status yang Sah (Finite State Machine).
     * Slide 6: Status dikendalikan oleh business rules.
     */
    public const ALLOWED_TRANSITIONS = [
        'CREATED' => ['BOOKED', 'CANCELLED'],
        'BOOKED' => ['PICKED_UP', 'CANCELLED'],
        'PICKED_UP' => ['IN_TRANSIT'],
        'IN_TRANSIT' => ['DELIVERED', 'CUSTOMS_HOLD'],
        'CUSTOMS_HOLD' => ['IN_TRANSIT'],
        'DELIVERED' => [], // Status TERMINAL: tidak boleh berpindah lagi
        'CANCELLED' => [], // Status TERMINAL
    ];

    protected EtaService $etaService;

    public function __construct(EtaService $etaService)
    {
        $this->etaService = $etaService;
    }

    /**
     * Memvalidasi apakah perpindahan status dari status saat ini ke status tujuan diperbolehkan.
     */
    public function isValidTransition(string $currentStatus, string $newStatus): bool
    {
        if ($currentStatus === $newStatus) {
            return true;
        }

        $allowed = self::ALLOWED_TRANSITIONS[$currentStatus] ?? [];

        return in_array($newStatus, $allowed, true);
    }

    /**
     * Mengubah status shipment dengan validasi ketat State Machine di backend.
     *
     * @throws \DomainException Jika transisi status ilegal
     */
    public function updateStatus(Shipment $shipment, string $newStatus, ?string $notes = null, ?User $actor = null): Shipment
    {
        $currentStatus = $shipment->current_status;

        // 1. Validasi Transisi Status (Slide 6)
        if (!$this->isValidTransition($currentStatus, $newStatus)) {
            throw new DomainException("Transisi status tidak valid: Tidak diperbolehkan berpindah dari status '{$currentStatus}' ke '{$newStatus}'.");
        }

        if ($currentStatus === $newStatus) {
            return $shipment;
        }

        $shipment->current_status = $newStatus;
        $shipment->save();

        // 2. Catat ke Audit Log
        AuditLog::create([
            'user_id' => $actor ? $actor->id : null,
            'action' => 'UPDATE_STATUS',
            'entity_type' => 'Shipment',
            'entity_id' => $shipment->id,
            'description' => "Shipment {$shipment->shipment_number} status updated from {$currentStatus} to {$newStatus}. " . ($notes ?? ''),
            'old_values' => ['current_status' => $currentStatus],
            'new_values' => ['current_status' => $newStatus],
            'ip_address' => request()->ip() ?? '127.0.0.1',
        ]);

        // 3. Jika status berubah menjadi DELIVERED, kirimkan notifikasi ke Customer
        if ($newStatus === 'DELIVERED') {
            Notification::create([
                'user_id' => $shipment->customer_id,
                'shipment_id' => $shipment->id,
                'title' => "Shipment Delivered: {$shipment->shipment_number}",
                'message' => "Congratulations! Your shipment has arrived safely at destination.",
                'type' => 'DELIVERY',
                'is_read' => false,
            ]);
        }

        return $shipment;
    }

    /**
     * Membuat shipment baru lengkap dengan nomor unik dan perhitungan awal ETA.
     */
    public function createShipment(array $data, ?User $actor = null): Shipment
    {
        return DB::transaction(function () use ($data, $actor) {
            // Generate nomor pengiriman unik jika belum ada
            if (empty($data['shipment_number'])) {
                $data['shipment_number'] = $this->generateShipmentNumber();
            }

            // Hitung delay awal deterministik
            $delayAnalysis = $this->etaService->calculateDelay(
                $data['expected_arrival'],
                $data['estimated_arrival'] ?? $data['expected_arrival']
            );

            $data['delay_status'] = $delayAnalysis['delay_status'];
            $data['delay_duration_hours'] = $delayAnalysis['delay_hours'];
            $data['current_status'] = 'CREATED';

            // Simpan Shipment
            $shipment = Shipment::create($data);

            // Simpan Shipment Items jika disertakan
            if (!empty($data['items']) && is_array($data['items'])) {
                foreach ($data['items'] as $item) {
                    $item['shipment_id'] = $shipment->id;
                    ShipmentItem::create($item);
                }
            }

            // Catat Event Pertama (CREATED) di origin
            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'created_by' => $actor ? $actor->id : $shipment->customer_id,
                'status' => 'CREATED',
                'occurred_at' => Carbon::now(),
                'location_id' => $shipment->origin_id,
                'location_name' => $shipment->origin ? $shipment->origin->name : 'Origin Port',
                'latitude' => $shipment->origin ? $shipment->origin->latitude : null,
                'longitude' => $shipment->origin ? $shipment->origin->longitude : null,
                'description' => 'Shipment booking created in NadiaCargoTrace system.',
                'is_exception' => false,
            ]);

            // Catat ke Audit Log
            AuditLog::create([
                'user_id' => $actor ? $actor->id : null,
                'action' => 'CREATE_SHIPMENT',
                'entity_type' => 'Shipment',
                'entity_id' => $shipment->id,
                'description' => "Shipment {$shipment->shipment_number} created.",
                'new_values' => $shipment->toArray(),
                'ip_address' => request()->ip() ?? '127.0.0.1',
            ]);

            return $shipment;
        });
    }

    /**
     * Query Engine: Search, Filter, Sorting, RBAC Customer Scope, dan Server-Side Pagination (Slide 10).
     */
    public function getFilteredShipments(array $filters = [], ?User $user = null, int $perPage = 10): LengthAwarePaginator
    {
        $query = Shipment::with(['customer', 'carrier', 'origin', 'destination', 'latestTrackingEvent']);

        // 1. RBAC Enforcing (Slide 5 & 13): Customer HANYA boleh melihat shipment miliknya
        if ($user && $user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        // 2. Search berdasarkan nomor pengiriman atau kargo
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $q) use ($search) {
                $q->where('shipment_number', 'LIKE', "%{$search}%")
                  ->orWhere('cargo_type', 'LIKE', "%{$search}%");
            });
        }

        // 3. Filter Status
        if (!empty($filters['status'])) {
            $query->where('current_status', $filters['status']);
        }

        // 4. Filter Carrier
        if (!empty($filters['carrier_id'])) {
            $query->where('carrier_id', $filters['carrier_id']);
        }

        // 5. Filter Origin & Destination
        if (!empty($filters['origin_id'])) {
            $query->where('origin_id', $filters['origin_id']);
        }
        if (!empty($filters['destination_id'])) {
            $query->where('destination_id', $filters['destination_id']);
        }

        // 6. Filter Delay Status (ON_TIME / DELAYED)
        if (!empty($filters['delay_status'])) {
            $query->where('delay_status', $filters['delay_status']);
        }

        // 7. Safe Sorting
        $allowedSorts = ['created_at', 'expected_arrival', 'estimated_arrival', 'shipment_number', 'weight'];
        $sortBy = in_array($filters['sort_by'] ?? '', $allowedSorts, true) ? $filters['sort_by'] : 'created_at';
        $sortDirection = strtolower($filters['sort_dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $query->orderBy($sortBy, $sortDirection);

        // 8. Server-Side Pagination dengan penambahan filter parameter query
        /** @var \Illuminate\Pagination\LengthAwarePaginator $paginator */
        $paginator = $query->paginate($perPage);
        $paginator->appends($filters);

        return $paginator;
    }

    /**
     * Helper membuat format nomor pengiriman: NCT-YYYYMM-XXXX
     */
    protected function generateShipmentNumber(): string
    {
        $yearMonth = Carbon::now()->format('Ym');
        $random = strtoupper(substr(uniqid(), -4));

        return "NCT-{$yearMonth}-{$random}";
    }
}
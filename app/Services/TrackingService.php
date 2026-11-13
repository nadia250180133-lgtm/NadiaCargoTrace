<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class TrackingService
{
    protected ShipmentService $shipmentService;

    public function __construct(ShipmentService $shipmentService)
    {
        $this->shipmentService = $shipmentService;
    }

    /**
     * Menambahkan tracking event baru dengan validasi kronologis (Slide 7).
     *
     * @throws \DomainException Jika urutan waktu mundur dari event sebelumnya
     */
    public function addEvent(Shipment $shipment, array $data, User $actor): TrackingEvent
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $occurredAt = Carbon::parse($data['occurred_at'] ?? Carbon::now());

            // 1. Validasi Urutan Waktu: Tidak boleh lebih mundur dari event terakhir
            $latestEvent = $shipment->latestTrackingEvent;
            if ($latestEvent && $occurredAt->lt($latestEvent->occurred_at)) {
                throw new DomainException("Waktu kejadian ({$occurredAt->toDateTimeString()}) tidak boleh lebih awal dari event terakhir ({$latestEvent->occurred_at->toDateTimeString()}).");
            }

            // 2. Buat Tracking Event Baru
            $event = TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'created_by' => $actor->id,
                'status' => $data['status'],
                'occurred_at' => $occurredAt,
                'location_id' => $data['location_id'] ?? null,
                'location_name' => $data['location_name'],
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'description' => $data['description'],
                'is_exception' => (bool) ($data['is_exception'] ?? false),
            ]);

            // 3. Sinkronisasi status shipment jika event merupakan status lifecycle yang valid
            $newStatus = $data['status'];
            if (in_array($newStatus, ['BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'], true)) {
                if ($this->shipmentService->isValidTransition($shipment->current_status, $newStatus)) {
                    $this->shipmentService->updateStatus($shipment, $newStatus, "Triggered by tracking event: {$event->location_name}", $actor);
                }
            }

            // 4. Catat ke Audit Log
            AuditLog::create([
                'user_id' => $actor->id,
                'action' => 'ADD_TRACKING_EVENT',
                'entity_type' => 'TrackingEvent',
                'entity_id' => $event->id,
                'description' => "Tracking event '{$event->status}' added for shipment {$shipment->shipment_number} at {$event->location_name}.",
                'new_values' => $event->toArray(),
                'ip_address' => request()->ip() ?? '127.0.0.1',
            ]);

            // 5. Kirim Notifikasi ke Customer jika event merupakan EXCEPTION atau DELIVERED
            if ($event->is_exception) {
                Notification::create([
                    'user_id' => $shipment->customer_id,
                    'shipment_id' => $shipment->id,
                    'title' => "Tracking Alert: {$shipment->shipment_number}",
                    'message' => "Incident reported at {$event->location_name}: {$event->description}",
                    'type' => 'EXCEPTION',
                    'is_read' => false,
                ]);
            }

            return $event;
        });
    }

    /**
     * Mengambil riwayat perjalanan terurut secara kronologis untuk tampilan Timeline.
     */
    public function getTimeline(Shipment $shipment): Collection
    {
        return $shipment->trackingEvents()
            ->with(['location', 'creator'])
            ->orderBy('occurred_at', 'asc')
            ->get();
    }

    /**
     * Memformat koordinat origin, destination, dan tracking points untuk Leaflet.js (Slide 9).
     */
    public function getMapData(Shipment $shipment): array
    {
        $timeline = $this->getTimeline($shipment);

        // Titik asal (Origin)
        $origin = [
            'name' => $shipment->origin->name,
            'city' => $shipment->origin->city,
            'country' => $shipment->origin->country,
            'lat' => $shipment->origin->latitude,
            'lng' => $shipment->origin->longitude,
            'type' => 'ORIGIN',
        ];

        // Titik tujuan (Destination)
        $destination = [
            'name' => $shipment->destination->name,
            'city' => $shipment->destination->city,
            'country' => $shipment->destination->country,
            'lat' => $shipment->destination->latitude,
            'lng' => $shipment->destination->longitude,
            'type' => 'DESTINATION',
        ];

        // Titik-titik singgah tracking di perjalanan yang memiliki koordinat
        $waypoints = [];
        foreach ($timeline as $event) {
            if ($event->latitude !== null && $event->longitude !== null) {
                $waypoints[] = [
                    'id' => $event->id,
                    'status' => $event->status,
                    'location_name' => $event->location_name,
                    'occurred_at' => $event->occurred_at->format('d M Y H:i'),
                    'description' => $event->description,
                    'is_exception' => $event->is_exception,
                    'lat' => $event->latitude,
                    'lng' => $event->longitude,
                    'type' => $event->is_exception ? 'EXCEPTION_WAYPOINT' : 'WAYPOINT',
                ];
            }
        }

        // Tentukan posisi terkini (Latest Waypoint atau Origin jika belum ada waypoint)
        $currentPosition = !empty($waypoints) ? end($waypoints) : $origin;

        return [
            'shipment_number' => $shipment->shipment_number,
            'current_status' => $shipment->current_status,
            'origin' => $origin,
            'destination' => $destination,
            'waypoints' => $waypoints,
            'current_position' => $currentPosition,
        ];
    }
}
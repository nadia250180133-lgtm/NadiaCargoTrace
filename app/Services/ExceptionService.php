<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;

class ExceptionService
{
    /**
     * Jenis-jenis Exception yang sah sesuai standar industri & Slide 8.
     */
    public const VALID_TYPES = [
        'CUSTOMS_HOLD',         // Penahanan Bea Cukai (Skenario Utama)
        'WEATHER_DELAY',        // Badai / Cuaca Ekstrem
        'PORT_CONGESTION',      // Antrean Kapal di Pelabuhan
        'DAMAGED',              // Kerusakan Fisik Muatan
        'MISROUTED',            // Salah Rute Transit
        'DOCUMENTATION_ISSUE',  // Masalah Dokumen Bill of Lading
    ];

    public const VALID_SEVERITIES = ['LOW', 'MEDIUM', 'HIGH'];
    public const VALID_STATUSES = ['OPEN', 'INVESTIGATING', 'RESOLVED'];

    protected ShipmentService $shipmentService;

    public function __construct(ShipmentService $shipmentService)
    {
        $this->shipmentService = $shipmentService;
    }

    /**
     * Melaporkan insiden/exception baru pada shipment (Slide 8).
     */
    public function reportException(Shipment $shipment, array $data, User $reporter): ShipmentException
    {
        return DB::transaction(function () use ($shipment, $data, $reporter) {
            $type = strtoupper($data['type']);
            $severity = strtoupper($data['severity'] ?? 'MEDIUM');

            if (!in_array($type, self::VALID_TYPES, true)) {
                throw new DomainException("Tipe exception '{$type}' tidak valid.");
            }

            if (!in_array($severity, self::VALID_SEVERITIES, true)) {
                throw new DomainException("Severity '{$severity}' tidak valid.");
            }

            $detectedAt = Carbon::parse($data['detected_at'] ?? Carbon::now());

            // 1. Simpan Data Exception
            $exception = ShipmentException::create([
                'shipment_id' => $shipment->id,
                'reported_by' => $reporter->id,
                'type' => $type,
                'severity' => $severity,
                'status' => 'OPEN',
                'description' => $data['description'],
                'detected_at' => $detectedAt,
            ]);

            // 2. Otomatis tambahkan Tracking Event penanda insiden di rute perjalanan
            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'created_by' => $reporter->id,
                'status' => $type,
                'occurred_at' => $detectedAt,
                'location_id' => $data['location_id'] ?? null,
                'location_name' => $data['location_name'] ?? 'Transit Area',
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'description' => "[EXCEPTION REPORTED] {$type}: {$data['description']}",
                'is_exception' => true,
            ]);

            // 3. Jika insiden adalah CUSTOMS_HOLD dan kargo sedang IN_TRANSIT, ubah status ke CUSTOMS_HOLD
            if ($type === 'CUSTOMS_HOLD' && $shipment->current_status === 'IN_TRANSIT') {
                $this->shipmentService->updateStatus($shipment, 'CUSTOMS_HOLD', "Cargo placed on customs hold", $reporter);
            }

            // 4. Catat ke Audit Log
            AuditLog::create([
                'user_id' => $reporter->id,
                'action' => 'REPORT_EXCEPTION',
                'entity_type' => 'ShipmentException',
                'entity_id' => $exception->id,
                'description' => "Exception {$type} (Severity: {$severity}) opened for shipment {$shipment->shipment_number}.",
                'new_values' => $exception->toArray(),
                'ip_address' => request()->ip() ?? '127.0.0.1',
            ]);

            // 5. Notifikasi ke Customer
            Notification::create([
                'user_id' => $shipment->customer_id,
                'shipment_id' => $shipment->id,
                'title' => "Incident Alert: {$type} on {$shipment->shipment_number}",
                'message' => "An operational issue ({$type}) was detected. Severity: {$severity}. Team is handling it.",
                'type' => 'EXCEPTION',
                'is_read' => false,
            ]);

            return $exception;
        });
    }

    /**
     * Memperbarui status penanganan kendala (OPEN -> INVESTIGATING -> RESOLVED).
     */
    public function updateStatus(ShipmentException $exception, string $newStatus, ?string $resolutionNotes = null, ?User $actor = null): ShipmentException
    {
        $newStatus = strtoupper($newStatus);

        if (!in_array($newStatus, self::VALID_STATUSES, true)) {
            throw new DomainException("Status exception '{$newStatus}' tidak valid.");
        }

        $oldStatus = $exception->status;
        $exception->status = $newStatus;

        // Jika kendala dinyatakan RESOLVED (Selesai ditangani)
        if ($newStatus === 'RESOLVED') {
            $exception->resolved_at = Carbon::now();
            $exception->resolved_by = $actor ? $actor->id : null;
            $exception->resolution_notes = $resolutionNotes ?? 'Issue successfully resolved.';

            // Jika status pengiriman sebelumnya tertahan di CUSTOMS_HOLD, kembalikan ke IN_TRANSIT
            $shipment = $exception->shipment;
            if ($shipment->current_status === 'CUSTOMS_HOLD') {
                $this->shipmentService->updateStatus($shipment, 'IN_TRANSIT', "Customs hold resolved: {$exception->resolution_notes}", $actor);
            }

            // Notifikasi kabar baik ke Customer
            Notification::create([
                'user_id' => $shipment->customer_id,
                'shipment_id' => $shipment->id,
                'title' => "Issue Resolved: {$shipment->shipment_number}",
                'message' => "The {$exception->type} issue has been cleared. Shipment is moving again.",
                'type' => 'STATUS_UPDATE',
                'is_read' => false,
            ]);
        }

        $exception->save();

        // Catat Audit Log
        AuditLog::create([
            'user_id' => $actor ? $actor->id : null,
            'action' => 'UPDATE_EXCEPTION_STATUS',
            'entity_type' => 'ShipmentException',
            'entity_id' => $exception->id,
            'description' => "Exception #{$exception->id} status updated from {$oldStatus} to {$newStatus}.",
            'old_values' => ['status' => $oldStatus],
            'new_values' => [
                'status' => $newStatus,
                'resolved_at' => $exception->resolved_at ? $exception->resolved_at->toIso8601String() : null,
                'resolution_notes' => $exception->resolution_notes,
            ],
            'ip_address' => request()->ip() ?? '127.0.0.1',
        ]);

        return $exception;
    }

    /**
     * Hitung durasi penyelesaian gangguan dalam satuan Jam (KPI Slide 23).
     */
    public function getResolutionDurationHours(ShipmentException $exception): ?int
    {
        if (!$exception->resolved_at) {
            return null; // Masih berlangsung (belum selesai)
        }

        return (int) $exception->detected_at->diffInHours($exception->resolved_at);
    }

    /**
     * Rekapitulasi metrik untuk Dashboard Operasional (Slide 10 & 23).
     */
    public function getDashboardMetrics(): array
    {
        $openCount = ShipmentException::whereIn('status', ['OPEN', 'INVESTIGATING'])->count();
        $byType = ShipmentException::select('type', DB::raw('count(*) as total'))
            ->groupBy('type')
            ->pluck('total', 'type')
            ->toArray();

        $bySeverity = ShipmentException::select('severity', DB::raw('count(*) as total'))
            ->groupBy('severity')
            ->pluck('total', 'severity')
            ->toArray();

        return [
            'open_exceptions_count' => $openCount,
            'exceptions_by_type' => $byType,
            'exceptions_by_severity' => $bySeverity,
        ];
    }
}
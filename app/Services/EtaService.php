<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\User;
use Carbon\Carbon;

class EtaService
{
    /**
     * Hitung selisih keterlambatan secara deterministik antara Expected Arrival dan Estimated Arrival.
     *
     * @param  \Carbon\Carbon|string  $expectedArrival
     * @param  \Carbon\Carbon|string  $estimatedArrival
     * @return array{is_delayed: bool, delay_hours: int, severity: string, delay_status: string}
     */
    public function calculateDelay($expectedArrival, $estimatedArrival): array
    {
        $expected = Carbon::parse($expectedArrival);
        $estimated = Carbon::parse($estimatedArrival);

        // Jika ETA lebih besar dari Expected Arrival => Terjadi Keterlambatan
        if ($estimated->gt($expected)) {
            $delayHours = (int) $expected->diffInHours($estimated);
            $severity = $this->determineSeverity($delayHours);

            return [
                'is_delayed' => true,
                'delay_hours' => $delayHours,
                'severity' => $severity,
                'delay_status' => 'DELAYED',
            ];
        }

        // Tepat waktu / Lebih awal
        return [
            'is_delayed' => false,
            'delay_hours' => 0,
            'severity' => 'NONE',
            'delay_status' => 'ON_TIME',
        ];
    }

    /**
     * Menentukan tingkat keparahan (Severity) berdasarkan batas threshold konfigurasi (Slide 8 & 23).
     */
    public function determineSeverity(int $delayHours): string
    {
        if ($delayHours <= 0) {
            return 'NONE';
        }

        $lowLimit = config('cargotrace.delay_thresholds.low', 6);
        $mediumLimit = config('cargotrace.delay_thresholds.medium', 24);

        if ($delayHours <= $lowLimit) {
            return 'LOW'; // 0 - 6 jam
        }

        if ($delayHours <= $mediumLimit) {
            return 'MEDIUM'; // > 6 - 24 jam
        }

        return 'HIGH'; // > 24 jam
    }

    /**
     * Evaluasi ulang status keterlambatan sebuah shipment dan simpan ke database.
     */
    public function evaluateShipment(Shipment $shipment): Shipment
    {
        $result = $this->calculateDelay($shipment->expected_arrival, $shipment->estimated_arrival);

        $shipment->delay_status = $result['delay_status'];
        $shipment->delay_duration_hours = $result['delay_hours'];
        $shipment->save();

        return $shipment;
    }

    /**
     * Perbarui nilai ETA shipment, evaluasi delay, dan picu notifikasi serta audit log otomatis.
     */
    public function updateEta(Shipment $shipment, $newEta, ?string $reason = null, ?User $actor = null): Shipment
    {
        $oldEta = $shipment->estimated_arrival;
        $parsedNewEta = Carbon::parse($newEta);

        $shipment->estimated_arrival = $parsedNewEta;
        $this->evaluateShipment($shipment);

        // Catat ke Audit Log jika ada aktor
        AuditLog::create([
            'user_id' => $actor ? $actor->id : null,
            'action' => 'UPDATE_ETA',
            'entity_type' => 'Shipment',
            'entity_id' => $shipment->id,
            'description' => "ETA updated for shipment {$shipment->shipment_number}. Reason: " . ($reason ?? 'Route schedule adjustment'),
            'old_values' => ['estimated_arrival' => $oldEta ? $oldEta->toIso8601String() : null],
            'new_values' => [
                'estimated_arrival' => $parsedNewEta->toIso8601String(),
                'delay_status' => $shipment->delay_status,
                'delay_duration_hours' => $shipment->delay_duration_hours,
            ],
            'ip_address' => request()->ip() ?? '127.0.0.1',
        ]);

        // Jika terdeteksi DELAY, kirimkan In-App Notification ke Customer
        if ($shipment->delay_status === 'DELAYED') {
            Notification::create([
                'user_id' => $shipment->customer_id,
                'shipment_id' => $shipment->id,
                'title' => "Shipment Delayed: {$shipment->shipment_number}",
                'message' => "Estimated arrival has been adjusted to {$parsedNewEta->format('d M Y H:i')} (+{$shipment->delay_duration_hours}h delay). Reason: " . ($reason ?? 'Operational delay'),
                'type' => 'DELAY',
                'is_read' => false,
            ]);
        }

        return $shipment;
    }
}
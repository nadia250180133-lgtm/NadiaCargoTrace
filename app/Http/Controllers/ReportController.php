<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Models\Shipment;
use App\Models\ShipmentException;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /**
     * Tampilkan Halaman Laporan & Analitik Pengiriman.
     */
    public function index(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $query = Shipment::with(['carrier', 'customer', 'origin', 'destination']);

        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        $totalConsignments = (clone $query)->count();
        $totalWeightKg = (clone $query)->sum('weight');
        $totalVolumeCbm = (clone $query)->sum('volume');
        $onTimeCount = (clone $query)->where('delay_status', 'ON_TIME')->count();
        $onTimePercentage = $totalConsignments > 0 ? round(($onTimeCount / $totalConsignments) * 100, 1) : 100;

        // Distribusi Status
        $statusCounts = (clone $query)
            ->select('current_status', DB::raw('count(*) as count'))
            ->groupBy('current_status')
            ->pluck('count', 'current_status')
            ->toArray();

        // Rekapitulasi per Carrier
        $carriers = Carrier::all();
        $carrierSummary = [];
        foreach ($carriers as $c) {
            $cQuery = (clone $query)->where('carrier_id', $c->id);
            $cTotal = (clone $cQuery)->count();
            if ($cTotal > 0) {
                $cDelayed = (clone $cQuery)->where('delay_status', 'DELAYED')->count();
                $cDelivered = (clone $cQuery)->where('current_status', 'DELIVERED')->count();
                $carrierSummary[] = [
                    'name' => $c->name,
                    'code' => $c->code,
                    'total' => $cTotal,
                    'delivered' => $cDelivered,
                    'delayed' => $cDelayed,
                    'otp' => round((($cTotal - $cDelayed) / $cTotal) * 100, 1),
                ];
            }
        }

        return view('reports.index', [
            'totalConsignments' => $totalConsignments,
            'totalWeightKg' => $totalWeightKg,
            'totalVolumeCbm' => $totalVolumeCbm,
            'onTimePercentage' => $onTimePercentage,
            'statusCounts' => $statusCounts,
            'carrierSummary' => $carrierSummary,
        ]);
    }

    /**
     * Unduh Laporan Kargo dalam Format CSV.
     */
    public function exportCsv(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $query = Shipment::with(['customer', 'carrier', 'origin', 'destination'])->latest();

        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        $shipments = $query->get();
        $filename = 'cargotrace_export_' . Carbon::now()->format('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($shipments) {
            $handle = fopen('php://output', 'w');
            // Menulis BOM agar UTF-8 terbaca dengan benar di Excel
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                'Shipment Number',
                'Customer',
                'Carrier Code',
                'Carrier Name',
                'Origin Port',
                'Destination Port',
                'Cargo Type',
                'Weight (kg)',
                'Volume (cbm)',
                'Expected Departure',
                'Expected Arrival',
                'Estimated Arrival',
                'Status',
                'Delay Status',
                'Delay Hours',
            ]);

            foreach ($shipments as $s) {
                fputcsv($handle, [
                    $s->shipment_number,
                    $s->customer ? $s->customer->name : 'N/A',
                    $s->carrier ? $s->carrier->code : '',
                    $s->carrier ? $s->carrier->name : '',
                    $s->origin ? ($s->origin->name . ', ' . $s->origin->city) : '',
                    $s->destination ? ($s->destination->name . ', ' . $s->destination->city) : '',
                    $s->cargo_type,
                    $s->weight,
                    $s->volume,
                    $s->expected_departure ? $s->expected_departure->format('Y-m-d H:i') : '',
                    $s->expected_arrival ? $s->expected_arrival->format('Y-m-d H:i') : '',
                    $s->estimated_arrival ? $s->estimated_arrival->format('Y-m-d H:i') : '',
                    $s->current_status,
                    $s->delay_status,
                    $s->delay_duration_hours,
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
}

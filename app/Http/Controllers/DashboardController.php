<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Services\ExceptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    protected ExceptionService $exceptionService;

    public function __construct(ExceptionService $exceptionService)
    {
        $this->exceptionService = $exceptionService;
    }

    /**
     * Menampilkan Dashboard Utama dengan agregasi metrik riil dari database.
     */
    public function index(Request $request)
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        // 1. Base Query dengan pembatasan Role (Customer hanya melihat miliknya)
        $shipmentsQuery = Shipment::query();
        $exceptionsQuery = ShipmentException::query();

        if ($user && $user->isCustomer()) {
            $shipmentsQuery->where('customer_id', $user->id);
            $exceptionsQuery->whereHas('shipment', function ($q) use ($user) {
                $q->where('customer_id', $user->id);
            });
        }

        // 2. 5 METRIK KPI UTAMA (Baris 1)
        $totalShipments = (clone $shipmentsQuery)->count();
        $inTransitCount = (clone $shipmentsQuery)->where('current_status', 'IN_TRANSIT')->count();
        $deliveredCount = (clone $shipmentsQuery)->where('current_status', 'DELIVERED')->count();
        $delayedCount   = (clone $shipmentsQuery)->where('delay_status', 'DELAYED')->count();
        $openExceptionsCount = (clone $exceptionsQuery)->whereIn('status', ['OPEN', 'INVESTIGATING'])->count();

        // 3. BARIS 2 - WIDGET KIRI: "Shipments by Status" (Bar Chart)
        $statusBarData = [
            'In Transit'      => $inTransitCount,
            'Delivered'       => $deliveredCount,
            'Delayed'         => $delayedCount,
            'Open Exceptions' => $openExceptionsCount,
        ];

        // 4. BARIS 2 - WIDGET TENGAH: "Delay Rate by Carrier" (Doughnut Chart)
        // Hitung persentase keterlambatan per ekspedisi
        $carriers = Carrier::where('status', true)->get();
        $carrierStats = [];
        $carrierLabels = [];
        $carrierRates = [];
        $carrierColors = ['#3B82F6', '#06B6D4', '#10B981', '#F59E0B', '#8B5CF6'];

        foreach ($carriers as $carrier) {
            $cShipmentQuery = (clone $shipmentsQuery)->where('carrier_id', $carrier->id);
            $cTotal = (clone $cShipmentQuery)->count();
            $cDelayed = (clone $cShipmentQuery)->where('delay_status', 'DELAYED')->count();
            $cRate = $cTotal > 0 ? round(($cDelayed / $cTotal) * 100, 1) : 0;

            if ($cTotal > 0) {
                $carrierStats[] = [
                    'name' => $carrier->name,
                    'code' => $carrier->code,
                    'total' => $cTotal,
                    'delayed' => $cDelayed,
                    'rate' => $cRate,
                ];
                $carrierLabels[] = $carrier->name;
                $carrierRates[] = $cRate;
            }
        }

        $averageDelayRate = $totalShipments > 0 ? round(($delayedCount / $totalShipments) * 100, 1) : 0;

        // 5. BARIS 2 - WIDGET KANAN: "Shipment Map" (Leaflet.js & OpenStreetMap)
        // Ambil kargo aktif beserta titik lokasi dan garis rute (polyline A -> B -> C)
        $activeShipments = (clone $shipmentsQuery)
            ->with(['origin', 'destination', 'latestTrackingEvent', 'trackingEvents', 'carrier', 'customer'])
            ->whereIn('current_status', ['PICKED_UP', 'IN_TRANSIT', 'CUSTOMS_HOLD'])
            ->get();

        $mapPoints = [];
        foreach ($activeShipments as $s) {
            $latest = $s->latestTrackingEvent;
            $lat = $latest && $latest->latitude ? $latest->latitude : ($s->origin ? $s->origin->latitude : null);
            $lng = $latest && $latest->longitude ? $latest->longitude : ($s->origin ? $s->origin->longitude : null);
            $locationName = $latest ? $latest->location_name : ($s->origin ? $s->origin->name : 'En Route');

            // Susun koordinat polyline rute berurutan (Origin -> Checkpoints -> Destination)
            $routeCoords = [];
            if ($s->origin && $s->origin->latitude && $s->origin->longitude) {
                $routeCoords[] = [(float) $s->origin->latitude, (float) $s->origin->longitude];
            }
            foreach ($s->trackingEvents as $te) {
                if ($te->latitude && $te->longitude) {
                    $routeCoords[] = [(float) $te->latitude, (float) $te->longitude];
                }
            }
            if ($s->destination && $s->destination->latitude && $s->destination->longitude) {
                $routeCoords[] = [(float) $s->destination->latitude, (float) $s->destination->longitude];
            }

            if ($lat && $lng) {
                $mapPoints[] = [
                    'id' => $s->id,
                    'shipment_number' => $s->shipment_number,
                    'cargo' => $s->cargo_type,
                    'customer' => $s->customer ? $s->customer->name : 'N/A',
                    'carrier' => $s->carrier ? $s->carrier->name : 'N/A',
                    'status' => $s->current_status,
                    'delay_status' => $s->delay_status,
                    'delay_duration_hours' => $s->delay_duration_hours,
                    'location' => $locationName,
                    'lat' => (float) $lat,
                    'lng' => (float) $lng,
                    'origin_name' => $s->origin ? ($s->origin->city . ', ' . $s->origin->country) : '',
                    'dest_name' => $s->destination ? ($s->destination->city . ', ' . $s->destination->country) : '',
                    'route_coords' => $routeCoords,
                ];
            }
        }

        // 6. BARIS 3 - TABEL "Recent Shipments" (5 Pengiriman Terbaru dengan filter)
        $recentQuery = (clone $shipmentsQuery)
            ->with(['customer', 'carrier', 'origin', 'destination']);

        if ($request->filled('status')) {
            $recentQuery->where('current_status', $request->input('status'));
        }
        if ($request->filled('carrier_id')) {
            $recentQuery->where('carrier_id', $request->input('carrier_id'));
        }

        $recentShipments = $recentQuery->latest()->take(5)->get();

        // 7. Unread Notifications untuk bell di header
        $unreadNotifications = $user ? Notification::where('user_id', $user->id)->latest()->take(8)->get() : collect();
        $unreadCount = $user ? Notification::where('user_id', $user->id)->where('is_read', false)->count() : 0;

        return view('dashboard.index', [
            'totalShipments'      => $totalShipments,
            'inTransitCount'      => $inTransitCount,
            'deliveredCount'      => $deliveredCount,
            'delayedCount'        => $delayedCount,
            'openExceptionsCount' => $openExceptionsCount,
            'statusBarData'       => $statusBarData,
            'statusBarJson'       => json_encode($statusBarData),
            'carrierStats'        => $carrierStats,
            'carrierLabelsJson'   => json_encode($carrierLabels),
            'carrierRatesJson'    => json_encode($carrierRates),
            'carrierColorsJson'   => json_encode($carrierColors),
            'averageDelayRate'    => $averageDelayRate,
            'mapPoints'           => $mapPoints,
            'mapPointsJson'       => json_encode($mapPoints),
            'recentShipments'     => $recentShipments,
            'carriersList'        => $carriers,
            'unreadNotifications' => $unreadNotifications,
            'unreadCount'         => $unreadCount,
        ]);
    }
}

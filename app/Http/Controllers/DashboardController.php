<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Models\Location;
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

        // 1. Base Query dengan pembatasan Role (Customer hanya melihat miliknya - Slide 5 & 13)
        $shipmentsQuery = Shipment::query();
        $exceptionsQuery = ShipmentException::query();

        if ($user && $user->isCustomer()) {
            $shipmentsQuery->where('customer_id', $user->id);
            $exceptionsQuery->whereHas('shipment', function ($q) use ($user) {
                $q->where('customer_id', $user->id);
            });
        }

        // 2. METRIK CARDS (Slide 10)
        $totalShipments = (clone $shipmentsQuery)->count();
        $inTransitCount = (clone $shipmentsQuery)->where('current_status', 'IN_TRANSIT')->count();
        $deliveredCount = (clone $shipmentsQuery)->where('current_status', 'DELIVERED')->count();
        $delayedCount   = (clone $shipmentsQuery)->where('delay_status', 'DELAYED')->count();
        $openExceptionsCount = (clone $exceptionsQuery)->whereIn('status', ['OPEN', 'INVESTIGATING'])->count();

        // 3. CHART.JS: Shipments By Status (Slide 10)
        $statusDistribution = (clone $shipmentsQuery)
            ->select('current_status', DB::raw('count(*) as total'))
            ->groupBy('current_status')
            ->pluck('total', 'current_status')
            ->toArray();

        // 4. CHART.JS: Shipments By Carrier (Slide 10)
        $carrierDistribution = (clone $shipmentsQuery)
            ->join('carriers', 'shipments.carrier_id', '=', 'carriers.id')
            ->select('carriers.name as carrier_name', DB::raw('count(shipments.id) as total'))
            ->groupBy('carriers.name')
            ->pluck('total', 'carrier_name')
            ->toArray();

        // 5. RECENT SHIPMENTS TABLE (5 pengiriman terbaru)
        $recentShipments = (clone $shipmentsQuery)
            ->with(['customer', 'carrier', 'origin', 'destination'])
            ->latest()
            ->take(5)
            ->get();

        // 6. MAP DATA (Leaflet.js + OpenStreetMap - Slide 9 & 30)
        $activeShipments = (clone $shipmentsQuery)
            ->with(['origin', 'destination', 'latestTrackingEvent', 'carrier'])
            ->whereIn('current_status', ['PICKED_UP', 'IN_TRANSIT', 'CUSTOMS_HOLD'])
            ->get();

        $mapPoints = [];
        foreach ($activeShipments as $s) {
            $latest = $s->latestTrackingEvent;
            $lat = $latest && $latest->latitude ? $latest->latitude : $s->origin->latitude;
            $lng = $latest && $latest->longitude ? $latest->longitude : $s->origin->longitude;
            $locationName = $latest ? $latest->location_name : $s->origin->name;

            if ($lat && $lng) {
                $mapPoints[] = [
                    'id' => $s->id,
                    'shipment_number' => $s->shipment_number,
                    'cargo' => $s->cargo_type,
                    'carrier' => $s->carrier ? $s->carrier->name : 'N/A',
                    'status' => $s->current_status,
                    'delay_status' => $s->delay_status,
                    'location' => $locationName,
                    'lat' => (float) $lat,
                    'lng' => (float) $lng,
                    'origin_name' => $s->origin ? ($s->origin->city . ', ' . $s->origin->country) : '',
                    'dest_name' => $s->destination ? ($s->destination->city . ', ' . $s->destination->country) : '',
                ];
            }
        }

        // Siapkan JSON langsung dari PHP agar Blade 100% aman dan bersih
        $statusJson = json_encode($statusDistribution);
        $carrierJson = json_encode($carrierDistribution);
        $mapPointsJson = json_encode($mapPoints);

        return view('dashboard.index', compact(
            'totalShipments',
            'inTransitCount',
            'deliveredCount',
            'delayedCount',
            'openExceptionsCount',
            'recentShipments',
            'statusJson',
            'carrierJson',
            'mapPointsJson'
        ));
    }
}
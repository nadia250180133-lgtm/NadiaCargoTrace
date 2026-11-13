<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\EtaService;
use App\Services\ExceptionService;
use App\Services\ExternalApiService;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ShipmentController extends Controller
{
    protected ShipmentService $shipmentService;
    protected TrackingService $trackingService;
    protected EtaService $etaService;
    protected ExceptionService $exceptionService;
    protected ExternalApiService $externalApiService;

    public function __construct(
        ShipmentService $shipmentService,
        TrackingService $trackingService,
        EtaService $etaService,
        ExceptionService $exceptionService,
        ExternalApiService $externalApiService
    ) {
        $this->shipmentService = $shipmentService;
        $this->trackingService = $trackingService;
        $this->etaService = $etaService;
        $this->exceptionService = $exceptionService;
        $this->externalApiService = $externalApiService;
    }

    /**
     * Tampilkan Daftar Shipment dengan Search, Filter, dan Server-Side Pagination (Slide 10).
     */
    public function index(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $shipments = $this->shipmentService->getFilteredShipments($request->all(), $user, 8);
        $carriers = Carrier::where('status', true)->orderBy('name')->get();
        $locations = Location::orderBy('name')->get();

        return view('shipments.index', compact('shipments', 'carriers', 'locations'));
    }

    /**
     * Tampilkan Detail Lengkap Pengiriman: Peta Leaflet, Timeline, Manifest, dan Live Weather (Slide 6, 7, 9, 31).
     */
    public function show($id)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // 1. Ambil Shipment dengan seluruh relasinya
        $shipment = Shipment::with([
            'customer',
            'carrier',
            'origin',
            'destination',
            'items',
            'trackingEvents.creator',
            'trackingEvents.location',
            'exceptions.reporter',
            'exceptions.resolver'
        ])->findOrFail($id);

        // 2. Otorisasi Backend (Slide 5 & 13): Tolak jika Customer membuka kargo bukan miliknya
        if ($user->isCustomer() && $shipment->customer_id !== $user->id) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk memeriksa data pengiriman ini.');
        }

        // 3. Ambil Data Spasial Peta & Timeline Kronologis dari Service Layer
        $mapData = $this->trackingService->getMapData($shipment);
        $timeline = $this->trackingService->getTimeline($shipment);

        // 4. Integrasi Live Weather API pada titik posisi terkini kargo (Slide 9 & 31)
        $currentLat = $mapData['current_position']['lat'] ?? ($shipment->origin ? $shipment->origin->latitude : null);
        $currentLng = $mapData['current_position']['lng'] ?? ($shipment->origin ? $shipment->origin->longitude : null);
        $currentPortName = $mapData['current_position']['location_name'] ?? ($mapData['current_position']['name'] ?? 'Current Port');

        $weather = [
            'status' => 'unavailable',
            'temperature' => null,
            'condition' => 'Coordinates unavailable',
            'wind_speed' => null,
            'port_name' => $currentPortName,
        ];

        if ($currentLat !== null && $currentLng !== null) {
            $weatherData = $this->externalApiService->getWeather((float) $currentLat, (float) $currentLng);
            $weather = array_merge($weatherData, ['port_name' => $currentPortName]);
        }

        // Siapkan JSON bersih untuk wadah data peta Leaflet
        $mapDataJson = json_encode($mapData);

        // Evaluasi keterlambatan deterministik
        $delayEvaluation = $this->etaService->calculateDelay($shipment->expected_arrival, $shipment->estimated_arrival);

        return view('shipments.show', compact('shipment', 'timeline', 'weather', 'mapDataJson', 'delayEvaluation'));
    }
}
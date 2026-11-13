<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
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
     * Tampilkan Daftar Shipment (Slide 10).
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
     * Tampilkan Formulir Buat Pengiriman Baru (Hanya Admin & Operator).
     */
    public function create()
    {
        $customers = User::where('role', User::ROLE_CUSTOMER)->orderBy('name')->get();
        $carriers = Carrier::where('status', true)->orderBy('name')->get();
        $locations = Location::orderBy('name')->get();

        return view('shipments.create', compact('customers', 'carriers', 'locations'));
    }

    /**
     * Simpan Pengiriman Baru ke Database melalui Service Layer.
     */
    public function store(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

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
            // Items manifest (array)
            'items' => ['nullable', 'array'],
            'items.*.item_name' => ['required_with:items', 'string', 'max:255'],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1'],
            'items.*.weight' => ['required_with:items', 'numeric', 'min:0.1'],
            'items.*.hs_code' => ['nullable', 'string', 'max:50'],
        ]);

        try {
            $shipment = $this->shipmentService->createShipment($validated, $user);

            return redirect()->route('shipments.show', $shipment->id)
                ->with('success', "Consignment {$shipment->shipment_number} berhasil dibuat dan dijadwalkan!");
        } catch (Exception $e) {
            return back()->withInput()->with('error', 'Gagal membuat pengiriman: ' . $e->getMessage());
        }
    }

    /**
     * Tampilkan Detail Lengkap Pengiriman.
     */
    public function show($id)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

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

        if ($user->isCustomer() && $shipment->customer_id !== $user->id) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk memeriksa data pengiriman ini.');
        }

        $mapData = $this->trackingService->getMapData($shipment);
        $timeline = $this->trackingService->getTimeline($shipment);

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

        $mapDataJson = json_encode($mapData);
        $delayEvaluation = $this->etaService->calculateDelay($shipment->expected_arrival, $shipment->estimated_arrival);
        $locations = Location::orderBy('name')->get();

        return view('shipments.show', compact('shipment', 'timeline', 'weather', 'mapDataJson', 'delayEvaluation', 'locations'));
    }

    /**
     * Tambahkan Tracking Event Baru (Slide 7).
     */
    public function addTrackingEvent(Request $request, $id)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $shipment = Shipment::findOrFail($id);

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

        try {
            $this->trackingService->addEvent($shipment, $validated, $user);

            return redirect()->route('shipments.show', $shipment->id)
                ->with('success', 'Tracking event berhasil ditambahkan ke kronologi kargo!');
        } catch (Exception $e) {
            return back()->with('error', 'Gagal menambahkan event: ' . $e->getMessage());
        }
    }

    /**
     * Selesaikan Masalah Gangguan (Resolve Exception) - Slide 8 & 23.
     */
    public function resolveException(Request $request, $exceptionId)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $exception = ShipmentException::findOrFail($exceptionId);

        $validated = $request->validate([
            'resolution_notes' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $this->exceptionService->updateStatus($exception, 'RESOLVED', $validated['resolution_notes'], $user);

            return redirect()->route('shipments.show', $exception->shipment_id)
                ->with('success', "Exception {$exception->type} telah berhasil diselesaikan (RESOLVED).");
        } catch (Exception $e) {
            return back()->with('error', 'Gagal menyelesaikan exception: ' . $e->getMessage());
        }
    }
}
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

        // Panggil Query Engine dari Service Layer
        $shipments = $this->shipmentService->getFilteredShipments($request->all(), $user, 8);

        // Ambil data master untuk pilihan dropdown Filter
        $carriers = Carrier::where('status', true)->orderBy('name')->get();
        $locations = Location::orderBy('name')->get();

        return view('shipments.index', compact('shipments', 'carriers', 'locations'));
    }
}
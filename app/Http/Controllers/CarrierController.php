<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Models\Shipment;
use Illuminate\Http\Request;

class CarrierController extends Controller
{
    /**
     * Tampilkan Daftar Ekspedisi & Analitik Kinerja (On-Time Performance).
     */
    public function index(Request $request)
    {
        $carriers = Carrier::all();
        $carrierData = [];

        foreach ($carriers as $carrier) {
            $totalShipments = Shipment::where('carrier_id', $carrier->id)->count();
            $delayedShipments = Shipment::where('carrier_id', $carrier->id)->where('delay_status', 'DELAYED')->count();
            $deliveredShipments = Shipment::where('carrier_id', $carrier->id)->where('current_status', 'DELIVERED')->count();
            $activeShipments = Shipment::where('carrier_id', $carrier->id)->whereIn('current_status', ['PICKED_UP', 'IN_TRANSIT', 'CUSTOMS_HOLD'])->count();

            $onTimeRate = $totalShipments > 0 ? round((($totalShipments - $delayedShipments) / $totalShipments) * 100, 1) : 100;
            $delayRate = $totalShipments > 0 ? round(($delayedShipments / $totalShipments) * 100, 1) : 0;

            $carrierData[] = [
                'carrier' => $carrier,
                'total' => $totalShipments,
                'delivered' => $deliveredShipments,
                'active' => $activeShipments,
                'delayed' => $delayedShipments,
                'on_time_rate' => $onTimeRate,
                'delay_rate' => $delayRate,
            ];
        }

        return view('carriers.index', [
            'carrierData' => $carrierData,
        ]);
    }
}

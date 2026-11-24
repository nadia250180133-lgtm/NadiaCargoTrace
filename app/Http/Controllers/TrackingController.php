<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TrackingController extends Controller
{
    /**
     * Tampilkan Halaman Tracking Konsinyasi & Koridor Pengiriman Interaktif.
     */
    public function index(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $query = Shipment::with(['customer', 'carrier', 'origin', 'destination', 'trackingEvents', 'latestTrackingEvent']);

        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        // Pencarian nomor resi atau jenis kargo
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('shipment_number', 'LIKE', "%{$search}%")
                  ->orWhere('cargo_type', 'LIKE', "%{$search}%");
            });
        }

        // Filter status
        if ($request->filled('status')) {
            $query->where('current_status', $request->input('status'));
        }

        $shipments = $query->latest()->paginate(10)->appends($request->all());

        // Ambil data untuk Peta Global Tracking
        $allActive = (clone $query)->whereIn('current_status', ['PICKED_UP', 'IN_TRANSIT', 'CUSTOMS_HOLD'])->get();
        $trackingMapPoints = [];

        foreach ($allActive as $s) {
            $latest = $s->latestTrackingEvent;
            $lat = $latest && $latest->latitude ? $latest->latitude : ($s->origin ? $s->origin->latitude : null);
            $lng = $latest && $latest->longitude ? $latest->longitude : ($s->origin ? $s->origin->longitude : null);

            $routeCoords = [];
            if ($s->origin && $s->origin->latitude) {
                $routeCoords[] = [(float) $s->origin->latitude, (float) $s->origin->longitude];
            }
            foreach ($s->trackingEvents as $te) {
                if ($te->latitude) {
                    $routeCoords[] = [(float) $te->latitude, (float) $te->longitude];
                }
            }
            if ($s->destination && $s->destination->latitude) {
                $routeCoords[] = [(float) $s->destination->latitude, (float) $s->destination->longitude];
            }

            if ($lat && $lng) {
                $trackingMapPoints[] = [
                    'id' => $s->id,
                    'shipment_number' => $s->shipment_number,
                    'cargo' => $s->cargo_type,
                    'carrier' => $s->carrier ? $s->carrier->name : 'N/A',
                    'status' => $s->current_status,
                    'delay_status' => $s->delay_status,
                    'delay_hours' => $s->delay_duration_hours,
                    'lat' => (float) $lat,
                    'lng' => (float) $lng,
                    'origin' => $s->origin ? $s->origin->city : '',
                    'destination' => $s->destination ? $s->destination->city : '',
                    'route_coords' => $routeCoords,
                ];
            }
        }

        return view('tracking.index', [
            'shipments' => $shipments,
            'mapPointsJson' => json_encode($trackingMapPoints),
        ]);
    }
}

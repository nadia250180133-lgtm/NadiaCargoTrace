@extends('layouts.app')

@section('title', 'Shipment ' . $shipment->shipment_number)
@section('page_title', 'Consignment ' . $shipment->shipment_number)
@section('page_subtitle', 'Live tracking manifest, waypoint telemetry, and cargo incident log')

@section('content')
<div class="space-y-6">
    <!-- Breadcrumb & Navigasi -->
    <div class="flex items-center justify-between text-xs text-slate-500">
        <div class="flex items-center space-x-2">
            <a href="{{ route('shipments.index') }}" class="hover:text-brand-600 transition flex items-center">
                <i class="fa-solid fa-arrow-left mr-1.5"></i> Back to Shipments
            </a>
            <span>/</span>
            <span class="font-bold text-slate-800">{{ $shipment->shipment_number }}</span>
        </div>
        <span class="text-slate-400">Created: {{ $shipment->created_at->format('d M Y H:i') }}</span>
    </div>

    <!-- MAIN CONSIGNMENT HEADER CARD -->
    <div class="bg-white rounded-2xl border border-slate-100 p-6 shadow-sm">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6 pb-6 border-b border-slate-100">
            <div>
                <div class="flex items-center space-x-3 mb-2">
                    <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ $shipment->shipment_number }}</h1>
                    <!-- Status Badge -->
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold
                        {{ $shipment->current_status === 'DELIVERED' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' :
                           ($shipment->current_status === 'IN_TRANSIT' ? 'bg-cyan-50 text-cyan-700 border border-cyan-200' :
                           ($shipment->current_status === 'CUSTOMS_HOLD' ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-slate-100 text-slate-700')) }}">
                        <i class="fa-solid fa-circle-dot mr-1.5 text-[9px]"></i> {{ $shipment->current_status }}
                    </span>

                    <!-- Delay Severity Badge (Slide 8 & 23) -->
                    @if($shipment->delay_status === 'DELAYED')
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold
                        {{ $delayEvaluation['severity'] === 'HIGH' ? 'bg-rose-100 text-rose-800 border border-rose-300' :
                           ($delayEvaluation['severity'] === 'MEDIUM' ? 'bg-amber-100 text-amber-800 border border-amber-300' : 'bg-yellow-100 text-yellow-800 border border-yellow-300') }}">
                        <i class="fa-solid fa-triangle-exclamation mr-1.5"></i> DELAYED (+{{ $shipment->delay_duration_hours }}h • {{ $delayEvaluation['severity'] }} SEVERITY)
                    </span>
                    @else
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <i class="fa-solid fa-check mr-1.5"></i> ON-SCHEDULE
                    </span>
                    @endif
                </div>
                <p class="text-xs text-slate-500">
                    Carrier Operator: <span class="font-bold text-slate-700">{{ $shipment->carrier ? $shipment->carrier->name : '-' }}</span> (Code: {{ $shipment->carrier ? $shipment->carrier->code : '-' }}) • Customer: <span class="font-bold text-slate-700">{{ $shipment->customer ? $shipment->customer->name : '-' }}</span>
                </p>
            </div>

            <!-- Route Summary -->
            <div class="flex items-center space-x-6 text-sm bg-slate-50 p-4 rounded-xl border border-slate-100">
                <div>
                    <span class="block text-[10px] font-bold text-slate-400 uppercase">Origin Port</span>
                    <span class="font-bold text-slate-800">{{ $shipment->origin ? $shipment->origin->name : '-' }}</span>
                    <span class="block text-xs text-slate-500">{{ $shipment->origin ? $shipment->origin->city : '-' }}, {{ $shipment->origin ? $shipment->origin->country : '-' }}</span>
                </div>
                <div class="text-cyan-600 text-lg">
                    <i class="fa-solid fa-arrow-right-long"></i>
                </div>
                <div>
                    <span class="block text-[10px] font-bold text-slate-400 uppercase">Destination Port</span>
                    <span class="font-bold text-slate-800">{{ $shipment->destination ? $shipment->destination->name : '-' }}</span>
                    <span class="block text-xs text-slate-500">{{ $shipment->destination ? $shipment->destination->city : '-' }}, {{ $shipment->destination ? $shipment->destination->country : '-' }}</span>
                </div>
            </div>
        </div>

        <!-- Schedule SLA & Metrics Grid -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 pt-4 text-xs">
            <div>
                <span class="text-slate-400 block font-medium">Expected Departure</span>
                <span class="font-bold text-slate-800 text-sm font-mono">{{ $shipment->expected_departure ? $shipment->expected_departure->format('d M Y H:i') : '-' }}</span>
            </div>
            <div>
                <span class="text-slate-400 block font-medium">Expected Arrival (SLA)</span>
                <span class="font-bold text-slate-800 text-sm font-mono">{{ $shipment->expected_arrival ? $shipment->expected_arrival->format('d M Y H:i') : '-' }}</span>
            </div>
            <div>
                <span class="text-slate-400 block font-medium">Estimated Arrival (ETA)</span>
                <span class="font-bold {{ $shipment->delay_status === 'DELAYED' ? 'text-rose-600' : 'text-slate-800' }} text-sm font-mono">
                    {{ $shipment->estimated_arrival ? $shipment->estimated_arrival->format('d M Y H:i') : '-' }}
                </span>
            </div>
            <div>
                <span class="text-slate-400 block font-medium">Cargo Specifications</span>
                <span class="font-bold text-slate-800 text-sm">{{ number_format($shipment->weight) }} kg • {{ $shipment->volume }} CBM</span>
            </div>
        </div>
    </div>

    <!-- PETA INTERAKTIF & LIVE WEATHER ROW -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Interactive Route Map (Leaflet.js + OpenStreetMap - Slide 9 & 30) -->
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden flex flex-col">
            <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center space-x-2">
                    <div class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-600 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-route"></i>
                    </div>
                    <h3 class="font-bold text-slate-800 text-sm">Interactive Maritime Route & Waypoints</h3>
                </div>
                <span class="text-[11px] text-slate-400 flex items-center">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 mr-1.5"></span> OpenStreetMap Polylines
                </span>
            </div>
            <!-- Leaflet Container -->
            <div id="shipment-detail-map" class="h-80 w-full z-10 flex-grow"></div>
        </div>

        <!-- Live Port Weather Widget (Slide 9 & 31: Open-Meteo Satellite API) -->
        <div class="bg-gradient-to-br from-brand-900 to-slate-900 text-white rounded-2xl p-6 shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between pb-4 border-b border-white/10">
                    <div class="flex items-center space-x-2">
                        <i class="fa-solid fa-cloud-sun text-cyan-400"></i>
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-300">Live Port Weather</span>
                    </div>
                    <span class="text-[10px] bg-white/10 text-cyan-300 px-2 py-0.5 rounded-full font-mono">Open-Meteo API</span>
                </div>

                <div class="mt-6 text-center">
                    <span class="text-xs text-slate-300 block mb-1">Current Transit Checkpoint</span>
                    <h4 class="font-bold text-lg text-white mb-4">{{ $weather['port_name'] }}</h4>

                    @if($weather['status'] === 'success')
                    <div class="text-5xl font-extrabold text-cyan-300 my-2">
                        {{ round($weather['temperature'], 1) }}&deg;C
                    </div>
                    <div class="inline-flex items-center px-3 py-1 rounded-full bg-white/10 text-xs font-semibold text-white mt-1">
                        <i class="fa-solid fa-wind mr-1.5 text-cyan-400"></i> {{ $weather['condition'] }}
                    </div>
                    <div class="text-xs text-slate-400 mt-3">
                        Wind Velocity: <span class="text-slate-200 font-semibold">{{ $weather['wind_speed'] }} km/h</span>
                    </div>
                    @else
                    <div class="p-4 bg-white/5 rounded-xl border border-white/10 text-xs text-slate-300 mt-4">
                        <i class="fa-solid fa-circle-info text-cyan-400 mb-1 block text-base"></i>
                        {{ $weather['condition'] }}
                    </div>
                    @endif
                </div>
            </div>

            <p class="text-[10px] text-slate-400 text-center mt-6 pt-4 border-t border-white/10">
                Weather context provided for port operational visibility. Deterministic delay rule is independently calculated.
            </p>
        </div>
    </div>

    <!-- TRACKING TIMELINE & CARGO MANIFEST -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- 1. Chronological Timeline (Slide 7) -->
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-100 p-6 shadow-sm">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-6">
                <div class="flex items-center space-x-2">
                    <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-sm">
                        <i class="fa-solid fa-clock-rotate-left"></i>
                    </div>
                    <h3 class="font-bold text-slate-800 text-sm">Chronological Tracking Timeline</h3>
                </div>

                @if(!Auth::user()->isCustomer() && $shipment->current_status !== 'DELIVERED')
                <!-- Tombol Tambah Tracking Event -->
                <button type="button" onclick="document.getElementById('modal-add-tracking').classList.remove('hidden')"
                    class="bg-brand-50 hover:bg-brand-100 text-brand-700 border border-brand-200 px-3 py-1.5 rounded-lg text-xs font-semibold transition flex items-center space-x-1">
                    <i class="fa-solid fa-plus text-[10px]"></i>
                    <span>Add Tracking Event</span>
                </button>
                @endif
            </div>

            <!-- Timeline Items -->
            <div class="relative border-l-2 border-slate-200 ml-4 space-y-6">
                @forelse($timeline as $event)
                <div class="relative pl-6">
                    <div class="absolute -left-2.5 top-1 w-5 h-5 rounded-full border-2 border-white flex items-center justify-center text-[9px] text-white shadow-sm
                        {{ $event->is_exception ? 'bg-rose-500' : ($event->status === 'DELIVERED' ? 'bg-emerald-500' : 'bg-brand-600') }}">
                        @if($event->is_exception)
                        <i class="fa-solid fa-triangle-exclamation"></i>
                        @elseif($event->status === 'DELIVERED')
                        <i class="fa-solid fa-check"></i>
                        @else
                        <i class="fa-solid fa-location-dot"></i>
                        @endif
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between text-xs mb-1">
                        <div class="flex items-center space-x-2">
                            <span class="font-bold text-slate-800 text-sm">{{ $event->location_name }}</span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold
                                {{ $event->is_exception ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-slate-100 text-slate-700' }}">
                                {{ $event->status }}
                            </span>
                        </div>
                        <span class="text-slate-400 font-mono mt-1 sm:mt-0">{{ $event->occurred_at->format('d M Y, H:i') }}</span>
                    </div>

                    <p class="text-xs text-slate-600 mt-1">{{ $event->description }}</p>
                    <span class="text-[10px] text-slate-400 block mt-1">Logged by: {{ $event->creator ? $event->creator->name : 'System' }}</span>
                </div>
                @empty
                <p class="text-xs text-slate-400 pl-6">Belum ada catatan event pelacakan.</p>
                @endforelse
            </div>
        </div>

        <!-- 2. Cargo Manifest Items (Slide 11) & Active Exceptions -->
        <div class="space-y-6">
            <!-- Active Exceptions Card -->
            @if($shipment->exceptions->isNotEmpty())
            <div class="bg-rose-50 rounded-2xl border border-rose-200 p-5 shadow-sm">
                <div class="flex items-center space-x-2 text-rose-800 font-bold text-xs uppercase tracking-wider mb-3">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <span>Operational Exception Case</span>
                </div>
                @foreach($shipment->exceptions as $exc)
                <div class="bg-white rounded-xl p-4 border border-rose-200 text-xs text-slate-700 mb-3 last:mb-0">
                    <div class="flex items-center justify-between font-bold mb-1">
                        <span class="text-rose-700">{{ $exc->type }}</span>
                        <span class="px-2 py-0.5 rounded text-[10px] uppercase font-bold
                            {{ $exc->status === 'RESOLVED' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                            {{ $exc->status }}
                        </span>
                    </div>
                    <p class="text-slate-600 mb-2">{{ $exc->description }}</p>
                    <div class="text-[10px] text-slate-400 border-t border-slate-100 pt-1.5 flex justify-between items-center">
                        <span>Severity: <b>{{ $exc->severity }}</b></span>
                        <span>Detected: {{ $exc->detected_at->format('d M H:i') }}</span>
                    </div>

                    @if($exc->status !== 'RESOLVED' && !Auth::user()->isCustomer())
                    <!-- Form Selesaikan Exception untuk Operator (Slide 8 & 23) -->
                    <form action="{{ route('exceptions.resolve', $exc->id) }}" method="POST" class="mt-3 pt-2 border-t border-rose-100">
                        @csrf
                        @method('PATCH')
                        <input type="text" name="resolution_notes" required placeholder="Catatan penyelesaian (e.g. Cleared by Customs)..."
                            class="w-full text-xs px-2.5 py-1.5 rounded-lg border border-slate-200 mb-1.5 focus:border-brand-500 outline-none">
                        <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-1 rounded-lg text-[11px] transition">
                            <i class="fa-solid fa-check mr-1"></i> Resolve Exception
                        </button>
                    </form>
                    @endif
                </div>
                @endforeach
            </div>
            @endif

            <!-- Manifest Muatan Barang -->
            <div class="bg-white rounded-2xl border border-slate-100 p-5 shadow-sm">
                <div class="flex items-center space-x-2 pb-3 border-b border-slate-100 mb-4">
                    <i class="fa-solid fa-clipboard-list text-brand-600 text-sm"></i>
                    <h3 class="font-bold text-slate-800 text-xs uppercase tracking-wider">Cargo Manifest Items</h3>
                </div>

                <div class="space-y-3">
                    @forelse($shipment->items as $item)
                    <div class="bg-slate-50 p-3 rounded-xl border border-slate-100 text-xs">
                        <div class="font-bold text-slate-800">{{ $item->item_name }}</div>
                        <div class="flex justify-between text-slate-500 mt-1">
                            <span>Qty: <b>{{ number_format($item->quantity) }} units</b></span>
                            <span>Weight: <b>{{ number_format($item->weight) }} kg</b></span>
                        </div>
                        @if($item->hs_code)
                        <div class="text-[10px] text-brand-700 font-mono mt-1">
                            HS Code: {{ $item->hs_code }}
                        </div>
                        @endif
                    </div>
                    @empty
                    <p class="text-xs text-slate-400 text-center py-4">Belum ada manifest barang.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL TAMBAH TRACKING EVENT (Khusus Operator / Admin) -->
@if(!Auth::user()->isCustomer())
<div id="modal-add-tracking" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center hidden p-4">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-100">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
            <h3 class="font-bold text-slate-900 text-sm flex items-center gap-1.5">
                <i class="fa-solid fa-location-crosshairs text-brand-600"></i> Record Tracking Event
            </h3>
            <button type="button" onclick="document.getElementById('modal-add-tracking').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form action="{{ route('shipments.tracking.store', $shipment->id) }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Status Perjalanan</label>
                <select name="status" required class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:border-brand-500 outline-none">
                    <option value="IN_TRANSIT">IN_TRANSIT (Vessel Underway)</option>
                    <option value="CUSTOMS_HOLD">CUSTOMS_HOLD (Inspection Area)</option>
                    <option value="DELIVERED">DELIVERED (Final Discharge)</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Titik Lokasi / Terminal</label>
                <input type="text" name="location_name" required placeholder="Contoh: Port of Rotterdam Terminal 2"
                    class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:border-brand-500 outline-none">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Latitude</label>
                    <input type="number" step="0.0000001" name="latitude" placeholder="e.g. 51.9554"
                        class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:border-brand-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Longitude</label>
                    <input type="number" step="0.0000001" name="longitude" placeholder="e.g. 4.1431"
                        class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:border-brand-500 outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Waktu Kejadian (Occurred At)</label>
                <input type="datetime-local" name="occurred_at" required value="{{ date('Y-m-d\TH:i') }}"
                    class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:border-brand-500 outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Keterangan / Deskripsi Operasional</label>
                <textarea name="description" rows="2" required placeholder="Deskripsi pergerakan kapal, kondisi kargo, atau catatan pelabuhan..."
                    class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:border-brand-500 outline-none"></textarea>
            </div>

            <div class="flex items-center space-x-2">
                <input type="checkbox" name="is_exception" value="1" id="is_exception" class="rounded text-rose-600 border-slate-300">
                <label for="is_exception" class="text-xs text-rose-600 font-bold cursor-pointer">Tandai sebagai Insiden Darurat (Exception Alert)</label>
            </div>

            <div class="flex justify-end space-x-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modal-add-tracking').classList.add('hidden')"
                    class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-500 hover:bg-slate-100">Batal</button>
                <button type="submit" class="bg-brand-700 hover:bg-brand-800 text-white px-5 py-2 rounded-xl text-xs font-semibold shadow-sm">
                    Simpan Event
                </button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- PENAMPUNG DATA JSON MURNI UNTUK LEAFLET ROUTE & POLYLINES --}}
<script type="application/json" id="data-shipment-map">{!! $mapDataJson !!}</script>
@endsection

@push('scripts')
<script>
    document.addEventListener("DOMContentLoaded", function () {
        const rawJson = document.getElementById('data-shipment-map').textContent || '{}';
        const mapData = JSON.parse(rawJson);

        const map = L.map('shipment-detail-map').setView([20.0, 75.0], 3);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);

        const routeCoordinates = [];

        // 1. Origin Marker (Green)
        if (mapData.origin && mapData.origin.lat && mapData.origin.lng) {
            const originCoord = [mapData.origin.lat, mapData.origin.lng];
            routeCoordinates.push(originCoord);

            L.circleMarker(originCoord, {
                radius: 9,
                fillColor: '#10b981',
                color: '#ffffff',
                weight: 2,
                opacity: 1,
                fillOpacity: 1
            }).addTo(map).bindPopup(`<b>ORIGIN:</b> ${mapData.origin.name}<br>${mapData.origin.city}, ${mapData.origin.country}`);
        }

        // 2. Waypoints Markers
        if (mapData.waypoints && Array.isArray(mapData.waypoints)) {
            mapData.waypoints.forEach(function (wp) {
                const wpCoord = [wp.lat, wp.lng];
                routeCoordinates.push(wpCoord);

                const wpColor = wp.is_exception ? '#e11d48' : '#0284c7';

                L.circleMarker(wpCoord, {
                    radius: 7,
                    fillColor: wpColor,
                    color: '#ffffff',
                    weight: 2,
                    opacity: 1,
                    fillOpacity: 0.95
                }).addTo(map).bindPopup(`
                    <b>${wp.location_name}</b><br>
                    Status: <span style="color:${wpColor}; font-weight:bold;">${wp.status}</span><br>
                    Time: ${wp.occurred_at}<br>
                    <small>${wp.description}</small>
                `);
            });
        }

        // 3. Destination Marker (Purple)
        if (mapData.destination && mapData.destination.lat && mapData.destination.lng) {
            const destCoord = [mapData.destination.lat, mapData.destination.lng];
            routeCoordinates.push(destCoord);

            L.circleMarker(destCoord, {
                radius: 9,
                fillColor: '#6366f1',
                color: '#ffffff',
                weight: 2,
                opacity: 1,
                fillOpacity: 1
            }).addTo(map).bindPopup(`<b>DESTINATION:</b> ${mapData.destination.name}<br>${mapData.destination.city}, ${mapData.destination.country}`);
        }

        // 4. Gambar Garis Pelayaran (Polylines)
        if (routeCoordinates.length > 1) {
            const polyline = L.polyline(routeCoordinates, {
                color: '#0284c7',
                weight: 3,
                opacity: 0.8,
                dashArray: '6, 8',
                smoothFactor: 1
            }).addTo(map);

            map.fitBounds(polyline.getBounds(), { padding: [40, 40] });
        }
    });
</script>
@endpush
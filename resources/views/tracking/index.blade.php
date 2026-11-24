@extends('layouts.app')

@section('title', 'Global Fleet & Consignment Tracking')
@section('page_title', 'Live Fleet & Consignment Tracking')
@section('page_subtitle', 'Interactive maritime & overland corridor tracking with real-time GPS telemetry')

@section('content')
<div class="space-y-6">

    <!-- Header Actions & Search -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-location-crosshairs text-blue-600"></i> Active Corridor Tracking
            </h2>
            <p class="text-xs text-slate-400 mt-0.5">Memantau pergerakan kapal, kereta api intermodal, dan truk ekspedisi secara langsung.</p>
        </div>

        <form action="{{ route('tracking.index') }}" method="GET" class="flex items-center space-x-2">
            <div class="relative w-64">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-xs"></i>
                </span>
                <input type="text" name="search" value="{{ request('search') }}"
                    placeholder="Search Shipment No or Cargo..."
                    class="w-full pl-9 pr-3 py-1.5 rounded-xl text-xs border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-blue-100 outline-none">
            </div>

            <select name="status" onchange="this.form.submit()" class="text-xs px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white outline-none">
                <option value="">All Statuses</option>
                <option value="IN_TRANSIT" {{ request('status') === 'IN_TRANSIT' ? 'selected' : '' }}>In Transit</option>
                <option value="CUSTOMS_HOLD" {{ request('status') === 'CUSTOMS_HOLD' ? 'selected' : '' }}>Customs Hold</option>
                <option value="PICKED_UP" {{ request('status') === 'PICKED_UP' ? 'selected' : '' }}>Picked Up</option>
                <option value="DELIVERED" {{ request('status') === 'DELIVERED' ? 'selected' : '' }}>Delivered</option>
            </select>
        </form>
    </div>

    <!-- Live Map Container (Full Width) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-xs">
        <div class="flex items-center justify-between pb-3 mb-2 border-b border-slate-100">
            <span class="text-xs font-bold text-slate-800 uppercase tracking-wider flex items-center gap-2">
                <i class="fa-solid fa-earth-americas text-cyan-600"></i> Global Corridor GIS Map
            </span>
            <span class="text-[11px] text-slate-400">OpenStreetMap Telemetry Layer</span>
        </div>
        <div id="full-tracking-map" class="w-full h-96 rounded-xl overflow-hidden border border-slate-200"></div>
    </div>

    <!-- Active Consignments Cards List -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($shipments as $s)
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs hover:shadow-md transition flex flex-col justify-between">
            <div>
                <!-- Top Badge & Number -->
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <a href="{{ route('shipments.show', $s->id) }}" class="font-extrabold text-blue-600 hover:text-blue-800 text-sm flex items-center gap-1.5">
                        <span>{{ $s->shipment_number }}</span>
                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px] text-slate-400"></i>
                    </a>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase
                        {{ $s->current_status === 'DELIVERED' ? 'bg-emerald-100 text-emerald-800' :
                           ($s->current_status === 'IN_TRANSIT' ? ($s->delay_status === 'DELAYED' ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-800') :
                           ($s->current_status === 'CUSTOMS_HOLD' ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-700')) }}">
                        {{ $s->current_status }}
                    </span>
                </div>

                <!-- Cargo & Carrier -->
                <div class="mt-3">
                    <h4 class="text-xs font-bold text-slate-800 line-clamp-1">{{ $s->cargo_type }}</h4>
                    <p class="text-[11px] text-slate-400 mt-0.5">
                        Carrier: <strong class="text-slate-600">{{ $s->carrier ? $s->carrier->name : 'N/A' }}</strong> &bull;
                        Customer: <strong class="text-slate-600">{{ $s->customer ? $s->customer->name : 'N/A' }}</strong>
                    </p>
                </div>

                <!-- Origin to Destination -->
                <div class="my-3 p-3 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between text-xs">
                    <div>
                        <span class="text-[9px] font-bold text-slate-400 uppercase block">Origin</span>
                        <span class="font-bold text-slate-800">{{ $s->origin ? $s->origin->city : '-' }}</span>
                        <span class="text-[10px] text-slate-400 block">{{ $s->origin ? $s->origin->country : '' }}</span>
                    </div>
                    <div class="text-slate-300 text-sm">
                        <i class="fa-solid fa-arrow-right-long"></i>
                    </div>
                    <div class="text-right">
                        <span class="text-[9px] font-bold text-slate-400 uppercase block">Destination</span>
                        <span class="font-bold text-slate-800">{{ $s->destination ? $s->destination->city : '-' }}</span>
                        <span class="text-[10px] text-slate-400 block">{{ $s->destination ? $s->destination->country : '' }}</span>
                    </div>
                </div>

                <!-- Latest Checkpoint -->
                @php $latest = $s->latestTrackingEvent; @endphp
                <div class="text-xs text-slate-500">
                    <span class="text-[10px] font-bold text-slate-400 uppercase block">Latest Telemetry</span>
                    <p class="font-medium text-slate-700 truncate mt-0.5">
                        <i class="fa-solid fa-location-dot text-rose-500 mr-1 text-[11px]"></i>
                        {{ $latest ? $latest->location_name : ($s->origin ? $s->origin->name : 'Origin Port') }}
                    </p>
                    <span class="text-[10px] text-slate-400 block mt-0.5">
                        {{ $latest ? $latest->occurred_at->diffForHumans() : 'Awaiting departure event' }}
                    </span>
                </div>
            </div>

            <!-- Footer: ETA & Action -->
            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                <div>
                    <span class="text-[10px] text-slate-400 block">ETA:</span>
                    <span class="font-mono font-bold text-slate-800">
                        {{ $s->estimated_arrival ? $s->estimated_arrival->format('d M Y') : '-' }}
                    </span>
                    @if($s->delay_status === 'DELAYED')
                    <span class="text-[10px] font-bold text-amber-600 block">+{{ $s->delay_duration_hours }}h Delay</span>
                    @endif
                </div>

                <a href="{{ route('shipments.show', $s->id) }}" class="px-3 py-1.5 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white font-bold transition text-xs">
                    Timeline Details &rarr;
                </a>
            </div>
        </div>
        @empty
        <div class="col-span-full bg-white rounded-2xl p-12 text-center text-slate-400">
            <i class="fa-solid fa-magnifying-glass text-3xl mb-2 text-slate-300"></i>
            <p>Tidak ada pengiriman kargo yang sesuai kriteria pencarian.</p>
        </div>
        @endforelse
    </div>

    <!-- Pagination -->
    <div class="pt-2">
        {{ $shipments->links() }}
    </div>

</div>

<script type="application/json" id="tracking-map-points">{!! $mapPointsJson !!}</script>
@endsection

@push('scripts')
<script>
    document.addEventListener("DOMContentLoaded", function () {
        const mapPoints = JSON.parse(document.getElementById('tracking-map-points').textContent || '[]');
        const container = document.getElementById('full-tracking-map');

        if (container && typeof L !== 'undefined') {
            const map = L.map('full-tracking-map', {
                center: [20.0, 30.0],
                zoom: 2,
                scrollWheelZoom: true
            });

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 18,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            const bounds = [];

            mapPoints.forEach(function (pt) {
                const isDelayed = pt.delay_status === 'DELAYED';
                const isHold = pt.status === 'CUSTOMS_HOLD';
                const color = isHold ? '#EF4444' : (isDelayed ? '#F59E0B' : '#0284C7');

                if (pt.route_coords && pt.route_coords.length >= 2) {
                    L.polyline(pt.route_coords, {
                        color: color,
                        weight: 2.5,
                        opacity: 0.7,
                        dashArray: isDelayed ? '6, 8' : null
                    }).addTo(map);
                }

                const marker = L.circleMarker([pt.lat, pt.lng], {
                    radius: 8,
                    fillColor: color,
                    color: '#FFFFFF',
                    weight: 2,
                    opacity: 1,
                    fillOpacity: 0.95
                }).addTo(map);

                bounds.push([pt.lat, pt.lng]);

                marker.bindPopup(`
                    <div style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 11px;">
                        <strong style="color: #0F172A; font-size: 13px;">${pt.shipment_number}</strong><br>
                        <span>${pt.cargo}</span><br>
                        <strong>Carrier:</strong> ${pt.carrier}<br>
                        <strong>Route:</strong> ${pt.origin} &rarr; ${pt.destination}<br>
                        <span style="display:inline-block; margin-top:4px; padding:2px 6px; background:${color}; color:#fff; border-radius:999px; font-weight:700; font-size:10px;">
                            ${pt.status} ${isDelayed ? '(+' + pt.delay_hours + 'h)' : ''}
                        </span>
                    </div>
                `);
            });

            if (bounds.length > 0) {
                map.fitBounds(bounds, { padding: [40, 40], maxZoom: 6 });
            }
        }
    });
</script>
@endpush

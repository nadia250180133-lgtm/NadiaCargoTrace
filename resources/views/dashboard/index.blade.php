@extends('layouts.app')

@section('title', 'Operational Dashboard')

@section('content')
<div class="space-y-8">
    <!-- Header Page -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-gauge-high text-brand-600"></i> Global Shipment Visibility Dashboard
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Real-time monitoring platform, delay severity analytics, and active consignment route tracking.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse mr-2"></span> Database Engine Connected
            </span>
        </div>
    </div>

    <!-- 1. KPI SUMMARY CARDS (Slide 10) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <!-- Total Shipments -->
        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Shipments</span>
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-lg">
                    <i class="fa-solid fa-boxes-stacked"></i>
                </div>
            </div>
            <div class="mt-4 flex items-baseline">
                <span class="text-3xl font-extrabold text-slate-900">{{ $totalShipments }}</span>
                <span class="ml-2 text-xs text-slate-400">consignments</span>
            </div>
        </div>

        <!-- In Transit -->
        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">In Transit</span>
                <div class="w-10 h-10 rounded-xl bg-cyan-50 text-cyan-600 flex items-center justify-center text-lg">
                    <i class="fa-solid fa-ship"></i>
                </div>
            </div>
            <div class="mt-4 flex items-baseline">
                <span class="text-3xl font-extrabold text-cyan-700">{{ $inTransitCount }}</span>
                <span class="ml-2 text-xs text-cyan-600 font-medium">on the move</span>
            </div>
        </div>

        <!-- Delivered -->
        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Delivered</span>
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
            </div>
            <div class="mt-4 flex items-baseline">
                <span class="text-3xl font-extrabold text-emerald-700">{{ $deliveredCount }}</span>
                <span class="ml-2 text-xs text-emerald-600 font-medium">completed</span>
            </div>
        </div>

        <!-- Delayed -->
        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Delayed</span>
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </div>
            </div>
            <div class="mt-4 flex items-baseline">
                <span class="text-3xl font-extrabold text-amber-600">{{ $delayedCount }}</span>
                <span class="ml-2 text-xs text-amber-600 font-medium">ETA exceeded</span>
            </div>
        </div>

        <!-- Open Exceptions -->
        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Open Exceptions</span>
                <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-lg">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
            </div>
            <div class="mt-4 flex items-baseline">
                <span class="text-3xl font-extrabold text-rose-600">{{ $openExceptionsCount }}</span>
                <span class="ml-2 text-xs text-rose-600 font-medium">needs action</span>
            </div>
        </div>
    </div>

    <!-- 2. INTERACTIVE GLOBAL MAP (Slide 9, 10, & 30: Leaflet.js + OpenStreetMap) -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center space-x-2">
                <div class="w-8 h-8 rounded-lg bg-cyan-50 text-cyan-600 flex items-center justify-center">
                    <i class="fa-solid fa-map-location-dot"></i>
                </div>
                <h3 class="font-bold text-slate-800">Global Shipment Live Positioning Map</h3>
            </div>
            <span class="text-xs text-slate-400 flex items-center">
                <i class="fa-solid fa-satellite-dish mr-1 text-cyan-500"></i> OpenStreetMap Layer Active
            </span>
        </div>
        <!-- Peta Leaflet Container -->
        <div id="dashboard-map" class="h-96 w-full z-10"></div>
    </div>

    <!-- 3. ANALYTICS CHARTS (Slide 10: Chart.js) -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Status Doughnut Chart -->
        <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                    <i class="fa-solid fa-chart-pie text-brand-600"></i> Shipments by Lifecycle Status
                </h3>
            </div>
            <div class="h-64 flex items-center justify-center">
                <canvas id="statusChart"></canvas>
            </div>
        </div>

        <!-- Carrier Bar Chart -->
        <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                    <i class="fa-solid fa-chart-column text-brand-600"></i> Consignments by Carrier Operator
                </h3>
            </div>
            <div class="h-64 flex items-center justify-center">
                <canvas id="carrierChart"></canvas>
            </div>
        </div>
    </div>

    <!-- 4. RECENT SHIPMENTS TABLE (Slide 10) -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                <i class="fa-solid fa-list-check text-brand-600"></i> Recent Active Consignments
            </h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="bg-slate-50 text-xs uppercase font-semibold text-slate-500 border-b border-slate-100">
                    <tr>
                        <th class="px-6 py-4">Shipment Number</th>
                        <th class="px-6 py-4">Customer</th>
                        <th class="px-6 py-4">Carrier</th>
                        <th class="px-6 py-4">Route</th>
                        <th class="px-6 py-4">ETA</th>
                        <th class="px-6 py-4">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentShipments as $shipment)
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="px-6 py-4 font-bold text-brand-600">
                            {{ $shipment->shipment_number }}
                        </td>
                        <td class="px-6 py-4 font-medium text-slate-800">
                            {{ $shipment->customer ? $shipment->customer->name : '-' }}
                        </td>
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-slate-100 text-slate-700">
                                {{ $shipment->carrier ? $shipment->carrier->name : '-' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-xs">
                            <div class="font-semibold text-slate-700">
                                {{ $shipment->origin ? $shipment->origin->city : '-' }} &rarr; 
                                {{ $shipment->destination ? $shipment->destination->city : '-' }}
                            </div>
                            <div class="text-[11px] text-slate-400">{{ $shipment->cargo_type }}</div>
                        </td>
                        <td class="px-6 py-4 text-xs font-mono">
                            {{ $shipment->estimated_arrival ? $shipment->estimated_arrival->format('d M Y') : '-' }}
                            @if($shipment->delay_status === 'DELAYED')
                            <span class="block text-rose-500 font-bold text-[10px]">+{{ $shipment->delay_duration_hours }}h Late</span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold
                                {{ $shipment->current_status === 'DELIVERED' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' :
                                   ($shipment->current_status === 'IN_TRANSIT' ? 'bg-cyan-50 text-cyan-700 border border-cyan-200' :
                                   ($shipment->current_status === 'CUSTOMS_HOLD' ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-slate-100 text-slate-700')) }}">
                                {{ $shipment->current_status }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-8 text-center text-slate-400">
                            Belum ada riwayat kargo dalam database.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- PENAMPUNG DATA JSON MURNI (Bebas dari Warning/Error Linter VS Code) --}}
<script type="application/json" id="data-map-points">{!! $mapPointsJson !!}</script>
<script type="application/json" id="data-status">{!! $statusJson !!}</script>
<script type="application/json" id="data-carrier">{!! $carrierJson !!}</script>
@endsection

@push('scripts')
<script>
    document.addEventListener("DOMContentLoaded", function () {
        // Ambil data murni lewat DOM API standar (100% Valid JavaScript)
        const mapPoints = JSON.parse(document.getElementById('data-map-points').textContent || '[]');
        const statusData = JSON.parse(document.getElementById('data-status').textContent || '{}');
        const carrierData = JSON.parse(document.getElementById('data-carrier').textContent || '{}');

        // 1. INISIALISASI PETA LEAFLET (Slide 9 & 30)
        const map = L.map('dashboard-map').setView([15.0, 75.0], 3);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);

        mapPoints.forEach(function (point) {
            const isDelayed = point.delay_status === 'DELAYED';
            const markerColor = point.status === 'CUSTOMS_HOLD' ? '#e11d48' : (isDelayed ? '#d97706' : '#0284c7');

            const marker = L.circleMarker([point.lat, point.lng], {
                radius: 8,
                fillColor: markerColor,
                color: "#ffffff",
                weight: 2,
                opacity: 1,
                fillOpacity: 0.9
            }).addTo(map);

            marker.bindPopup(`
                <div class="text-xs font-sans p-1">
                    <div class="font-bold text-slate-800 text-sm mb-1">${point.shipment_number}</div>
                    <div class="text-slate-600 mb-0.5"><b>Carrier:</b> ${point.carrier}</div>
                    <div class="text-slate-600 mb-0.5"><b>Route:</b> ${point.origin_name} &rarr; ${point.dest_name}</div>
                    <div class="text-slate-600 mb-0.5"><b>Location:</b> ${point.location}</div>
                    <div class="mt-1">
                        <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold text-white" style="background-color: ${markerColor}">
                            ${point.status} ${isDelayed ? '(DELAYED)' : ''}
                        </span>
                    </div>
                </div>
            `);
        });

        // 2. CHART.JS: Status Doughnut
        const statusCanvas = document.getElementById('statusChart');
        if (statusCanvas) {
            new Chart(statusCanvas.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: Object.keys(statusData),
                    datasets: [{
                        data: Object.values(statusData),
                        backgroundColor: ['#0284c7', '#06b6d4', '#10b981', '#f59e0b', '#f43f5e', '#64748b'],
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom' }
                    }
                }
            });
        }

        // 3. CHART.JS: Carrier Bar Chart
        const carrierCanvas = document.getElementById('carrierChart');
        if (carrierCanvas) {
            new Chart(carrierCanvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: Object.keys(carrierData),
                    datasets: [{
                        label: 'Total Shipments',
                        data: Object.values(carrierData),
                        backgroundColor: '#0284c7',
                        borderRadius: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: { beginAtZero: true, ticks: { stepSize: 1 } }
                    },
                    plugins: {
                        legend: { display: false }
                    }
                }
            });
        }
    });
</script>
@endpush
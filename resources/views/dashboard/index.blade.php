@extends('layouts.app')

@section('title', 'Operational Dashboard')
@section('page_title', 'Operational Dashboard')
@section('page_subtitle', 'Real-time fleet visibility, carrier delay analytics, and active route mapping')

@section('content')
<div class="space-y-6">

    <!-- Operational Banner / Greeting -->
    <div class="bg-gradient-to-r from-navy-900 via-navy-850 to-navy-900 rounded-2xl p-5 text-white shadow-lg border border-navy-800/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-cyan-500/20 text-cyan-300 border border-cyan-500/30">
                    <span class="w-1.5 h-1.5 rounded-full bg-cyan-400 animate-pulse mr-1.5"></span> LIVE MONITORING ACTIVE
                </span>
                <span class="text-xs text-slate-400">MySQL Database: <strong class="text-slate-300">nadia_cargotrace</strong></span>
            </div>
            <h2 class="text-lg sm:text-xl font-bold tracking-tight text-white mt-1">
                Selamat Datang, {{ Auth::user()->name }}
            </h2>
            <p class="text-xs text-slate-400 mt-0.5">
                Memantau {{ $totalShipments }} konsinyasi logistik global dengan {{ $openExceptionsCount }} kendala aktif yang memerlukan tindakan.
            </p>
        </div>

        <div class="flex items-center space-x-2">
            @if(!Auth::user()->isCustomer())
            <a href="{{ route('shipments.create') }}" class="inline-flex items-center space-x-2 bg-blue-600 hover:bg-blue-500 text-white px-4 py-2 rounded-xl text-xs font-bold transition shadow-md shadow-blue-600/30">
                <i class="fa-solid fa-plus text-xs"></i>
                <span>New Consignment</span>
            </a>
            @endif
            <a href="{{ route('reports.export') }}" class="inline-flex items-center space-x-1.5 bg-navy-800 hover:bg-navy-700 text-slate-200 px-3.5 py-2 rounded-xl text-xs font-semibold border border-navy-700 transition">
                <i class="fa-solid fa-file-arrow-down text-xs text-cyan-400"></i>
                <span>Export Report</span>
            </a>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- BARIS 1: 5 KARTU METRIK KPI (Grid 5 Kolom Sejajar) -->
    <!-- ========================================================================= -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <!-- 1. Total Shipments -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs hover:shadow-md transition-all duration-200 relative overflow-hidden group">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Shipments</span>
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-base group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-boxes-stacked"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline">
                <span class="text-3xl font-black text-slate-900 tracking-tight">{{ $totalShipments }}</span>
                <span class="ml-2 text-[11px] text-slate-400 font-medium">consignments</span>
            </div>
            <div class="mt-2.5 flex items-center text-[11px] text-blue-600 font-medium">
                <i class="fa-solid fa-arrow-trend-up mr-1 text-[10px]"></i>
                <span>All active fleet & archives</span>
            </div>
            <div class="absolute bottom-0 left-0 right-0 h-1 bg-blue-600 rounded-b-2xl"></div>
        </div>

        <!-- 2. In Transit -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs hover:shadow-md transition-all duration-200 relative overflow-hidden group">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">In Transit</span>
                <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center text-base group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-ship"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline">
                <span class="text-3xl font-black text-sky-600 tracking-tight">{{ $inTransitCount }}</span>
                <span class="ml-2 text-[11px] text-sky-600 font-medium">on the move</span>
            </div>
            <div class="mt-2.5 flex items-center text-[11px] text-sky-700 font-medium">
                <i class="fa-solid fa-compass mr-1 text-[10px]"></i>
                <span>En route across corridors</span>
            </div>
            <div class="absolute bottom-0 left-0 right-0 h-1 bg-sky-500 rounded-b-2xl"></div>
        </div>

        <!-- 3. Delivered -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs hover:shadow-md transition-all duration-200 relative overflow-hidden group">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Delivered</span>
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-base group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline">
                <span class="text-3xl font-black text-emerald-600 tracking-tight">{{ $deliveredCount }}</span>
                <span class="ml-2 text-[11px] text-emerald-600 font-medium">completed</span>
            </div>
            <div class="mt-2.5 flex items-center text-[11px] text-emerald-700 font-medium">
                <i class="fa-solid fa-check-double mr-1 text-[10px]"></i>
                <span>Verified arrival at hub</span>
            </div>
            <div class="absolute bottom-0 left-0 right-0 h-1 bg-emerald-500 rounded-b-2xl"></div>
        </div>

        <!-- 4. Delayed -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs hover:shadow-md transition-all duration-200 relative overflow-hidden group">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Delayed</span>
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-base group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline">
                <span class="text-3xl font-black text-amber-600 tracking-tight">{{ $delayedCount }}</span>
                <span class="ml-2 text-[11px] text-amber-600 font-medium">schedule adjusted</span>
            </div>
            <div class="mt-2.5 flex items-center text-[11px] text-amber-700 font-medium">
                <i class="fa-solid fa-triangle-exclamation mr-1 text-[10px]"></i>
                <span>ETA exceeded threshold</span>
            </div>
            <div class="absolute bottom-0 left-0 right-0 h-1 bg-amber-500 rounded-b-2xl"></div>
        </div>

        <!-- 5. Open Exceptions -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs hover:shadow-md transition-all duration-200 relative overflow-hidden group">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Open Exceptions</span>
                <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-base group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline">
                <span class="text-3xl font-black text-rose-600 tracking-tight">{{ $openExceptionsCount }}</span>
                <span class="ml-2 text-[11px] text-rose-600 font-medium">incidents</span>
            </div>
            <div class="mt-2.5 flex items-center text-[11px] text-rose-700 font-medium">
                <i class="fa-solid fa-bell mr-1 text-[10px]"></i>
                <span>Requires active resolution</span>
            </div>
            <div class="absolute bottom-0 left-0 right-0 h-1 bg-rose-500 rounded-b-2xl"></div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- BARIS 2: 3 WIDGET VISUALISASI SEJAJAR (Grid 3 Kolom Desktop: grid-cols-1 lg:grid-cols-3 gap-6) -->
    <!-- ========================================================================= -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-stretch">

        <!-- WIDGET 1: Shipments by Status (Bar Chart) -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs flex flex-col justify-between h-full">
            <div>
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div class="flex items-center space-x-2">
                        <div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-chart-column"></i>
                        </div>
                        <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Shipments by Status</h3>
                    </div>
                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-md bg-slate-100 text-slate-600">
                        {{ $totalShipments }} Total
                    </span>
                </div>
                <p class="text-[11px] text-slate-400 mt-2">Perbandingan jumlah status operasional kargo saat ini.</p>
            </div>

            <!-- Canvas Container -->
            <div class="py-4 relative h-64 flex items-center justify-center">
                <canvas id="statusBarChart"></canvas>
            </div>

            <!-- Mini Summary Legend -->
            <div class="grid grid-cols-2 gap-2 pt-3 border-t border-slate-100 text-[11px]">
                <div class="flex items-center justify-between p-2 rounded-lg bg-slate-50">
                    <span class="flex items-center text-slate-600"><span class="w-2 h-2 rounded-full bg-blue-600 mr-1.5"></span>In Transit</span>
                    <strong class="font-bold text-slate-900">{{ $inTransitCount }}</strong>
                </div>
                <div class="flex items-center justify-between p-2 rounded-lg bg-slate-50">
                    <span class="flex items-center text-slate-600"><span class="w-2 h-2 rounded-full bg-emerald-500 mr-1.5"></span>Delivered</span>
                    <strong class="font-bold text-slate-900">{{ $deliveredCount }}</strong>
                </div>
                <div class="flex items-center justify-between p-2 rounded-lg bg-slate-50">
                    <span class="flex items-center text-slate-600"><span class="w-2 h-2 rounded-full bg-amber-500 mr-1.5"></span>Delayed</span>
                    <strong class="font-bold text-slate-900">{{ $delayedCount }}</strong>
                </div>
                <div class="flex items-center justify-between p-2 rounded-lg bg-slate-50">
                    <span class="flex items-center text-slate-600"><span class="w-2 h-2 rounded-full bg-rose-500 mr-1.5"></span>Exceptions</span>
                    <strong class="font-bold text-slate-900">{{ $openExceptionsCount }}</strong>
                </div>
            </div>
        </div>

        <!-- WIDGET 2: Delay Rate by Carrier (Doughnut Chart dengan teks rata-rata di tengah) -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs flex flex-col justify-between h-full">
            <div>
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div class="flex items-center space-x-2">
                        <div class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-chart-pie"></i>
                        </div>
                        <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Delay Rate by Carrier</h3>
                    </div>
                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 border border-amber-200">
                        {{ $averageDelayRate }}% Avg
                    </span>
                </div>
                <p class="text-[11px] text-slate-400 mt-2">Tingkat persentase keterlambatan per operator ekspedisi.</p>
            </div>

            <!-- Doughnut Chart Container dengan Center KPI Text -->
            <div class="relative h-64 flex items-center justify-center my-1">
                <canvas id="carrierDelayChart"></canvas>
                <!-- Central Text in Doughnut -->
                <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                    <span class="text-2xl font-black text-slate-900 tracking-tight">{{ $averageDelayRate }}%</span>
                    <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider text-center px-4">Average Delay</span>
                </div>
            </div>

            <!-- Carrier Delay Breakdown List -->
            <div class="space-y-1.5 pt-3 border-t border-slate-100 max-h-36 overflow-y-auto content-scrollbar text-xs">
                @foreach($carrierStats as $cs)
                <div class="flex items-center justify-between p-1.5 rounded-lg hover:bg-slate-50 transition">
                    <div class="flex items-center space-x-2 truncate">
                        <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                        <span class="font-semibold text-slate-700 truncate">{{ $cs['name'] }}</span>
                        <span class="text-[10px] text-slate-400">({{ $cs['delayed'] }}/{{ $cs['total'] }})</span>
                    </div>
                    <span class="font-bold {{ $cs['rate'] > 20 ? 'text-rose-600' : ($cs['rate'] > 0 ? 'text-amber-600' : 'text-emerald-600') }}">
                        {{ $cs['rate'] }}%
                    </span>
                </div>
                @endforeach
            </div>
        </div>

        <!-- WIDGET 3: Shipment Map (Peta Interaktif Leaflet.js & OpenStreetMap) -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs flex flex-col justify-between h-full">
            <div>
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div class="flex items-center space-x-2">
                        <div class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-map-location-dot"></i>
                        </div>
                        <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Shipment Map</h3>
                    </div>
                    <span class="text-[10px] font-semibold text-slate-400 flex items-center">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5 animate-ping"></span> Live Routes
                    </span>
                </div>
                <p class="text-[11px] text-slate-400 mt-2">Posisi armada kargo aktif & garis koridor rute pelayaran.</p>
            </div>

            <!-- Map Container -->
            <div class="my-3 rounded-xl overflow-hidden border border-slate-200 shadow-inner relative flex-1 min-h-[250px]">
                <div id="shipment-leaflet-map" class="w-full h-full min-h-[250px] z-10"></div>
            </div>

            <!-- Map Quick Legend -->
            <div class="flex items-center justify-between pt-2 border-t border-slate-100 text-[10px] text-slate-500">
                <div class="flex items-center space-x-3">
                    <span class="flex items-center"><span class="w-2 h-2 rounded-full bg-sky-500 mr-1"></span> In Transit</span>
                    <span class="flex items-center"><span class="w-2 h-2 rounded-full bg-amber-500 mr-1"></span> Delayed</span>
                    <span class="flex items-center"><span class="w-2 h-2 rounded-full bg-rose-500 mr-1"></span> Hold</span>
                </div>
                <a href="{{ route('tracking.index') }}" class="font-bold text-blue-600 hover:text-blue-800">Full Map &rarr;</a>
            </div>
        </div>

    </div>

    <!-- ========================================================================= -->
    <!-- BARIS 3: TABEL "Recent Shipments" -->
    <!-- ========================================================================= -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <!-- Table Header & Controls -->
        <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-clock-rotate-left text-blue-600"></i> Recent Shipments
                </h3>
                <p class="text-xs text-slate-400 mt-0.5">5 pengiriman terbaru yang sedang berlangsung atau baru saja diselesaikan.</p>
            </div>

            <!-- Filter & Export Controls -->
            <div class="flex items-center space-x-2">
                <!-- Filter Dropdown Form -->
                <form action="{{ route('dashboard') }}" method="GET" class="flex items-center space-x-2">
                    <select name="status" onchange="this.form.submit()" class="text-xs px-2.5 py-1.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-white text-slate-700 font-medium focus:ring-2 focus:ring-blue-100 outline-none">
                        <option value="">All Status</option>
                        <option value="IN_TRANSIT" {{ request('status') === 'IN_TRANSIT' ? 'selected' : '' }}>In Transit</option>
                        <option value="DELIVERED" {{ request('status') === 'DELIVERED' ? 'selected' : '' }}>Delivered</option>
                        <option value="CUSTOMS_HOLD" {{ request('status') === 'CUSTOMS_HOLD' ? 'selected' : '' }}>Customs Hold</option>
                    </select>

                    <select name="carrier_id" onchange="this.form.submit()" class="text-xs px-2.5 py-1.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-white text-slate-700 font-medium focus:ring-2 focus:ring-blue-100 outline-none">
                        <option value="">All Carriers</option>
                        @foreach($carriersList as $cr)
                        <option value="{{ $cr->id }}" {{ request('carrier_id') == $cr->id ? 'selected' : '' }}>{{ $cr->name }}</option>
                        @endforeach
                    </select>
                </form>

                <!-- Export Button -->
                <a href="{{ route('shipments.export') }}" class="inline-flex items-center space-x-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 px-3 py-1.5 rounded-xl text-xs font-semibold transition border border-slate-200">
                    <i class="fa-solid fa-file-excel text-emerald-600 text-xs"></i>
                    <span>Export CSV</span>
                </a>
            </div>
        </div>

        <!-- Table Data -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 text-[10px] uppercase font-bold text-slate-400 border-b border-slate-100 tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5">Shipment No</th>
                        <th class="px-5 py-3.5">Customer</th>
                        <th class="px-5 py-3.5">Carrier</th>
                        <th class="px-5 py-3.5">Origin</th>
                        <th class="px-5 py-3.5">Destination</th>
                        <th class="px-5 py-3.5">ETA</th>
                        <th class="px-5 py-3.5 text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentShipments as $s)
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        <!-- Shipment No (Link to Detail) -->
                        <td class="px-5 py-3.5">
                            <a href="{{ route('shipments.show', $s->id) }}" class="font-bold text-blue-600 hover:text-blue-800 hover:underline flex items-center space-x-1.5">
                                <span>{{ $s->shipment_number }}</span>
                                <i class="fa-solid fa-arrow-up-right-from-square text-[9px] text-slate-400"></i>
                            </a>
                            <span class="text-[10px] text-slate-400 line-clamp-1 mt-0.5">{{ $s->cargo_type }}</span>
                        </td>

                        <!-- Customer -->
                        <td class="px-5 py-3.5 font-medium text-slate-800">
                            {{ $s->customer ? $s->customer->name : 'N/A' }}
                        </td>

                        <!-- Carrier -->
                        <td class="px-5 py-3.5">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-slate-100 text-slate-700">
                                {{ $s->carrier ? $s->carrier->name : 'N/A' }}
                            </span>
                        </td>

                        <!-- Origin -->
                        <td class="px-5 py-3.5">
                            <span class="font-semibold text-slate-700">{{ $s->origin ? $s->origin->city : '-' }}</span>
                            <span class="block text-[10px] text-slate-400">{{ $s->origin ? $s->origin->country : '' }}</span>
                        </td>

                        <!-- Destination -->
                        <td class="px-5 py-3.5">
                            <span class="font-semibold text-slate-700">{{ $s->destination ? $s->destination->city : '-' }}</span>
                            <span class="block text-[10px] text-slate-400">{{ $s->destination ? $s->destination->country : '' }}</span>
                        </td>

                        <!-- ETA -->
                        <td class="px-5 py-3.5 font-mono text-[11px]">
                            <span class="font-medium text-slate-800">{{ $s->estimated_arrival ? $s->estimated_arrival->format('d M Y H:i') : '-' }}</span>
                            @if($s->delay_status === 'DELAYED')
                            <span class="block text-amber-600 font-bold text-[10px]">+{{ $s->delay_duration_hours }}h Delay</span>
                            @else
                            <span class="block text-emerald-600 text-[10px] font-medium">On-Time</span>
                            @endif
                        </td>

                        <!-- Status Badge -->
                        <td class="px-5 py-3.5 text-right">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider
                                {{ $s->current_status === 'DELIVERED' ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' :
                                   ($s->current_status === 'IN_TRANSIT' ? ($s->delay_status === 'DELAYED' ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'bg-blue-100 text-blue-800 border border-blue-200') :
                                   ($s->current_status === 'CUSTOMS_HOLD' ? 'bg-rose-100 text-rose-800 border border-rose-200' : 'bg-slate-100 text-slate-700')) }}">
                                <span class="w-1.5 h-1.5 rounded-full mr-1.5
                                    {{ $s->current_status === 'DELIVERED' ? 'bg-emerald-500' :
                                       ($s->current_status === 'IN_TRANSIT' ? ($s->delay_status === 'DELAYED' ? 'bg-amber-500' : 'bg-blue-500') :
                                       ($s->current_status === 'CUSTOMS_HOLD' ? 'bg-rose-500' : 'bg-slate-400')) }}"></span>
                                {{ $s->current_status }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-5 py-8 text-center text-slate-400">
                            <i class="fa-solid fa-inbox text-2xl mb-1 text-slate-300"></i>
                            <p>Tidak ada data pengiriman kargo yang cocok.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Table Footer -->
        <div class="p-3 bg-slate-50 border-t border-slate-100 flex items-center justify-between text-xs text-slate-400">
            <span>Menampilkan 5 dari {{ $totalShipments }} konsinyasi terbaru</span>
            <a href="{{ route('shipments.index') }}" class="font-bold text-blue-600 hover:text-blue-800">
                Lihat Seluruh Daftar Shipments &rarr;
            </a>
        </div>
    </div>

</div>

{{-- DATA JSON UNTUK CHART & MAP --}}
<script type="application/json" id="data-status-bar">{!! $statusBarJson !!}</script>
<script type="application/json" id="data-carrier-labels">{!! $carrierLabelsJson !!}</script>
<script type="application/json" id="data-carrier-rates">{!! $carrierRatesJson !!}</script>
<script type="application/json" id="data-carrier-colors">{!! $carrierColorsJson !!}</script>
<script type="application/json" id="data-map-points">{!! $mapPointsJson !!}</script>
@endsection

@push('scripts')
<script>
    document.addEventListener("DOMContentLoaded", function () {
        const statusBarData = JSON.parse(document.getElementById('data-status-bar').textContent || '{}');
        const carrierLabels = JSON.parse(document.getElementById('data-carrier-labels').textContent || '[]');
        const carrierRates = JSON.parse(document.getElementById('data-carrier-rates').textContent || '[]');
        const carrierColors = JSON.parse(document.getElementById('data-carrier-colors').textContent || '[]');
        const mapPoints = JSON.parse(document.getElementById('data-map-points').textContent || '[]');

        // 1. WIDGET KIRI: Bar Chart (Shipments by Status)
        const barCanvas = document.getElementById('statusBarChart');
        if (barCanvas) {
            new Chart(barCanvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: Object.keys(statusBarData),
                    datasets: [{
                        label: 'Shipments',
                        data: Object.values(statusBarData),
                        backgroundColor: ['#2563EB', '#10B981', '#F59E0B', '#EF4444'],
                        borderRadius: 8,
                        barPercentage: 0.55,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0F172A',
                            titleFont: { size: 12, weight: 'bold' },
                            bodyFont: { size: 11 },
                            padding: 10,
                            cornerRadius: 8,
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { stepSize: 1, color: '#94A3B8', font: { size: 10 } },
                            grid: { color: '#F1F5F9' }
                        },
                        x: {
                            ticks: { color: '#64748B', font: { size: 10, weight: '600' } },
                            grid: { display: false }
                        }
                    }
                }
            });
        }

        // 2. WIDGET TENGAH: Doughnut Chart (Delay Rate by Carrier)
        const doughnutCanvas = document.getElementById('carrierDelayChart');
        if (doughnutCanvas) {
            new Chart(doughnutCanvas.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: carrierLabels,
                    datasets: [{
                        data: carrierRates,
                        backgroundColor: carrierColors.length ? carrierColors : ['#3B82F6', '#06B6D4', '#10B981', '#F59E0B', '#8B5CF6'],
                        borderWidth: 3,
                        borderColor: '#FFFFFF',
                        hoverOffset: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '72%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0F172A',
                            titleFont: { size: 12, weight: 'bold' },
                            bodyFont: { size: 11 },
                            padding: 10,
                            cornerRadius: 8,
                            callbacks: {
                                label: function(context) {
                                    return context.label + ': ' + context.parsed + '% Delay Rate';
                                }
                            }
                        }
                    }
                }
            });
        }

        // 3. WIDGET KANAN: Leaflet.js Map dengan Active Cargo Pin & Route Polyline
        const mapContainer = document.getElementById('shipment-leaflet-map');
        if (mapContainer && typeof L !== 'undefined') {
            const map = L.map('shipment-leaflet-map', {
                center: [20.0, 40.0],
                zoom: 2,
                zoomControl: true,
                scrollWheelZoom: true
            });

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 18,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            const boundsGroup = [];

            mapPoints.forEach(function (pt) {
                const isDelayed = pt.delay_status === 'DELAYED';
                const isHold = pt.status === 'CUSTOMS_HOLD';
                const color = isHold ? '#EF4444' : (isDelayed ? '#F59E0B' : '#0284C7');

                // Gambar Polylines Rute (A -> B -> C) jika ada koordinat rute
                if (pt.route_coords && pt.route_coords.length >= 2) {
                    const polyline = L.polyline(pt.route_coords, {
                        color: color,
                        weight: 2.5,
                        opacity: 0.7,
                        dashArray: isDelayed ? '5, 8' : null
                    }).addTo(map);
                }

                // Marker Titik Posisi Kargo Saat Ini
                const circle = L.circleMarker([pt.lat, pt.lng], {
                    radius: 7,
                    fillColor: color,
                    color: '#FFFFFF',
                    weight: 2.5,
                    opacity: 1,
                    fillOpacity: 0.95
                }).addTo(map);

                boundsGroup.push([pt.lat, pt.lng]);

                // Popup Detail Kargo Interaktif
                circle.bindPopup(`
                    <div style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 11px; min-width: 190px;">
                        <div style="font-weight: 800; color: #0F172A; font-size: 13px; margin-bottom: 4px; display: flex; align-items: center; justify-content: space-between;">
                            <span>${pt.shipment_number}</span>
                        </div>
                        <div style="color: #64748B; margin-bottom: 3px;"><strong>Cargo:</strong> ${pt.cargo}</div>
                        <div style="color: #64748B; margin-bottom: 3px;"><strong>Carrier:</strong> ${pt.carrier}</div>
                        <div style="color: #64748B; margin-bottom: 3px;"><strong>Route:</strong> ${pt.origin_name} &rarr; ${pt.dest_name}</div>
                        <div style="color: #64748B; margin-bottom: 6px;"><strong>Location:</strong> ${pt.location}</div>
                        <div style="display: flex; gap: 4px;">
                            <span style="background: ${color}; color: #fff; font-size: 9px; font-weight: 700; padding: 2px 6px; border-radius: 9999px;">
                                ${pt.status} ${isDelayed ? '(+' + pt.delay_duration_hours + 'h)' : ''}
                            </span>
                        </div>
                    </div>
                `);
            });

            if (boundsGroup.length > 0) {
                map.fitBounds(boundsGroup, { padding: [30, 30], maxZoom: 5 });
            }
        }
    });
</script>
@endpush

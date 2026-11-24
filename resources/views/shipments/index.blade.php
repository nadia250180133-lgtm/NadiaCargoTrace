@extends('layouts.app')

@section('title', 'Shipments Directory')
@section('page_title', 'Consignments & Shipments Directory')
@section('page_subtitle', 'Browse, search, and monitor global cargo visibility across maritime corridors')

@section('content')
<div class="space-y-6">
    <!-- Header Title & Action Buttons -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-boxes-packing text-blue-600"></i> Global Cargo Manifests
            </h2>
            <p class="text-xs text-slate-400 mt-0.5">Daftar konsinyasi aktif, verifikasi manifes barang, dan pembaruan rute logistik.</p>
        </div>

        <div class="flex items-center space-x-2">
            <a href="{{ route('shipments.export') }}" class="inline-flex items-center space-x-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 px-3.5 py-2 rounded-xl text-xs font-semibold border border-slate-200 transition">
                <i class="fa-solid fa-file-excel text-emerald-600 text-xs"></i>
                <span>Export CSV</span>
            </a>

            @if(!Auth::user()->isCustomer())
            <a href="{{ route('shipments.create') }}" class="inline-flex items-center space-x-2 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-xl text-xs font-bold transition shadow-md shadow-blue-600/25">
                <i class="fa-solid fa-plus"></i>
                <span>New Consignment</span>
            </a>
            @endif
        </div>
    </div>

    <!-- FILTER & SEARCH BAR -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
        <form action="{{ route('shipments.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <!-- Search Keyword -->
            <div class="lg:col-span-2">
                <label for="search" class="block text-xs font-bold text-slate-500 mb-1">Search Consignment</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text" name="search" id="search" value="{{ request('search') }}"
                        placeholder="Shipment No (e.g. SHP-2026-00101) or Cargo..."
                        class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50 focus:bg-white focus:ring-2 focus:ring-blue-100 outline-none">
                </div>
            </div>

            <!-- Filter Status -->
            <div>
                <label for="status" class="block text-xs font-bold text-slate-500 mb-1">Status</label>
                <select name="status" id="status" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50 focus:bg-white focus:ring-2 focus:ring-blue-100 outline-none">
                    <option value="">-- All Statuses --</option>
                    @foreach(['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'CUSTOMS_HOLD', 'DELIVERED', 'CANCELLED'] as $st)
                    <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Carrier -->
            <div>
                <label for="carrier_id" class="block text-xs font-bold text-slate-500 mb-1">Carrier Operator</label>
                <select name="carrier_id" id="carrier_id" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50 focus:bg-white focus:ring-2 focus:ring-blue-100 outline-none">
                    <option value="">-- All Carriers --</option>
                    @foreach($carriers as $c)
                    <option value="{{ $c->id }}" {{ request('carrier_id') == $c->id ? 'selected' : '' }}>{{ $c->name }} ({{ $c->code }})</option>
                    @endforeach
                </select>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 bg-navy-900 hover:bg-navy-950 text-white font-bold py-2 rounded-xl text-xs transition flex items-center justify-center gap-1.5 shadow-sm">
                    <i class="fa-solid fa-filter"></i> Apply
                </button>
                <a href="{{ route('shipments.index') }}" class="bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold px-3 py-2 rounded-xl text-xs transition flex items-center justify-center" title="Reset Filter">
                    <i class="fa-solid fa-arrows-rotate"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- TABLE OF SHIPMENTS -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 text-[10px] uppercase font-bold text-slate-400 border-b border-slate-100 tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5">Shipment Number</th>
                        <th class="px-5 py-3.5">Customer</th>
                        <th class="px-5 py-3.5">Carrier</th>
                        <th class="px-5 py-3.5">Route & Commodity</th>
                        <th class="px-5 py-3.5">Expected vs ETA</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-center">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($shipments as $shipment)
                    <tr class="hover:bg-slate-50/80 transition">
                        <!-- Shipment Number -->
                        <td class="px-5 py-3.5 font-bold text-blue-600">
                            <a href="{{ route('shipments.show', $shipment->id) }}" class="hover:underline flex items-center gap-1.5">
                                <span>{{ $shipment->shipment_number }}</span>
                                <i class="fa-solid fa-arrow-up-right-from-square text-[9px] text-slate-400"></i>
                            </a>
                            <span class="block text-[10px] text-slate-400 font-normal mt-0.5">Created: {{ $shipment->created_at->format('d M Y') }}</span>
                        </td>

                        <!-- Customer -->
                        <td class="px-5 py-3.5 font-medium text-slate-800">
                            {{ $shipment->customer ? $shipment->customer->name : '-' }}
                        </td>

                        <!-- Carrier -->
                        <td class="px-5 py-3.5">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-slate-100 text-slate-700">
                                {{ $shipment->carrier ? $shipment->carrier->name : '-' }}
                            </span>
                        </td>

                        <!-- Route & Commodity -->
                        <td class="px-5 py-3.5">
                            <div class="font-semibold text-slate-800">
                                {{ $shipment->origin ? $shipment->origin->city : '-' }} &rarr; 
                                {{ $shipment->destination ? $shipment->destination->city : '-' }}
                            </div>
                            <div class="text-[11px] text-slate-400 mt-0.5">{{ $shipment->cargo_type }}</div>
                        </td>

                        <!-- Expected vs ETA -->
                        <td class="px-5 py-3.5 font-mono text-[11px]">
                            <div class="text-slate-700">
                                ETA: <strong>{{ $shipment->estimated_arrival ? $shipment->estimated_arrival->format('d M Y H:i') : '-' }}</strong>
                            </div>
                            @if($shipment->delay_status === 'DELAYED')
                            <span class="inline-block mt-0.5 px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                +{{ $shipment->delay_duration_hours }}h Late
                            </span>
                            @else
                            <span class="text-[10px] text-emerald-600 font-semibold block mt-0.5">On Schedule</span>
                            @endif
                        </td>

                        <!-- Status Badge -->
                        <td class="px-5 py-3.5">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider
                                {{ $shipment->current_status === 'DELIVERED' ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' :
                                   ($shipment->current_status === 'IN_TRANSIT' ? ($shipment->delay_status === 'DELAYED' ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'bg-blue-100 text-blue-800 border border-blue-200') :
                                   ($shipment->current_status === 'CUSTOMS_HOLD' ? 'bg-rose-100 text-rose-800 border border-rose-200' : 'bg-slate-100 text-slate-700')) }}">
                                {{ $shipment->current_status }}
                            </span>
                        </td>

                        <!-- Action -->
                        <td class="px-5 py-3.5 text-center">
                            <a href="{{ route('shipments.show', $shipment->id) }}" class="inline-flex items-center space-x-1 bg-blue-50 hover:bg-blue-600 text-blue-600 hover:text-white px-3 py-1.5 rounded-lg text-xs font-bold transition">
                                <i class="fa-solid fa-eye text-[11px]"></i>
                                <span>Detail</span>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-slate-400">
                            <i class="fa-solid fa-boxes-stacked text-3xl mb-2 text-slate-300"></i>
                            <p>Tidak ada pengiriman kargo yang cocok dengan filter pencarian.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="p-4 border-t border-slate-100">
            {{ $shipments->links() }}
        </div>
    </div>
</div>
@endsection

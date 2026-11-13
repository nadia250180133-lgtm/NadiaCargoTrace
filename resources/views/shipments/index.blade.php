@extends('layouts.app')

@section('title', 'Shipments Directory')

@section('content')
<div class="space-y-6">
    <!-- Header Title & Action Button -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-boxes-packing text-brand-600"></i> Consignments & Shipments Directory
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Browse, search, and monitor global cargo visibility across maritime corridors.
            </p>
        </div>

        @if(!Auth::user()->isCustomer())
        <div>
            <a href="{{ route('shipments.create') }}" class="inline-flex items-center space-x-2 bg-brand-700 hover:bg-brand-800 text-white px-4 py-2.5 rounded-xl text-sm font-semibold transition shadow-md shadow-brand-700/20">
                <i class="fa-solid fa-plus"></i>
                <span>New Consignment</span>
            </a>
        </div>
        @endif
    </div>

    <!-- FILTER & SEARCH BAR (Slide 10) -->
    <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm">
        <form action="{{ route('shipments.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <!-- Search Keyword -->
            <div class="lg:col-span-2">
                <label for="search" class="block text-xs font-semibold text-slate-500 mb-1">Search Consignment</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text" name="search" id="search" value="{{ request('search') }}"
                        placeholder="Shipment No (e.g. NCT-202611-0001) or Commodity..."
                        class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-200 text-xs focus:border-brand-500 focus:ring-2 focus:ring-brand-100 outline-none">
                </div>
            </div>

            <!-- Filter Status Lifecycle -->
            <div>
                <label for="status" class="block text-xs font-semibold text-slate-500 mb-1">Status</label>
                <select name="status" id="status" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:border-brand-500 focus:ring-2 focus:ring-brand-100 outline-none">
                    <option value="">-- All Statuses --</option>
                    @foreach(['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'CUSTOMS_HOLD', 'DELIVERED', 'CANCELLED'] as $st)
                    <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Carrier -->
            <div>
                <label for="carrier_id" class="block text-xs font-semibold text-slate-500 mb-1">Carrier Operator</label>
                <select name="carrier_id" id="carrier_id" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:border-brand-500 focus:ring-2 focus:ring-brand-100 outline-none">
                    <option value="">-- All Carriers --</option>
                    @foreach($carriers as $c)
                    <option value="{{ $c->id }}" {{ request('carrier_id') == $c->id ? 'selected' : '' }}>{{ $c->name }} ({{ $c->code }})</option>
                    @endforeach
                </select>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 bg-slate-800 hover:bg-slate-900 text-white font-semibold py-2 rounded-xl text-xs transition flex items-center justify-center gap-1.5 shadow-sm">
                    <i class="fa-solid fa-filter"></i> Apply Filter
                </button>
                <a href="{{ route('shipments.index') }}" class="bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold px-3 py-2 rounded-xl text-xs transition flex items-center justify-center" title="Reset Filter">
                    <i class="fa-solid fa-arrows-rotate"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- TABLE OF SHIPMENTS -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="bg-slate-50 text-xs uppercase font-semibold text-slate-500 border-b border-slate-100">
                    <tr>
                        <th class="px-6 py-4">Shipment Number</th>
                        <th class="px-6 py-4">Customer</th>
                        <th class="px-6 py-4">Carrier & Vessel</th>
                        <th class="px-6 py-4">Route & Cargo</th>
                        <th class="px-6 py-4">Expected vs ETA</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4 text-center">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($shipments as $shipment)
                    <tr class="hover:bg-slate-50/80 transition">
                        <!-- Shipment Number -->
                        <td class="px-6 py-4 font-bold text-brand-700">
                            {{ $shipment->shipment_number }}
                            <span class="block text-[11px] text-slate-400 font-normal">Created: {{ $shipment->created_at->format('d M Y') }}</span>
                        </td>

                        <!-- Customer -->
                        <td class="px-6 py-4 font-medium text-slate-800">
                            {{ $shipment->customer ? $shipment->customer->name : '-' }}
                        </td>

                        <!-- Carrier -->
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-slate-100 text-slate-800">
                                {{ $shipment->carrier ? $shipment->carrier->name : '-' }}
                            </span>
                        </td>

                        <!-- Route & Cargo -->
                        <td class="px-6 py-4 text-xs">
                            <div class="font-semibold text-slate-800">
                                {{ $shipment->origin ? $shipment->origin->city : '-' }} &rarr; 
                                {{ $shipment->destination ? $shipment->destination->city : '-' }}
                            </div>
                            <div class="text-[11px] text-slate-400">
                                {{ $shipment->cargo_type }} • {{ number_format($shipment->weight) }} kg
                            </div>
                        </td>

                        <!-- ETA & Delay -->
                        <td class="px-6 py-4 text-xs">
                            <div class="font-mono text-slate-700">
                                ETA: {{ $shipment->estimated_arrival ? $shipment->estimated_arrival->format('d M Y') : '-' }}
                            </div>
                            @if($shipment->delay_status === 'DELAYED')
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-rose-50 text-rose-600 border border-rose-200 mt-1">
                                <i class="fa-solid fa-triangle-exclamation mr-1"></i> +{{ $shipment->delay_duration_hours }}h Late
                            </span>
                            @else
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-600 border border-emerald-200 mt-1">
                                <i class="fa-solid fa-check mr-1"></i> On-Time
                            </span>
                            @endif
                        </td>

                        <!-- Current Status -->
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold
                                {{ $shipment->current_status === 'DELIVERED' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' :
                                   ($shipment->current_status === 'IN_TRANSIT' ? 'bg-cyan-50 text-cyan-700 border border-cyan-200' :
                                   ($shipment->current_status === 'CUSTOMS_HOLD' ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-slate-100 text-slate-700')) }}">
                                {{ $shipment->current_status }}
                            </span>
                        </td>

                        <!-- Action Link ke shipments.show -->
                        <td class="px-6 py-4 text-center">
                            <a href="{{ route('shipments.show', $shipment->id) }}" class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-50 text-brand-700 hover:bg-brand-100 transition border border-brand-200">
                                <span>Track</span>
                                <i class="fa-solid fa-arrow-right ml-1 text-[10px]"></i>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-slate-400">
                            <i class="fa-solid fa-box-open text-4xl mb-3 block text-slate-300"></i>
                            Tidak ada data kargo yang sesuai dengan filter pencarian.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- SERVER-SIDE PAGINATION LINKS (Slide 10) -->
        <div class="px-6 py-4 border-t border-slate-100 bg-slate-50">
            {{ $shipments->links() }}
        </div>
    </div>
</div>
@endsection
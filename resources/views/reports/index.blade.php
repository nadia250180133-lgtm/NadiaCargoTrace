@extends('layouts.app')

@section('title', 'Reports & Analytics')
@section('page_title', 'Analytics & Reports Center')
@section('page_subtitle', 'Consolidated freight volume telemetry, carrier reliability audit, and export manifest data')

@section('content')
<div class="space-y-6">

    <!-- Header Actions & Download Button -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-file-waveform text-blue-600"></i> Freight Intelligence & Audit Center
            </h2>
            <p class="text-xs text-slate-400 mt-0.5">Ekspor rekapitulasi data konsinyasi dan evaluasi performa SLA logistik.</p>
        </div>

        <a href="{{ route('reports.export') }}" class="inline-flex items-center space-x-2 bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2.5 rounded-xl text-xs font-bold transition shadow-md shadow-emerald-600/20">
            <i class="fa-solid fa-file-excel text-sm"></i>
            <span>Download Full CSV Dataset</span>
        </a>
    </div>

    <!-- 4 Core Logistics Metrics -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Total Consignments -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Total Consignments</span>
            <div class="mt-2 flex items-baseline">
                <span class="text-3xl font-black text-slate-900">{{ $totalConsignments }}</span>
                <span class="ml-2 text-xs text-slate-400">shipments</span>
            </div>
            <span class="text-[11px] text-blue-600 font-semibold block mt-1">100% Captured</span>
        </div>

        <!-- Total Weight -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Gross Freight Weight</span>
            <div class="mt-2 flex items-baseline">
                <span class="text-3xl font-black text-slate-900">{{ number_format($totalWeightKg / 1000, 1) }}</span>
                <span class="ml-2 text-xs text-slate-400">Metric Tons</span>
            </div>
            <span class="text-[11px] text-slate-400 block mt-1">{{ number_format($totalWeightKg) }} kg net</span>
        </div>

        <!-- Total Volume -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Container Volume</span>
            <div class="mt-2 flex items-baseline">
                <span class="text-3xl font-black text-slate-900">{{ number_format($totalVolumeCbm, 1) }}</span>
                <span class="ml-2 text-xs text-slate-400">CBM</span>
            </div>
            <span class="text-[11px] text-slate-400 block mt-1">TEU equivalent capacity</span>
        </div>

        <!-- On-Time Reliability Rate -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">On-Time Performance</span>
            <div class="mt-2 flex items-baseline">
                <span class="text-3xl font-black text-emerald-600">{{ $onTimePercentage }}%</span>
                <span class="ml-2 text-xs text-emerald-600 font-semibold">SLA met</span>
            </div>
            <span class="text-[11px] text-slate-400 block mt-1">Target baseline: 85%</span>
        </div>
    </div>

    <!-- Carrier Performance Summary Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-table-list text-blue-600"></i> Ekspedisi On-Time Reliability Audit
            </h3>
            <span class="text-[11px] text-slate-400">Real-time database aggregated</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 text-[10px] uppercase font-bold text-slate-400 border-b border-slate-100 tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5">Carrier Partner</th>
                        <th class="px-5 py-3.5">Code</th>
                        <th class="px-5 py-3.5">Total Shipments</th>
                        <th class="px-5 py-3.5">Delivered</th>
                        <th class="px-5 py-3.5">Delayed</th>
                        <th class="px-5 py-3.5">On-Time Score (OTP)</th>
                        <th class="px-5 py-3.5 text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($carrierSummary as $cs)
                    <tr class="hover:bg-slate-50 transition">
                        <td class="px-5 py-3.5 font-bold text-slate-800">{{ $cs['name'] }}</td>
                        <td class="px-5 py-3.5 font-mono text-[11px] text-slate-500">{{ $cs['code'] }}</td>
                        <td class="px-5 py-3.5 font-semibold text-slate-800">{{ $cs['total'] }}</td>
                        <td class="px-5 py-3.5 text-emerald-600 font-semibold">{{ $cs['delivered'] }}</td>
                        <td class="px-5 py-3.5 text-amber-600 font-semibold">{{ $cs['delayed'] }}</td>
                        <td class="px-5 py-3.5">
                            <div class="flex items-center space-x-2">
                                <div class="w-24 bg-slate-100 rounded-full h-2 overflow-hidden">
                                    <div class="h-2 rounded-full {{ $cs['otp'] >= 80 ? 'bg-emerald-500' : ($cs['otp'] >= 60 ? 'bg-amber-500' : 'bg-rose-500') }}" style="width: {{ $cs['otp'] }}%"></div>
                                </div>
                                <span class="font-bold text-slate-800">{{ $cs['otp'] }}%</span>
                            </div>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold
                                {{ $cs['otp'] >= 80 ? 'bg-emerald-100 text-emerald-800' : ($cs['otp'] >= 60 ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800') }}">
                                {{ $cs['otp'] >= 80 ? 'EXCELLENT' : ($cs['otp'] >= 60 ? 'AVERAGE' : 'NEEDS IMPROVEMENT') }}
                            </span>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection

@extends('layouts.app')

@section('title', 'Carriers & Logistics Partners')
@section('page_title', 'Carriers & Logistics Partners')
@section('page_subtitle', 'Global maritime shipping lines, intermodal freight operators, and on-time reliability metrics')

@section('content')
<div class="space-y-6">

    <!-- Header Summary -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-ship text-blue-600"></i> Partner Carrier Performance Directory
            </h2>
            <p class="text-xs text-slate-400 mt-0.5">Pemeringkatan efisiensi jadwal dan ketepatan waktu pengiriman ekspedisi rekanan.</p>
        </div>
        <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
            {{ count($carrierData) }} Active Carriers
        </span>
    </div>

    <!-- Carrier Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        @foreach($carrierData as $c)
        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-xs hover:shadow-md transition flex flex-col justify-between">
            <div>
                <!-- Top Header: Logo/Icon, Name & Code -->
                <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                    <div class="flex items-center space-x-3">
                        <div class="w-12 h-12 rounded-xl bg-gradient-to-tr from-slate-900 to-blue-900 text-white font-bold text-sm flex items-center justify-center shadow-md shadow-slate-900/10">
                            {{ $c['carrier']->code }}
                        </div>
                        <div>
                            <h3 class="text-base font-extrabold text-slate-900">{{ $c['carrier']->name }}</h3>
                            <span class="text-[11px] text-slate-400 font-mono">SCAC / Code: {{ $c['carrier']->code }}</span>
                        </div>
                    </div>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span> Verified Fleet
                    </span>
                </div>

                <!-- On-Time Performance (OTP) Progress Bar -->
                <div class="my-4 p-4 rounded-xl bg-slate-50 border border-slate-100">
                    <div class="flex items-center justify-between mb-1.5 text-xs">
                        <span class="font-bold text-slate-700">On-Time Performance (OTP)</span>
                        <span class="font-extrabold {{ $c['on_time_rate'] >= 85 ? 'text-emerald-600' : ($c['on_time_rate'] >= 70 ? 'text-amber-600' : 'text-rose-600') }}">
                            {{ $c['on_time_rate'] }}%
                        </span>
                    </div>
                    <div class="w-full bg-slate-200 rounded-full h-2.5 overflow-hidden">
                        <div class="h-2.5 rounded-full transition-all duration-500 {{ $c['on_time_rate'] >= 85 ? 'bg-emerald-500' : ($c['on_time_rate'] >= 70 ? 'bg-amber-500' : 'bg-rose-500') }}"
                            style="width: {{ $c['on_time_rate'] }}%"></div>
                    </div>
                    <div class="flex items-center justify-between mt-2 text-[10px] text-slate-400">
                        <span>Reliability Benchmark</span>
                        <span>Delay Rate: <strong class="text-slate-600">{{ $c['delay_rate'] }}%</strong></span>
                    </div>
                </div>

                <!-- 4 Statistics Metrics -->
                <div class="grid grid-cols-4 gap-2 text-center text-xs">
                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                        <span class="text-[9px] font-bold text-slate-400 uppercase block">Total</span>
                        <strong class="text-sm font-black text-slate-900 mt-0.5 block">{{ $c['total'] }}</strong>
                    </div>
                    <div class="p-2.5 rounded-xl bg-sky-50 border border-sky-100">
                        <span class="text-[9px] font-bold text-sky-600 uppercase block">Active</span>
                        <strong class="text-sm font-black text-sky-700 mt-0.5 block">{{ $c['active'] }}</strong>
                    </div>
                    <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-100">
                        <span class="text-[9px] font-bold text-emerald-600 uppercase block">Delivered</span>
                        <strong class="text-sm font-black text-emerald-700 mt-0.5 block">{{ $c['delivered'] }}</strong>
                    </div>
                    <div class="p-2.5 rounded-xl bg-amber-50 border border-amber-100">
                        <span class="text-[9px] font-bold text-amber-600 uppercase block">Delayed</span>
                        <strong class="text-sm font-black text-amber-700 mt-0.5 block">{{ $c['delayed'] }}</strong>
                    </div>
                </div>
            </div>

            <!-- Contact & Filter Links -->
            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <div class="flex items-center space-x-3 text-[11px]">
                    <span class="flex items-center"><i class="fa-solid fa-phone mr-1 text-slate-400"></i>{{ $c['carrier']->phone ?? '-' }}</span>
                    <span class="hidden sm:flex items-center"><i class="fa-solid fa-envelope mr-1 text-slate-400"></i>{{ $c['carrier']->email ?? '-' }}</span>
                </div>
                <a href="{{ route('shipments.index', ['carrier_id' => $c['carrier']->id]) }}" class="font-bold text-blue-600 hover:text-blue-800 text-[11px]">
                    Lihat Kargo &rarr;
                </a>
            </div>
        </div>
        @endforeach
    </div>

</div>
@endsection

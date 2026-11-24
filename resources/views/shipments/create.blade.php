@extends('layouts.app')

@section('title', 'Create New Consignment')
@section('page_title', 'Register New Consignment')
@section('page_subtitle', 'Initialize cargo booking, carrier allocation, and customs manifest')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header Page -->
    <div class="flex items-center justify-between">
        <div>
            <div class="flex items-center space-x-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('shipments.index') }}" class="hover:text-brand-600 transition flex items-center">
                    <i class="fa-solid fa-arrow-left mr-1"></i> Shipments Directory
                </a>
                <span>/</span>
                <span class="font-bold text-slate-800">New Booking</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-ship text-brand-600"></i> Register New Consignment
            </h1>
        </div>
    </div>

    <!-- FORM CARD -->
    <div class="bg-white rounded-2xl border border-slate-100 p-8 shadow-sm">
        <form action="{{ route('shipments.store') }}" method="POST" class="space-y-6">
            @csrf

            <!-- Section 1: Customer & Carrier -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pb-6 border-b border-slate-100">
                <div>
                    <label for="customer_id" class="block text-xs font-semibold text-slate-600 uppercase mb-2">Customer (Consignee / Shipper)</label>
                    <select name="customer_id" id="customer_id" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-100 outline-none">
                        <option value="">-- Pilih Akun Customer --</option>
                        @foreach($customers as $cust)
                        <option value="{{ $cust->id }}" {{ old('customer_id') == $cust->id ? 'selected' : '' }}>{{ $cust->name }} ({{ $cust->email }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="carrier_id" class="block text-xs font-semibold text-slate-600 uppercase mb-2">Carrier Operator</label>
                    <select name="carrier_id" id="carrier_id" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-100 outline-none">
                        <option value="">-- Pilih Operator Logistik --</option>
                        @foreach($carriers as $c)
                        <option value="{{ $c->id }}" {{ old('carrier_id') == $c->id ? 'selected' : '' }}>{{ $c->name }} ({{ $c->code }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Section 2: Route Origin & Destination -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pb-6 border-b border-slate-100">
                <div>
                    <label for="origin_id" class="block text-xs font-semibold text-slate-600 uppercase mb-2">Origin Port (Pelabuhan Asal)</label>
                    <select name="origin_id" id="origin_id" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-100 outline-none">
                        <option value="">-- Pilih Pelabuhan Asal --</option>
                        @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" {{ old('origin_id') == $loc->id ? 'selected' : '' }}>{{ $loc->name }} ({{ $loc->city }}, {{ $loc->country }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="destination_id" class="block text-xs font-semibold text-slate-600 uppercase mb-2">Destination Port (Pelabuhan Tujuan)</label>
                    <select name="destination_id" id="destination_id" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-100 outline-none">
                        <option value="">-- Pilih Pelabuhan Tujuan --</option>
                        @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" {{ old('destination_id') == $loc->id ? 'selected' : '' }}>{{ $loc->name }} ({{ $loc->city }}, {{ $loc->country }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Section 3: Cargo Details & Specs -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 pb-6 border-b border-slate-100">
                <div>
                    <label for="cargo_type" class="block text-xs font-semibold text-slate-600 uppercase mb-2">Cargo Commodity</label>
                    <input type="text" name="cargo_type" id="cargo_type" required value="{{ old('cargo_type') }}"
                        placeholder="e.g. Industrial Automation Parts"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-100 outline-none">
                </div>

                <div>
                    <label for="weight" class="block text-xs font-semibold text-slate-600 uppercase mb-2">Total Gross Weight (kg)</label>
                    <input type="number" step="0.01" name="weight" id="weight" required value="{{ old('weight') }}"
                        placeholder="e.g. 15000"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-100 outline-none">
                </div>

                <div>
                    <label for="volume" class="block text-xs font-semibold text-slate-600 uppercase mb-2">Volume (CBM / m&sup3;)</label>
                    <input type="number" step="0.01" name="volume" id="volume" required value="{{ old('volume') }}"
                        placeholder="e.g. 45.5"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-100 outline-none">
                </div>
            </div>

            <!-- Section 4: Schedule Dates -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pb-6 border-b border-slate-100">
                <div>
                    <label for="expected_departure" class="block text-xs font-semibold text-slate-600 uppercase mb-2">Expected Departure (ETD)</label>
                    <input type="datetime-local" name="expected_departure" id="expected_departure" required value="{{ old('expected_departure') }}"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-100 outline-none">
                </div>

                <div>
                    <label for="expected_arrival" class="block text-xs font-semibold text-slate-600 uppercase mb-2">Expected Arrival (SLA Delivery Target)</label>
                    <input type="datetime-local" name="expected_arrival" id="expected_arrival" required value="{{ old('expected_arrival') }}"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-100 outline-none">
                </div>
            </div>

            <!-- Submit Button -->
            <div class="flex items-center justify-end space-x-3 pt-2">
                <a href="{{ route('shipments.index') }}" class="px-5 py-2.5 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 transition">
                    Batal
                </a>
                <button type="submit" class="bg-brand-700 hover:bg-brand-800 text-white px-6 py-2.5 rounded-xl text-sm font-semibold transition shadow-lg shadow-brand-700/20">
                    <i class="fa-solid fa-plus mr-1.5"></i> Buat Kargo & Terbitkan Nomor
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
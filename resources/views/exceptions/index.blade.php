@extends('layouts.app')

@section('title', 'Exceptions & Incident Management')
@section('page_title', 'Exceptions & Incident Management')
@section('page_subtitle', 'Triage, investigate, and resolve supply chain bottlenecks and cargo holds')

@section('content')
<div class="space-y-6">

    <!-- KPI Cards Row -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Open Exceptions -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Open Incidents</span>
                <span class="text-2xl font-black text-rose-600 mt-1 block">{{ $totalOpen }}</span>
                <span class="text-[11px] text-slate-400">Needs immediate review</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-base">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
        </div>

        <!-- Investigating -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Investigating</span>
                <span class="text-2xl font-black text-amber-600 mt-1 block">{{ $totalInvestigating }}</span>
                <span class="text-[11px] text-slate-400">In coordination with carrier</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-base">
                <i class="fa-solid fa-magnifying-glass"></i>
            </div>
        </div>

        <!-- High Severity -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">High Severity</span>
                <span class="text-2xl font-black text-purple-600 mt-1 block">{{ $totalHighSeverity }}</span>
                <span class="text-[11px] text-slate-400">> 24h Delay impact</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-base">
                <i class="fa-solid fa-radiation"></i>
            </div>
        </div>

        <!-- Resolved -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Resolved</span>
                <span class="text-2xl font-black text-emerald-600 mt-1 block">{{ $totalResolved }}</span>
                <span class="text-[11px] text-slate-400">Successfully cleared</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-base">
                <i class="fa-solid fa-circle-check"></i>
            </div>
        </div>
    </div>

    <!-- Filters & Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <!-- Filter Bar -->
        <div class="p-5 border-b border-slate-100 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-shield-virus text-rose-600"></i> Active Exceptions Register
                </h3>
                <p class="text-xs text-slate-400 mt-0.5">Daftar insiden bea cukai, cuaca ekstrem, dan kemacetan dermaga.</p>
            </div>

            <!-- Filter Dropdowns -->
            <form action="{{ route('exceptions.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                <select name="severity" onchange="this.form.submit()" class="text-xs px-2.5 py-1.5 rounded-xl border border-slate-200 bg-slate-50 outline-none">
                    <option value="">All Severities</option>
                    <option value="HIGH" {{ request('severity') === 'HIGH' ? 'selected' : '' }}>High Severity</option>
                    <option value="MEDIUM" {{ request('severity') === 'MEDIUM' ? 'selected' : '' }}>Medium Severity</option>
                    <option value="LOW" {{ request('severity') === 'LOW' ? 'selected' : '' }}>Low Severity</option>
                </select>

                <select name="status" onchange="this.form.submit()" class="text-xs px-2.5 py-1.5 rounded-xl border border-slate-200 bg-slate-50 outline-none">
                    <option value="">All Statuses</option>
                    <option value="OPEN" {{ request('status') === 'OPEN' ? 'selected' : '' }}>Open</option>
                    <option value="INVESTIGATING" {{ request('status') === 'INVESTIGATING' ? 'selected' : '' }}>Investigating</option>
                    <option value="RESOLVED" {{ request('status') === 'RESOLVED' ? 'selected' : '' }}>Resolved</option>
                </select>

                <select name="type" onchange="this.form.submit()" class="text-xs px-2.5 py-1.5 rounded-xl border border-slate-200 bg-slate-50 outline-none">
                    <option value="">All Types</option>
                    <option value="CUSTOMS_HOLD" {{ request('type') === 'CUSTOMS_HOLD' ? 'selected' : '' }}>Customs Hold</option>
                    <option value="WEATHER_DELAY" {{ request('type') === 'WEATHER_DELAY' ? 'selected' : '' }}>Weather Delay</option>
                    <option value="PORT_CONGESTION" {{ request('type') === 'PORT_CONGESTION' ? 'selected' : '' }}>Port Congestion</option>
                    <option value="DOCUMENTATION_ISSUE" {{ request('type') === 'DOCUMENTATION_ISSUE' ? 'selected' : '' }}>Documentation</option>
                </select>
            </form>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 text-[10px] uppercase font-bold text-slate-400 border-b border-slate-100 tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5">Shipment No</th>
                        <th class="px-5 py-3.5">Type</th>
                        <th class="px-5 py-3.5">Severity</th>
                        <th class="px-5 py-3.5">Incident Description</th>
                        <th class="px-5 py-3.5">Detected</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($exceptions as $ex)
                    <tr class="hover:bg-slate-50/80 transition">
                        <!-- Shipment -->
                        <td class="px-5 py-3.5">
                            @if($ex->shipment)
                            <a href="{{ route('shipments.show', $ex->shipment->id) }}" class="font-bold text-blue-600 hover:text-blue-800 hover:underline">
                                {{ $ex->shipment->shipment_number }}
                            </a>
                            <span class="block text-[10px] text-slate-400">{{ $ex->shipment->carrier ? $ex->shipment->carrier->name : '' }}</span>
                            @else
                            <span class="text-slate-400">N/A</span>
                            @endif
                        </td>

                        <!-- Type Badge -->
                        <td class="px-5 py-3.5">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold
                                {{ $ex->type === 'CUSTOMS_HOLD' ? 'bg-rose-100 text-rose-800' :
                                   ($ex->type === 'WEATHER_DELAY' ? 'bg-sky-100 text-sky-800' :
                                   ($ex->type === 'PORT_CONGESTION' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700')) }}">
                                {{ $ex->type }}
                            </span>
                        </td>

                        <!-- Severity -->
                        <td class="px-5 py-3.5">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase
                                {{ $ex->severity === 'HIGH' ? 'bg-rose-50 text-rose-600 border border-rose-200' :
                                   ($ex->severity === 'MEDIUM' ? 'bg-amber-50 text-amber-600 border border-amber-200' : 'bg-slate-50 text-slate-600 border border-slate-200') }}">
                                {{ $ex->severity }}
                            </span>
                        </td>

                        <!-- Description & Resolution Notes -->
                        <td class="px-5 py-3.5 max-w-xs">
                            <p class="font-medium text-slate-800 line-clamp-2">{{ $ex->description }}</p>
                            @if($ex->resolution_notes)
                            <p class="text-[10px] text-emerald-700 font-semibold mt-1">
                                <i class="fa-solid fa-check-circle mr-1"></i>Resolution: {{ $ex->resolution_notes }}
                            </p>
                            @endif
                        </td>

                        <!-- Detected At -->
                        <td class="px-5 py-3.5 text-[11px] text-slate-500 whitespace-nowrap">
                            {{ $ex->detected_at ? $ex->detected_at->format('d M Y H:i') : $ex->created_at->format('d M Y H:i') }}
                            <span class="block text-[10px] text-slate-400">{{ $ex->created_at->diffForHumans() }}</span>
                        </td>

                        <!-- Status Badge -->
                        <td class="px-5 py-3.5">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase
                                {{ $ex->status === 'RESOLVED' ? 'bg-emerald-100 text-emerald-800' :
                                   ($ex->status === 'INVESTIGATING' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800') }}">
                                {{ $ex->status }}
                            </span>
                        </td>

                        <!-- Actions -->
                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                            @if($ex->status !== 'RESOLVED' && !Auth::user()->isCustomer())
                            <button onclick="openResolveModal('{{ $ex->id }}', '{{ $ex->type }}', '{{ $ex->shipment ? $ex->shipment->shipment_number : '' }}')"
                                class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] shadow-xs transition">
                                <i class="fa-solid fa-check text-[10px]"></i>
                                <span>Resolve</span>
                            </button>
                            @elseif($ex->status === 'RESOLVED')
                            <span class="text-[11px] text-emerald-600 font-semibold"><i class="fa-solid fa-circle-check"></i> Cleared</span>
                            @else
                            <span class="text-[11px] text-slate-400">Monitoring</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-5 py-8 text-center text-slate-400">
                            <i class="fa-solid fa-check-double text-2xl mb-1 text-slate-300"></i>
                            <p>Tidak ada insiden kargo dalam kategori ini.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="p-4 border-t border-slate-100">
            {{ $exceptions->links() }}
        </div>
    </div>

</div>

<!-- Resolve Exception Modal -->
<div id="resolve-modal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-100 animate-in fade-in zoom-in-95 duration-150">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-emerald-600"></i> Resolve Exception
            </h3>
            <button onclick="closeResolveModal()" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <form id="resolve-form" method="POST" action="" class="mt-4 space-y-4">
            @csrf
            @method('PATCH')

            <div>
                <span class="text-xs text-slate-500 block mb-1">Target Konsinyasi: <strong id="modal-shipment" class="text-slate-800"></strong></span>
                <span class="text-xs text-slate-500 block">Jenis Insiden: <strong id="modal-type" class="text-rose-600"></strong></span>
            </div>

            <div>
                <label for="resolution_notes" class="block text-xs font-bold text-slate-700 mb-1">Catatan Solusi / Tindakan Penyelesaian <span class="text-rose-500">*</span></label>
                <textarea name="resolution_notes" id="resolution_notes" rows="4" required minlength="5"
                    placeholder="Contoh: Dokumen kepabeanan telah diserahkan ulang dan divalidasi oleh Bea Cukai. Kontainer telah dirilis untuk melanjutkan perjalanan..."
                    class="w-full p-3 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-emerald-100 focus:border-emerald-500 outline-none"></textarea>
            </div>

            <div class="flex items-center justify-end space-x-2 pt-2">
                <button type="button" onclick="closeResolveModal()" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-md shadow-emerald-600/30">
                    Konfirmasi Penyelesaian
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openResolveModal(id, type, shipmentNumber) {
        const modal = document.getElementById('resolve-modal');
        const form = document.getElementById('resolve-form');
        document.getElementById('modal-shipment').textContent = shipmentNumber;
        document.getElementById('modal-type').textContent = type;
        form.action = '/exceptions/' + id + '/resolve';
        modal.classList.remove('hidden');
    }

    function closeResolveModal() {
        document.getElementById('resolve-modal').classList.add('hidden');
    }
</script>
@endsection

@extends('layouts.app')

@section('title', 'System Audit Trail')
@section('page_title', 'Security & Operational Audit Logs')
@section('page_subtitle', 'Tamper-evident system activity trail, forensic actors tracking, and delta changes')

@section('content')
<div class="space-y-6">
    <!-- Header Page -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-shield-halved text-brand-600"></i> Security & Operational Audit Logs
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Tamper-evident system activity trail, forensic actors tracking, and delta changes.
            </p>
        </div>
        <div>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                <i class="fa-solid fa-lock mr-1.5 text-amber-500"></i> Administrator Clearance Only
            </span>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm">
        <form action="{{ route('audit-logs.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
                <label for="search" class="block text-xs font-semibold text-slate-500 mb-1">Search Description</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text" name="search" id="search" value="{{ request('search') }}"
                        placeholder="Search action details..."
                        class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-200 text-xs focus:border-brand-500 outline-none">
                </div>
            </div>

            <div>
                <label for="action" class="block text-xs font-semibold text-slate-500 mb-1">Filter Action Type</label>
                <select name="action" id="action" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:border-brand-500 outline-none">
                    <option value="">-- All Actions --</option>
                    @foreach($availableActions as $act)
                    <option value="{{ $act }}" {{ request('action') === $act ? 'selected' : '' }}>{{ $act }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 bg-slate-800 hover:bg-slate-900 text-white font-semibold py-2 rounded-xl text-xs transition flex items-center justify-center gap-1.5 shadow-sm">
                    <i class="fa-solid fa-filter"></i> Apply Filter
                </button>
                <a href="{{ route('audit-logs.index') }}" class="bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold px-3 py-2 rounded-xl text-xs transition flex items-center justify-center">
                    <i class="fa-solid fa-arrows-rotate"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- AUDIT LOGS TABLE -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="bg-slate-50 text-xs uppercase font-semibold text-slate-500 border-b border-slate-100">
                    <tr>
                        <th class="px-6 py-4">Timestamp</th>
                        <th class="px-6 py-4">Actor</th>
                        <th class="px-6 py-4">Action</th>
                        <th class="px-6 py-4">Target Entity</th>
                        <th class="px-6 py-4">Description</th>
                        <th class="px-6 py-4">IP Address</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                    <tr class="hover:bg-slate-50/80 transition text-xs">
                        <!-- Timestamp -->
                        <td class="px-6 py-4 font-mono text-slate-600 whitespace-nowrap">
                            {{ $log->created_at->format('d M Y H:i:s') }}
                        </td>

                        <!-- Actor -->
                        <td class="px-6 py-4 font-medium text-slate-800">
                            @if($log->user)
                            <div>{{ $log->user->name }}</div>
                            <span class="inline-block text-[10px] uppercase font-bold text-slate-400">
                                {{ $log->user->role }}
                            </span>
                            @else
                            <span class="text-slate-400 italic">System Auto</span>
                            @endif
                        </td>

                        <!-- Action Badge -->
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-mono font-bold
                                {{ str_contains($log->action, 'CREATE') ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' :
                                   (str_contains($log->action, 'UPDATE') ? 'bg-cyan-50 text-cyan-700 border border-cyan-200' :
                                   (str_contains($log->action, 'EXCEPTION') ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-slate-100 text-slate-700')) }}">
                                {{ $log->action }}
                            </span>
                        </td>

                        <!-- Target Entity -->
                        <td class="px-6 py-4 font-mono text-slate-700">
                            {{ $log->entity_type }} #{{ $log->entity_id ?? '-' }}
                        </td>

                        <!-- Description -->
                        <td class="px-6 py-4 text-slate-700 max-w-md">
                            {{ $log->description }}
                        </td>

                        <!-- IP Address -->
                        <td class="px-6 py-4 font-mono text-slate-500">
                            {{ $log->ip_address ?? '127.0.0.1' }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-slate-400">
                            <i class="fa-solid fa-clock-rotate-left text-4xl mb-3 block text-slate-300"></i>
                            Tidak ada catatan audit log yang ditemukan.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-6 py-4 border-t border-slate-100 bg-slate-50">
            {{ $logs->links() }}
        </div>
    </div>
</div>
@endsection
@extends('layouts.app')

@section('title', 'Currency FX — International Exchange')
@section('page_title', 'Currency FX')
@section('page_subtitle', 'Real-time international currency conversion & global freight reference rates')

@section('content')
<div class="space-y-6">

    <!-- Top Operational Banner -->
    <div class="bg-gradient-to-r from-navy-900 via-navy-850 to-navy-900 rounded-2xl p-5 text-white shadow-lg border border-navy-800/80 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse mr-1.5"></span> LIVE FX FEED
                </span>
                <span class="text-xs text-slate-400">
                    Source: <strong id="fx-source-label" class="text-slate-200">{{ $fxData['source'] ?? 'ExchangeRate-API' }}</strong>
                </span>
                @if(!empty($fxData['total_currencies']))
                <span class="text-[11px] px-2 py-0.5 rounded-md bg-white/10 text-cyan-300 font-mono">
                    <span id="fx-total-count">{{ $fxData['total_currencies'] }}</span> Currencies
                </span>
                @endif
            </div>
            <h2 class="text-lg sm:text-xl font-bold tracking-tight text-white mt-1.5">
                Global Currency Converter &amp; Reference Rates
            </h2>
            <p class="text-xs text-slate-400 mt-0.5">
                Last API Update: <span id="fx-updated-at" class="text-slate-200 font-medium">{{ $fxData['updated_at'] ?? 'Unavailable' }}</span>
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            <button type="button" id="fx-refresh-btn"
                class="inline-flex items-center space-x-2 bg-blue-600 hover:bg-blue-500 text-white px-4 py-2.5 rounded-xl text-xs font-bold transition shadow-md shadow-blue-600/30 disabled:opacity-60">
                <i id="fx-refresh-icon" class="fa-solid fa-arrows-rotate text-xs"></i>
                <span>Refresh Live Rates</span>
            </button>
        </div>
    </div>

    <!-- Loading Indicator -->
    <div id="fx-loading-banner" class="hidden bg-blue-50 border border-blue-200 text-blue-800 rounded-2xl p-4 flex items-center space-x-3 text-xs font-semibold">
        <i class="fa-solid fa-spinner fa-spin text-blue-600 text-base"></i>
        <span>Fetching latest international exchange rates from API...</span>
    </div>

    <!-- Error Alert (Shown when API fails — NO fake data) -->
    <div id="fx-error-banner" class="{{ ($fxData['status'] ?? 'error') === 'error' ? '' : 'hidden' }} bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl p-5 shadow-xs">
        <div class="flex items-start space-x-3">
            <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-triangle-exclamation text-base"></i>
            </div>
            <div class="flex-1">
                <h3 class="text-sm font-bold text-rose-900">Live Exchange Rate API Unavailable</h3>
                <p id="fx-error-text" class="text-xs text-rose-700 mt-1">
                    {{ $fxData['error_message'] ?? 'Unable to connect to the currency exchange rate provider.' }}
                </p>
                <p class="text-[11px] text-rose-600 mt-2">
                    In accordance with data integrity policy, no synthetic or fallback rates are displayed. Please check your connection and click <strong>Refresh Live Rates</strong>.
                </p>
            </div>
        </div>
    </div>

    <!-- Main Converter + Reference Rates Grid -->
    <div id="fx-main-workspace" class="{{ ($fxData['status'] ?? 'error') === 'success' ? '' : 'hidden' }} space-y-6">

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <!-- Left: Currency Converter Card -->
            <div class="xl:col-span-7 bg-white rounded-2xl border border-slate-200/80 p-6 shadow-xs">
                <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
                    <div class="flex items-center space-x-2.5">
                        <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                            <i class="fa-solid fa-money-bill-transfer"></i>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">International Currency Converter</h3>
                            <p class="text-[11px] text-slate-400">Instant calculation across 150+ world currencies</p>
                        </div>
                    </div>
                    <span class="text-[11px] font-mono font-semibold px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600" id="fx-pair-badge">
                        {{ $initialFrom }} &rarr; {{ $initialTo }}
                    </span>
                </div>

                <div class="space-y-5">
                    <!-- Amount Input -->
                    <div>
                        <label for="fx-amount" class="block text-xs font-bold text-slate-700 mb-1.5">Amount to Convert</label>
                        <div class="relative">
                            <span id="fx-from-symbol-prefix" class="absolute inset-y-0 left-0 pl-4 flex items-center text-sm font-bold text-slate-500 pointer-events-none">
                                $
                            </span>
                            <input type="number" id="fx-amount" step="any" min="0" value="{{ $initialAmount }}"
                                placeholder="Enter amount..."
                                class="w-full pl-14 pr-20 py-3 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 text-lg font-extrabold text-slate-900 font-mono outline-none transition">
                            <span id="fx-from-code-suffix" class="absolute inset-y-0 right-0 pr-4 flex items-center text-xs font-bold text-slate-400 pointer-events-none">
                                {{ $initialFrom }}
                            </span>
                        </div>
                        <div class="flex flex-wrap gap-1.5 mt-2">
                            @foreach([100, 500, 1000, 5000, 10000, 50000] as $preset)
                            <button type="button" class="fx-amount-preset px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-slate-100 hover:bg-blue-50 hover:text-blue-700 text-slate-600 transition" data-amount="{{ $preset }}">
                                {{ number_format($preset) }}
                            </button>
                            @endforeach
                        </div>
                    </div>

                    <!-- From / Swap / To Row -->
                    <div class="grid grid-cols-1 md:grid-cols-11 gap-3 items-end">
                        <!-- From Currency (Searchable Dropdown) -->
                        <div class="md:col-span-5 relative" id="from-selector-wrapper">
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">From Currency</label>
                            <button type="button" id="from-selector-btn"
                                class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white hover:border-blue-400 focus:ring-2 focus:ring-blue-100 text-left transition">
                                <div class="flex items-center space-x-2.5 min-w-0">
                                    <span id="from-btn-symbol" class="w-8 h-8 rounded-lg bg-blue-50 text-blue-700 font-bold text-xs flex items-center justify-center shrink-0">$</span>
                                    <div class="min-w-0">
                                        <div id="from-btn-code" class="text-xs font-extrabold text-slate-900">{{ $initialFrom }}</div>
                                        <div id="from-btn-name" class="text-[11px] text-slate-400 truncate">US Dollar</div>
                                    </div>
                                </div>
                                <i class="fa-solid fa-chevron-down text-xs text-slate-400 ml-2"></i>
                            </button>

                            <div id="from-dropdown" class="hidden absolute z-40 mt-1.5 w-full bg-white rounded-xl shadow-xl border border-slate-200 overflow-hidden">
                                <div class="p-2 border-b border-slate-100 bg-slate-50">
                                    <input type="text" id="from-search-input" placeholder="Search code, name, or country..."
                                        class="w-full px-3 py-1.5 rounded-lg border border-slate-200 text-xs focus:border-blue-500 outline-none bg-white">
                                </div>
                                <div id="from-options-list" class="max-h-60 overflow-y-auto divide-y divide-slate-50 custom-scrollbar"></div>
                            </div>
                        </div>

                        <!-- Swap Button -->
                        <div class="md:col-span-1 flex justify-center">
                            <button type="button" id="fx-swap-btn" title="Swap currencies"
                                class="w-10 h-10 rounded-xl bg-navy-900 hover:bg-blue-600 text-white flex items-center justify-center shadow-sm transition transform hover:scale-105">
                                <i class="fa-solid fa-right-left text-xs"></i>
                            </button>
                        </div>

                        <!-- To Currency (Searchable Dropdown) -->
                        <div class="md:col-span-5 relative" id="to-selector-wrapper">
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">To Currency</label>
                            <button type="button" id="to-selector-btn"
                                class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white hover:border-blue-400 focus:ring-2 focus:ring-blue-100 text-left transition">
                                <div class="flex items-center space-x-2.5 min-w-0">
                                    <span id="to-btn-symbol" class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-700 font-bold text-xs flex items-center justify-center shrink-0">Rp</span>
                                    <div class="min-w-0">
                                        <div id="to-btn-code" class="text-xs font-extrabold text-slate-900">{{ $initialTo }}</div>
                                        <div id="to-btn-name" class="text-[11px] text-slate-400 truncate">Indonesian Rupiah</div>
                                    </div>
                                </div>
                                <i class="fa-solid fa-chevron-down text-xs text-slate-400 ml-2"></i>
                            </button>

                            <div id="to-dropdown" class="hidden absolute z-40 mt-1.5 w-full bg-white rounded-xl shadow-xl border border-slate-200 overflow-hidden">
                                <div class="p-2 border-b border-slate-100 bg-slate-50">
                                    <input type="text" id="to-search-input" placeholder="Search code, name, or country..."
                                        class="w-full px-3 py-1.5 rounded-lg border border-slate-200 text-xs focus:border-blue-500 outline-none bg-white">
                                </div>
                                <div id="to-options-list" class="max-h-60 overflow-y-auto divide-y divide-slate-50 custom-scrollbar"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Conversion Result Box -->
                    <div class="bg-gradient-to-br from-slate-900 to-navy-900 rounded-2xl p-5 text-white border border-navy-800 shadow-md">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-cyan-400">Converted Amount</span>
                            <span class="text-[11px] text-slate-400 font-mono" id="fx-unit-rate-display">1 {{ $initialFrom }} = - {{ $initialTo }}</span>
                        </div>
                        <div class="mt-2 flex flex-wrap items-baseline gap-2">
                            <span id="fx-result-symbol" class="text-xl font-bold text-cyan-300">Rp</span>
                            <span id="fx-result-value" class="text-3xl sm:text-4xl font-black tracking-tight text-white font-mono">0.00</span>
                            <span id="fx-result-code" class="text-sm font-bold text-slate-300">{{ $initialTo }}</span>
                        </div>
                        <div class="mt-3 pt-3 border-t border-white/10 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-400">
                            <span id="fx-inverse-rate-display">1 {{ $initialTo }} = - {{ $initialFrom }}</span>
                            <span>Real-time mid-market reference</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Currency Converter & Reference Rates (Popular Currencies) -->
            <div class="xl:col-span-5 bg-white rounded-2xl border border-slate-200/80 p-6 shadow-xs flex flex-col">
                <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
                    <div class="flex items-center space-x-2.5">
                        <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                            <i class="fa-solid fa-star"></i>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Popular Reference Rates</h3>
                            <p class="text-[11px] text-slate-400">Relative to <strong id="fx-popular-base-label" class="text-slate-700">{{ $initialFrom }}</strong></p>
                        </div>
                    </div>
                    <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-1 rounded-md bg-emerald-50 text-emerald-700">Major Hubs</span>
                </div>

                <div id="fx-popular-grid" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 flex-1">
                    <!-- Populated dynamically by JS -->
                </div>
            </div>
        </div>

        <!-- International Exchange Rate Comparison Table -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-xs">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-100 mb-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                        <i class="fa-solid fa-globe text-blue-600"></i>
                        <span>International Exchange Rate Comparison Table</span>
                    </h3>
                    <p class="text-[11px] text-slate-400 mt-0.5">
                        Comparing all world currencies against <strong id="fx-table-base-label" class="text-slate-700">{{ $initialFrom }}</strong> for entered amount <strong id="fx-table-amount-label" class="text-slate-700">{{ number_format($initialAmount, 2) }}</strong>
                    </p>
                </div>

                <div class="relative w-full sm:w-72">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400 pointer-events-none">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text" id="fx-table-search" placeholder="Filter currency code, name, country..."
                        class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-500 text-xs outline-none transition">
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                            <th class="py-3 px-3">Code</th>
                            <th class="py-3 px-3">Symbol</th>
                            <th class="py-3 px-3">Currency Name</th>
                            <th class="py-3 px-3">Country / Region</th>
                            <th class="py-3 px-3 text-right">Rate (1 <span class="fx-base-code-inline">{{ $initialFrom }}</span>)</th>
                            <th class="py-3 px-3 text-right">Converted Total</th>
                            <th class="py-3 px-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody id="fx-comparison-tbody" class="divide-y divide-slate-100 text-xs">
                        <!-- Populated dynamically -->
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    let fxState = @json($fxData);
    let fromCode = @json($initialFrom);
    let toCode = @json($initialTo);

    const amountInput = document.getElementById('fx-amount');
    const swapBtn = document.getElementById('fx-swap-btn');
    const refreshBtn = document.getElementById('fx-refresh-btn');
    const refreshIcon = document.getElementById('fx-refresh-icon');
    const loadingBanner = document.getElementById('fx-loading-banner');
    const errorBanner = document.getElementById('fx-error-banner');
    const errorText = document.getElementById('fx-error-text');
    const mainWorkspace = document.getElementById('fx-main-workspace');
    const tableSearchInput = document.getElementById('fx-table-search');

    function getCurrencyByCode(code) {
        if (!fxState || !Array.isArray(fxState.currencies)) return null;
        return fxState.currencies.find(c => c.code === code) || null;
    }

    function formatNumber(val, decimals = 2) {
        if (isNaN(val) || val === null) return '0.00';
        return Number(val).toLocaleString('en-US', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals
        });
    }

    function formatRate(val) {
        if (!val || isNaN(val)) return '0';
        if (val >= 100) return formatNumber(val, 2);
        if (val >= 1) return formatNumber(val, 4);
        return Number(val).toFixed(6);
    }

    function updateConverterUI() {
        if (!fxState || fxState.status !== 'success') {
            mainWorkspace.classList.add('hidden');
            errorBanner.classList.remove('hidden');
            errorText.textContent = (fxState && fxState.error_message) ? fxState.error_message : 'Unable to fetch exchange rates.';
            return;
        }

        mainWorkspace.classList.remove('hidden');
        errorBanner.classList.add('hidden');

        const fromMeta = getCurrencyByCode(fromCode) || { code: fromCode, name: fromCode, symbol: fromCode, rate: 1 };
        const toMeta = getCurrencyByCode(toCode) || { code: toCode, name: toCode, symbol: toCode, rate: 1 };

        const rates = fxState.rates || {};
        const fromRate = rates[fromCode] ?? 1;
        const toRate = rates[toCode] ?? 1;
        const crossRate = fromRate > 0 ? (toRate / fromRate) : 0;
        const inverseRate = crossRate > 0 ? (1 / crossRate) : 0;

        const amount = Math.max(0, parseFloat(amountInput.value) || 0);
        const converted = amount * crossRate;

        // Update header/meta
        document.getElementById('fx-source-label').textContent = fxState.source || 'ExchangeRate-API';
        document.getElementById('fx-updated-at').textContent = fxState.updated_at || 'Just now';
        const totalEl = document.getElementById('fx-total-count');
        if (totalEl) totalEl.textContent = fxState.total_currencies || fxState.currencies.length;

        // Update buttons & badges
        document.getElementById('fx-pair-badge').textContent = `${fromCode} → ${toCode}`;
        document.getElementById('fx-from-symbol-prefix').textContent = fromMeta.symbol;
        document.getElementById('fx-from-code-suffix').textContent = fromCode;

        document.getElementById('from-btn-symbol').textContent = fromMeta.symbol;
        document.getElementById('from-btn-code').textContent = fromMeta.code;
        document.getElementById('from-btn-name').textContent = fromMeta.name;

        document.getElementById('to-btn-symbol').textContent = toMeta.symbol;
        document.getElementById('to-btn-code').textContent = toMeta.code;
        document.getElementById('to-btn-name').textContent = toMeta.name;

        // Update result box
        document.getElementById('fx-result-symbol').textContent = toMeta.symbol;
        document.getElementById('fx-result-value').textContent = formatNumber(converted, converted < 1 && converted > 0 ? 4 : 2);
        document.getElementById('fx-result-code').textContent = toCode;
        document.getElementById('fx-unit-rate-display').textContent = `1 ${fromCode} = ${formatRate(crossRate)} ${toCode}`;
        document.getElementById('fx-inverse-rate-display').textContent = `1 ${toCode} = ${formatRate(inverseRate)} ${fromCode}`;

        // Update Popular Reference Rates
        renderPopularGrid(fromRate);

        // Update Comparison Table
        renderComparisonTable(fromRate, amount);
    }

    function renderPopularGrid(fromRate) {
        const container = document.getElementById('fx-popular-grid');
        document.getElementById('fx-popular-base-label').textContent = fromCode;
        const popularCodes = fxState.popular_codes || [];
        const list = (fxState.currencies || []).filter(c => popularCodes.includes(c.code) && c.code !== fromCode).slice(0, 10);

        container.innerHTML = list.map(c => {
            const relRate = fromRate > 0 ? (c.rate / fromRate) : c.rate;
            const isSelected = c.code === toCode;
            return `
                <button type="button" data-select-to="${c.code}"
                    class="flex items-center justify-between p-3 rounded-xl border text-left transition ${isSelected ? 'border-blue-500 bg-blue-50/70' : 'border-slate-100 hover:border-blue-300 hover:bg-slate-50'}">
                    <div class="flex items-center space-x-2.5 min-w-0">
                        <span class="w-8 h-8 rounded-lg ${isSelected ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-700'} font-bold text-xs flex items-center justify-center shrink-0">
                            ${c.symbol}
                        </span>
                        <div class="min-w-0">
                            <div class="text-xs font-extrabold text-slate-900">${c.code}</div>
                            <div class="text-[10px] text-slate-400 truncate">${c.name}</div>
                        </div>
                    </div>
                    <div class="text-right ml-2">
                        <div class="text-xs font-bold font-mono text-slate-900">${formatRate(relRate)}</div>
                        <div class="text-[10px] text-slate-400">per 1 ${fromCode}</div>
                    </div>
                </button>
            `;
        }).join('');

        container.querySelectorAll('[data-select-to]').forEach(btn => {
            btn.addEventListener('click', () => {
                toCode = btn.getAttribute('data-select-to');
                updateConverterUI();
            });
        });
    }

    function renderComparisonTable(fromRate, amount) {
        const tbody = document.getElementById('fx-comparison-tbody');
        const q = (tableSearchInput.value || '').trim().toLowerCase();

        document.getElementById('fx-table-base-label').textContent = fromCode;
        document.getElementById('fx-table-amount-label').textContent = formatNumber(amount, 2);
        document.querySelectorAll('.fx-base-code-inline').forEach(el => el.textContent = fromCode);

        const filtered = (fxState.currencies || []).filter(c => {
            if (!q) return true;
            return c.code.toLowerCase().includes(q)
                || c.name.toLowerCase().includes(q)
                || c.country.toLowerCase().includes(q);
        });

        if (filtered.length === 0) {
            tbody.innerHTML = `<tr><td colspan="7" class="py-8 text-center text-slate-400 text-xs">No currencies match "${q}".</td></tr>`;
            return;
        }

        tbody.innerHTML = filtered.map(c => {
            const relRate = fromRate > 0 ? (c.rate / fromRate) : c.rate;
            const converted = amount * relRate;
            return `
                <tr class="hover:bg-slate-50/80 transition">
                    <td class="py-2.5 px-3 font-extrabold font-mono text-slate-900">${c.code}</td>
                    <td class="py-2.5 px-3"><span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-bold">${c.symbol}</span></td>
                    <td class="py-2.5 px-3 font-medium text-slate-800">${c.name}</td>
                    <td class="py-2.5 px-3 text-slate-500">${c.country}</td>
                    <td class="py-2.5 px-3 text-right font-mono font-semibold text-slate-700">${formatRate(relRate)}</td>
                    <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-900">${c.symbol} ${formatNumber(converted, converted < 1 && converted > 0 ? 4 : 2)}</td>
                    <td class="py-2.5 px-3 text-right">
                        <button type="button" data-table-to="${c.code}" class="px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-600 text-blue-700 hover:text-white text-[11px] font-bold transition">
                            Convert To
                        </button>
                    </td>
                </tr>
            `;
        }).join('');

        tbody.querySelectorAll('[data-table-to]').forEach(btn => {
            btn.addEventListener('click', () => {
                toCode = btn.getAttribute('data-table-to');
                updateConverterUI();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        });
    }

    // Searchable dropdown builder
    function setupSelector(prefix, onSelect) {
        const wrapper = document.getElementById(`${prefix}-selector-wrapper`);
        const btn = document.getElementById(`${prefix}-selector-btn`);
        const dropdown = document.getElementById(`${prefix}-dropdown`);
        const searchInput = document.getElementById(`${prefix}-search-input`);
        const optionsList = document.getElementById(`${prefix}-options-list`);

        function renderOptions(filter = '') {
            const q = filter.trim().toLowerCase();
            const items = (fxState.currencies || []).filter(c => {
                if (!q) return true;
                return c.code.toLowerCase().includes(q)
                    || c.name.toLowerCase().includes(q)
                    || c.country.toLowerCase().includes(q);
            });

            if (items.length === 0) {
                optionsList.innerHTML = `<div class="p-4 text-center text-xs text-slate-400">No currency found</div>`;
                return;
            }

            optionsList.innerHTML = items.map(c => `
                <button type="button" data-code="${c.code}" class="w-full px-3 py-2 flex items-center justify-between hover:bg-blue-50 text-left transition">
                    <div class="flex items-center space-x-2.5 min-w-0">
                        <span class="w-7 h-7 rounded-md bg-slate-100 text-slate-700 font-bold text-[11px] flex items-center justify-center shrink-0">${c.symbol}</span>
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-slate-900">${c.code} <span class="font-normal text-slate-500">— ${c.name}</span></div>
                            <div class="text-[10px] text-slate-400 truncate">${c.country}</div>
                        </div>
                    </div>
                </button>
            `).join('');

            optionsList.querySelectorAll('[data-code]').forEach(opt => {
                opt.addEventListener('click', () => {
                    const code = opt.getAttribute('data-code');
                    dropdown.classList.add('hidden');
                    onSelect(code);
                });
            });
        }

        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            document.getElementById(prefix === 'from' ? 'to-dropdown' : 'from-dropdown').classList.add('hidden');
            dropdown.classList.toggle('hidden');
            if (!dropdown.classList.contains('hidden')) {
                searchInput.value = '';
                renderOptions('');
                setTimeout(() => searchInput.focus(), 50);
            }
        });

        searchInput.addEventListener('input', () => renderOptions(searchInput.value));
        dropdown.addEventListener('click', (e) => e.stopPropagation());
    }

    async function fetchRates(base, forceRefresh = false) {
        loadingBanner.classList.remove('hidden');
        refreshBtn.disabled = true;
        refreshIcon.classList.add('fa-spin');

        try {
            const url = `{{ route('currency-fx.rates') }}?base=${encodeURIComponent(base)}${forceRefresh ? '&refresh=1' : ''}`;
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            fxState = data;
            if (data.status === 'success' && data.base) {
                fromCode = data.base;
            }
        } catch (err) {
            fxState = {
                status: 'error',
                error_message: 'Network error while contacting the server for live FX rates.'
            };
        } finally {
            loadingBanner.classList.add('hidden');
            refreshBtn.disabled = false;
            refreshIcon.classList.remove('fa-spin');
            updateConverterUI();
        }
    }

    setupSelector('from', (code) => {
        fromCode = code;
        fetchRates(code, false);
    });

    setupSelector('to', (code) => {
        toCode = code;
        updateConverterUI();
    });

    document.addEventListener('click', () => {
        document.getElementById('from-dropdown').classList.add('hidden');
        document.getElementById('to-dropdown').classList.add('hidden');
    });

    amountInput.addEventListener('input', updateConverterUI);
    tableSearchInput.addEventListener('input', () => {
        const fromRate = (fxState.rates && fxState.rates[fromCode]) ? fxState.rates[fromCode] : 1;
        renderComparisonTable(fromRate, Math.max(0, parseFloat(amountInput.value) || 0));
    });

    document.querySelectorAll('.fx-amount-preset').forEach(btn => {
        btn.addEventListener('click', () => {
            amountInput.value = btn.getAttribute('data-amount');
            updateConverterUI();
        });
    });

    swapBtn.addEventListener('click', () => {
        const temp = fromCode;
        fromCode = toCode;
        toCode = temp;
        updateConverterUI();
    });

    refreshBtn.addEventListener('click', () => fetchRates(fromCode, true));

    // Initial render
    updateConverterUI();
});
</script>
@endpush

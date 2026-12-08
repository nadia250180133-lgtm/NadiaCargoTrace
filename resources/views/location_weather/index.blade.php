@extends('layouts.app')

@section('title', 'Location Weather — Global Meteorology')
@section('page_title', 'Location Weather')
@section('page_subtitle', 'Real-time global meteorology, port & airport weather, hourly & 7-day forecasts')

@section('content')
<div class="space-y-6">

    <!-- Search & Hub Selector Card -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-center gap-3">
            <!-- Autocomplete Search Input -->
            <div class="relative flex-1" id="weather-search-wrapper">
                <span class="absolute inset-y-0 left-0 pl-4 flex items-center text-slate-400 pointer-events-none">
                    <i class="fa-solid fa-magnifying-glass text-sm"></i>
                </span>
                <input type="text" id="weather-search-input" autocomplete="off"
                    placeholder="Search any city, country, seaport, or airport IATA code (e.g. Tokyo, Rotterdam, CGK, London, New York)..."
                    class="w-full pl-11 pr-10 py-3 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 text-xs sm:text-sm font-medium text-slate-800 outline-none transition">
                <span id="weather-search-spinner" class="hidden absolute inset-y-0 right-0 pr-4 flex items-center text-blue-600">
                    <i class="fa-solid fa-spinner fa-spin text-sm"></i>
                </span>

                <!-- Autocomplete Dropdown -->
                <div id="weather-autocomplete-list" class="hidden absolute z-40 mt-1.5 w-full bg-white rounded-xl shadow-xl border border-slate-200 max-h-72 overflow-y-auto divide-y divide-slate-100 custom-scrollbar"></div>
            </div>

            <button type="button" id="weather-refresh-btn"
                class="inline-flex items-center justify-center space-x-2 bg-navy-900 hover:bg-blue-600 text-white px-5 py-3 rounded-xl text-xs font-bold transition shadow-sm shrink-0">
                <i id="weather-refresh-icon" class="fa-solid fa-arrows-rotate text-xs"></i>
                <span>Refresh Weather</span>
            </button>
        </div>

        <!-- Major Freight Ports & Airports Quick Select -->
        <div class="flex flex-wrap items-center gap-2 pt-1">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mr-1">Major Hubs:</span>
            @foreach($majorHubs as $hub)
            <button type="button"
                class="weather-hub-btn px-2.5 py-1.5 rounded-lg text-[11px] font-semibold border border-slate-200 bg-slate-50 hover:bg-blue-50 hover:border-blue-300 hover:text-blue-700 text-slate-700 transition flex items-center gap-1.5"
                data-lat="{{ $hub['lat'] }}"
                data-lng="{{ $hub['lng'] }}"
                data-label="{{ $hub['name'] }}, {{ $hub['country'] }}">
                <i class="fa-solid {{ str_contains($hub['type'], 'Airport') ? 'fa-plane-departure' : 'fa-anchor' }} text-[10px] text-blue-500"></i>
                <span>{{ $hub['city'] }} ({{ $hub['code'] }})</span>
            </button>
            @endforeach
        </div>
    </div>

    <!-- Loading Banner -->
    <div id="weather-loading-banner" class="hidden bg-blue-50 border border-blue-200 text-blue-800 rounded-2xl p-4 flex items-center space-x-3 text-xs font-semibold">
        <i class="fa-solid fa-spinner fa-spin text-blue-600 text-base"></i>
        <span>Fetching live meteorological data from Open-Meteo API...</span>
    </div>

    <!-- Error Alert (Shown when API fails — NO fake data) -->
    <div id="weather-error-banner" class="{{ ($weather['status'] ?? 'error') === 'error' ? '' : 'hidden' }} bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl p-5 shadow-xs">
        <div class="flex items-start space-x-3">
            <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-triangle-exclamation text-base"></i>
            </div>
            <div class="flex-1">
                <h3 class="text-sm font-bold text-rose-900">Weather Data Unavailable</h3>
                <p id="weather-error-text" class="text-xs text-rose-700 mt-1">
                    {{ $weather['error_message'] ?? 'Unable to connect to the weather API.' }}
                </p>
            </div>
        </div>
    </div>

    <!-- Main Weather Dashboard -->
    <div id="weather-main-workspace" class="{{ ($weather['status'] ?? 'error') === 'success' ? '' : 'hidden' }} space-y-6">

        <!-- Hero Current Weather Card -->
        <div class="bg-gradient-to-br from-navy-900 via-navy-850 to-slate-900 rounded-2xl p-6 sm:p-7 text-white shadow-lg border border-navy-800">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-cyan-500/20 text-cyan-300 border border-cyan-500/30">
                            <span class="w-1.5 h-1.5 rounded-full bg-cyan-400 animate-pulse mr-1.5"></span> LIVE METEOROLOGY
                        </span>
                        <span class="text-[11px] text-slate-400 font-mono" id="w-coords">
                            {{ number_format($weather['latitude'] ?? 0, 4) }}, {{ number_format($weather['longitude'] ?? 0, 4) }}
                        </span>
                    </div>

                    <h2 id="w-location-label" class="text-xl sm:text-2xl font-extrabold tracking-tight text-white">
                        {{ $weather['location_label'] ?? $selectedLabel }}
                    </h2>

                    <div class="flex flex-wrap items-center gap-4 text-xs text-slate-300">
                        <span><i class="fa-regular fa-clock text-cyan-400 mr-1.5"></i> Local Time: <strong id="w-local-time" class="text-white font-mono">{{ $weather['local_time'] ?? '--:--' }}</strong></span>
                        <span><i class="fa-regular fa-calendar text-cyan-400 mr-1.5"></i> <span id="w-local-date">{{ $weather['local_date'] ?? '' }}</span></span>
                        <span class="text-slate-400 font-mono text-[11px]" id="w-timezone">{{ $weather['timezone'] ?? 'UTC' }}</span>
                    </div>
                </div>

                <!-- Temperature (°C and °F) & Condition -->
                <div class="flex items-center gap-5 bg-white/5 border border-white/10 rounded-2xl px-5 py-4">
                    <div class="w-14 h-14 rounded-2xl bg-cyan-500/20 text-cyan-300 flex items-center justify-center text-3xl shrink-0">
                        <i id="w-condition-icon" class="{{ $weather['current']['icon'] ?? 'fa-solid fa-cloud-sun' }}"></i>
                    </div>
                    <div>
                        <div class="flex items-baseline gap-2.5">
                            <span id="w-temp-c" class="text-4xl font-black text-white font-mono">{{ $weather['current']['temp_c'] ?? '--' }}&deg;C</span>
                            <span class="text-slate-400 text-lg font-bold">/</span>
                            <span id="w-temp-f" class="text-2xl font-extrabold text-cyan-300 font-mono">{{ $weather['current']['temp_f'] ?? '--' }}&deg;F</span>
                        </div>
                        <div class="text-xs font-semibold text-slate-200 mt-0.5" id="w-condition-text">
                            {{ $weather['current']['condition'] ?? '--' }}
                        </div>
                        <div class="text-[11px] text-slate-400 mt-0.5">
                            Feels like: <span id="w-feels-like">{{ $weather['current']['feels_like_c'] ?? '--' }}&deg;C / {{ $weather['current']['feels_like_f'] ?? '--' }}&deg;F</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-5 pt-4 border-t border-white/10 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-400">
                <span>Source: <strong id="w-source" class="text-slate-200">{{ $weather['source'] ?? 'Open-Meteo Forecast API' }}</strong></span>
                <span>Last Updated: <strong id="w-updated-at" class="text-slate-200 font-mono">{{ $weather['updated_at'] ?? '' }}</strong></span>
            </div>
        </div>

        <!-- 6 Meteorological Metrics Grid -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
                <div class="flex items-center justify-between text-slate-400 text-[10px] font-bold uppercase tracking-wider">
                    <span>Humidity</span>
                    <i class="fa-solid fa-droplet text-blue-500"></i>
                </div>
                <div id="w-humidity" class="mt-2 text-2xl font-black text-slate-900 font-mono">
                    {{ $weather['current']['humidity'] ?? '--' }}%
                </div>
                <p class="text-[11px] text-slate-400 mt-1">Relative humidity</p>
            </div>

            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
                <div class="flex items-center justify-between text-slate-400 text-[10px] font-bold uppercase tracking-wider">
                    <span>Wind Speed</span>
                    <i class="fa-solid fa-wind text-cyan-500"></i>
                </div>
                <div id="w-wind-speed" class="mt-2 text-2xl font-black text-slate-900 font-mono">
                    {{ $weather['current']['wind_speed'] ?? '--' }} <span class="text-xs font-bold text-slate-500">km/h</span>
                </div>
                <p class="text-[11px] text-slate-400 mt-1">10m surface wind</p>
            </div>

            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
                <div class="flex items-center justify-between text-slate-400 text-[10px] font-bold uppercase tracking-wider">
                    <span>Wind Direction</span>
                    <i class="fa-regular fa-compass text-indigo-500"></i>
                </div>
                <div id="w-wind-dir" class="mt-2 text-2xl font-black text-slate-900 font-mono">
                    {{ $weather['current']['wind_direction_cardinal'] ?? '--' }}
                </div>
                <p id="w-wind-deg" class="text-[11px] text-slate-400 mt-1">{{ $weather['current']['wind_direction_deg'] ?? '--' }}&deg; azimuth</p>
            </div>

            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
                <div class="flex items-center justify-between text-slate-400 text-[10px] font-bold uppercase tracking-wider">
                    <span>Air Pressure</span>
                    <i class="fa-solid fa-gauge-high text-emerald-500"></i>
                </div>
                <div id="w-pressure" class="mt-2 text-2xl font-black text-slate-900 font-mono">
                    {{ $weather['current']['pressure_hpa'] ?? '--' }} <span class="text-xs font-bold text-slate-500">hPa</span>
                </div>
                <p class="text-[11px] text-slate-400 mt-1">Sea-level barometric</p>
            </div>

            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
                <div class="flex items-center justify-between text-slate-400 text-[10px] font-bold uppercase tracking-wider">
                    <span>Visibility</span>
                    <i class="fa-regular fa-eye text-amber-500"></i>
                </div>
                <div id="w-visibility" class="mt-2 text-2xl font-black text-slate-900 font-mono">
                    {{ $weather['current']['visibility_km'] ?? '--' }} <span class="text-xs font-bold text-slate-500">km</span>
                </div>
                <p class="text-[11px] text-slate-400 mt-1">Operational sight range</p>
            </div>

            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
                <div class="flex items-center justify-between text-slate-400 text-[10px] font-bold uppercase tracking-wider">
                    <span>Precipitation</span>
                    <i class="fa-solid fa-cloud-rain text-sky-500"></i>
                </div>
                <div id="w-precip" class="mt-2 text-2xl font-black text-slate-900 font-mono">
                    {{ $weather['current']['precipitation_mm'] ?? '0' }} <span class="text-xs font-bold text-slate-500">mm</span>
                </div>
                <p class="text-[11px] text-slate-400 mt-1">Current rainfall</p>
            </div>
        </div>

        <!-- Hourly Forecast (Next 24 Hours) -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-xs">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                        <i class="fa-regular fa-clock text-blue-600"></i>
                        <span>Hourly Weather Forecast (Next 24 Hours)</span>
                    </h3>
                    <p class="text-[11px] text-slate-400 mt-0.5">Hour-by-hour temperature, precipitation probability, and wind</p>
                </div>
            </div>

            <div id="w-hourly-container" class="flex gap-3 overflow-x-auto pb-2 custom-scrollbar">
                <!-- Populated by JS -->
            </div>
        </div>

        <!-- 7-Day Forecast -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-xs">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                        <i class="fa-solid fa-calendar-week text-indigo-600"></i>
                        <span>7-Day Weather Forecast</span>
                    </h3>
                    <p class="text-[11px] text-slate-400 mt-0.5">Extended weekly outlook in Celsius and Fahrenheit</p>
                </div>
            </div>

            <div id="w-daily-container" class="divide-y divide-slate-100">
                <!-- Populated by JS -->
            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    let weatherState = @json($weather);
    let currentLat = @json($selectedLat);
    let currentLng = @json($selectedLng);
    let currentLabel = @json($selectedLabel);

    const searchInput = document.getElementById('weather-search-input');
    const searchSpinner = document.getElementById('weather-search-spinner');
    const autocompleteList = document.getElementById('weather-autocomplete-list');
    const refreshBtn = document.getElementById('weather-refresh-btn');
    const refreshIcon = document.getElementById('weather-refresh-icon');
    const loadingBanner = document.getElementById('weather-loading-banner');
    const errorBanner = document.getElementById('weather-error-banner');
    const errorText = document.getElementById('weather-error-text');
    const mainWorkspace = document.getElementById('weather-main-workspace');

    let searchTimer = null;

    function renderWeather() {
        if (!weatherState || weatherState.status !== 'success') {
            mainWorkspace.classList.add('hidden');
            errorBanner.classList.remove('hidden');
            errorText.textContent = (weatherState && weatherState.error_message) ? weatherState.error_message : 'Unable to fetch weather data.';
            return;
        }

        mainWorkspace.classList.remove('hidden');
        errorBanner.classList.add('hidden');

        const c = weatherState.current || {};
        document.getElementById('w-location-label').textContent = weatherState.location_label || currentLabel;
        document.getElementById('w-coords').textContent = `${Number(weatherState.latitude).toFixed(4)}, ${Number(weatherState.longitude).toFixed(4)}`;
        document.getElementById('w-local-time').textContent = weatherState.local_time || '--:--';
        document.getElementById('w-local-date').textContent = weatherState.local_date || '';
        document.getElementById('w-timezone').textContent = weatherState.timezone || 'UTC';

        document.getElementById('w-condition-icon').className = c.icon || 'fa-solid fa-cloud-sun';
        document.getElementById('w-temp-c').innerHTML = `${c.temp_c ?? '--'}&deg;C`;
        document.getElementById('w-temp-f').innerHTML = `${c.temp_f ?? '--'}&deg;F`;
        document.getElementById('w-condition-text').textContent = c.condition || '--';
        document.getElementById('w-feels-like').innerHTML = `${c.feels_like_c ?? '--'}&deg;C / ${c.feels_like_f ?? '--'}&deg;F`;

        document.getElementById('w-source').textContent = weatherState.source || 'Open-Meteo Forecast API';
        document.getElementById('w-updated-at').textContent = weatherState.updated_at || '';

        document.getElementById('w-humidity').textContent = `${c.humidity ?? '--'}%`;
        document.getElementById('w-wind-speed').innerHTML = `${c.wind_speed ?? '--'} <span class="text-xs font-bold text-slate-500">km/h</span>`;
        document.getElementById('w-wind-dir').textContent = c.wind_direction_cardinal || '--';
        document.getElementById('w-wind-deg').innerHTML = `${c.wind_direction_deg ?? '--'}&deg; azimuth`;
        document.getElementById('w-pressure').innerHTML = `${c.pressure_hpa ?? '--'} <span class="text-xs font-bold text-slate-500">hPa</span>`;
        document.getElementById('w-visibility').innerHTML = `${c.visibility_km ?? '--'} <span class="text-xs font-bold text-slate-500">km</span>`;
        document.getElementById('w-precip').innerHTML = `${c.precipitation_mm ?? '0'} <span class="text-xs font-bold text-slate-500">mm</span>`;

        // Render hourly
        const hourlyContainer = document.getElementById('w-hourly-container');
        const hourly = weatherState.hourly || [];
        hourlyContainer.innerHTML = hourly.map((h, idx) => `
            <div class="min-w-[110px] p-3.5 rounded-xl border ${idx === 0 ? 'border-blue-400 bg-blue-50/60' : 'border-slate-100 bg-slate-50/70'} flex flex-col items-center text-center shrink-0">
                <span class="text-[11px] font-bold text-slate-700 font-mono">${h.time}</span>
                <span class="text-[10px] text-slate-400">${h.date}</span>
                <div class="my-2.5 text-xl text-blue-600">
                    <i class="${h.icon}"></i>
                </div>
                <div class="text-sm font-extrabold text-slate-900 font-mono">${h.temp_c}&deg;C</div>
                <div class="text-[10px] text-slate-500 font-mono">${h.temp_f}&deg;F</div>
                <div class="mt-2 flex items-center gap-2 text-[10px] text-slate-500">
                    <span><i class="fa-solid fa-droplet text-sky-500"></i> ${h.precip_prob}%</span>
                    <span><i class="fa-solid fa-wind text-slate-400"></i> ${h.wind_speed}</span>
                </div>
            </div>
        `).join('');

        // Render 7-day
        const dailyContainer = document.getElementById('w-daily-container');
        const daily = weatherState.daily || [];
        dailyContainer.innerHTML = daily.map(d => `
            <div class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center space-x-3 min-w-[170px]">
                    <div class="w-9 h-9 rounded-xl bg-slate-100 text-blue-600 flex items-center justify-center text-sm shrink-0">
                        <i class="${d.icon}"></i>
                    </div>
                    <div>
                        <div class="text-xs font-bold text-slate-900">${d.day}</div>
                        <div class="text-[11px] text-slate-400">${d.date}</div>
                    </div>
                </div>

                <div class="text-xs font-semibold text-slate-700 flex-1">
                    ${d.condition}
                </div>

                <div class="flex flex-wrap items-center gap-4 text-xs">
                    <span class="text-slate-500"><i class="fa-solid fa-umbrella text-sky-500 mr-1"></i> ${d.precip_prob}% (${d.precip_sum} mm)</span>
                    <span class="text-slate-500"><i class="fa-solid fa-wind text-slate-400 mr-1"></i> ${d.wind_max} km/h</span>
                    <div class="font-mono font-bold text-slate-900 min-w-[145px] text-right">
                        <span>${d.temp_min_c}&deg; / ${d.temp_max_c}&deg;C</span>
                        <span class="text-[11px] text-slate-400 block">${d.temp_min_f}&deg; / ${d.temp_max_f}&deg;F</span>
                    </div>
                </div>
            </div>
        `).join('');
    }

    async function loadForecast(lat, lng, label, forceRefresh = false) {
        currentLat = lat;
        currentLng = lng;
        currentLabel = label;

        loadingBanner.classList.remove('hidden');
        refreshBtn.disabled = true;
        refreshIcon.classList.add('fa-spin');

        try {
            const url = `{{ route('location-weather.forecast') }}?lat=${encodeURIComponent(lat)}&lng=${encodeURIComponent(lng)}&label=${encodeURIComponent(label)}${forceRefresh ? '&refresh=1' : ''}`;
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            weatherState = await res.json();
        } catch (err) {
            weatherState = {
                status: 'error',
                error_message: 'Network error while fetching weather forecast.'
            };
        } finally {
            loadingBanner.classList.add('hidden');
            refreshBtn.disabled = false;
            refreshIcon.classList.remove('fa-spin');
            renderWeather();
        }
    }

    // Autocomplete search
    searchInput.addEventListener('input', function () {
        clearTimeout(searchTimer);
        const q = searchInput.value.trim();

        if (q.length < 2) {
            autocompleteList.classList.add('hidden');
            autocompleteList.innerHTML = '';
            return;
        }

        searchTimer = setTimeout(async () => {
            searchSpinner.classList.remove('hidden');
            try {
                const res = await fetch(`{{ route('location-weather.search') }}?q=${encodeURIComponent(q)}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();

                if (data.status === 'success' && Array.isArray(data.results) && data.results.length > 0) {
                    autocompleteList.innerHTML = data.results.map(item => `
                        <button type="button"
                            class="w-full px-4 py-2.5 text-left hover:bg-blue-50 flex items-center justify-between transition"
                            data-lat="${item.latitude}"
                            data-lng="${item.longitude}"
                            data-label="${item.label.replace(/"/g, '&quot;')}">
                            <div class="flex items-center space-x-3 min-w-0">
                                <i class="fa-solid fa-location-dot text-blue-500 text-xs shrink-0"></i>
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-slate-900 truncate">${item.name}</div>
                                    <div class="text-[11px] text-slate-400 truncate">${[item.admin1, item.country].filter(Boolean).join(', ')}</div>
                                </div>
                            </div>
                            <span class="text-[10px] font-mono text-slate-400 ml-2 shrink-0">${Number(item.latitude).toFixed(2)}, ${Number(item.longitude).toFixed(2)}</span>
                        </button>
                    `).join('');

                    autocompleteList.querySelectorAll('button').forEach(btn => {
                        btn.addEventListener('click', () => {
                            const lat = parseFloat(btn.getAttribute('data-lat'));
                            const lng = parseFloat(btn.getAttribute('data-lng'));
                            const label = btn.getAttribute('data-label');
                            searchInput.value = label;
                            autocompleteList.classList.add('hidden');
                            loadForecast(lat, lng, label, false);
                        });
                    });

                    autocompleteList.classList.remove('hidden');
                } else {
                    autocompleteList.innerHTML = `<div class="p-4 text-center text-xs text-slate-400">No matching locations found for "${q}".</div>`;
                    autocompleteList.classList.remove('hidden');
                }
            } catch (e) {
                autocompleteList.innerHTML = `<div class="p-4 text-center text-xs text-rose-500">Location search failed.</div>`;
                autocompleteList.classList.remove('hidden');
            } finally {
                searchSpinner.classList.add('hidden');
            }
        }, 300);
    });

    document.addEventListener('click', (e) => {
        if (!document.getElementById('weather-search-wrapper').contains(e.target)) {
            autocompleteList.classList.add('hidden');
        }
    });

    document.querySelectorAll('.weather-hub-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const lat = parseFloat(btn.getAttribute('data-lat'));
            const lng = parseFloat(btn.getAttribute('data-lng'));
            const label = btn.getAttribute('data-label');
            searchInput.value = '';
            loadForecast(lat, lng, label, false);
        });
    });

    refreshBtn.addEventListener('click', () => loadForecast(currentLat, currentLng, currentLabel, true));

    // Initial render
    renderWeather();
});
</script>
@endpush

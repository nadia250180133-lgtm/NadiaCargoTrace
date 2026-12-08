@extends('layouts.app')

@section('title', 'Freight News — Global Logistics Intelligence')
@section('page_title', 'Freight News')
@section('page_subtitle', 'Real-time international shipping, maritime, aviation, supply chain & trade news')

@section('content')
<div class="space-y-6">

    <!-- Top Operational Banner -->
    <div class="bg-gradient-to-r from-navy-900 via-navy-850 to-navy-900 rounded-2xl p-5 text-white shadow-lg border border-navy-800/80 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-500/20 text-blue-300 border border-blue-500/30">
                    <span class="w-1.5 h-1.5 rounded-full bg-blue-400 animate-pulse mr-1.5"></span> LIVE INTERNATIONAL NEWS
                </span>
                <span class="text-xs text-slate-400">
                    Active Feeds: <strong id="news-sources-count" class="text-slate-200">{{ count($newsData['active_sources'] ?? []) }}</strong> trusted sources
                </span>
            </div>
            <h2 class="text-lg sm:text-xl font-bold tracking-tight text-white mt-1.5">
                Global Freight &amp; Trade Intelligence Center
            </h2>
            <p class="text-xs text-slate-400 mt-0.5">
                Last Refreshed: <span id="news-updated-at" class="text-slate-200 font-medium font-mono">{{ $newsData['updated_at'] ?? 'Unavailable' }}</span>
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            <button type="button" id="news-refresh-btn"
                class="inline-flex items-center space-x-2 bg-blue-600 hover:bg-blue-500 text-white px-4 py-2.5 rounded-xl text-xs font-bold transition shadow-md shadow-blue-600/30 disabled:opacity-60">
                <i id="news-refresh-icon" class="fa-solid fa-arrows-rotate text-xs"></i>
                <span>Refresh News</span>
            </button>
        </div>
    </div>

    <!-- Search & Filter Controls -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
            <!-- Search Input -->
            <div class="md:col-span-7 relative">
                <span class="absolute inset-y-0 left-0 pl-4 flex items-center text-slate-400 pointer-events-none">
                    <i class="fa-solid fa-magnifying-glass text-xs"></i>
                </span>
                <input type="text" id="news-search-input" value="{{ $searchQuery }}"
                    placeholder="Search news by title, topic, country, or media source..."
                    class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 text-xs font-medium text-slate-800 outline-none transition">
            </div>

            <!-- Country Filter -->
            <div class="md:col-span-3">
                <select id="news-country-select"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-500 text-xs font-semibold text-slate-700 outline-none transition">
                    @foreach(($newsData['countries'] ?? []) as $code => $meta)
                    <option value="{{ $code }}" {{ $selectedCountry === $code ? 'selected' : '' }}>
                        {{ $meta['label'] }}
                    </option>
                    @endforeach
                </select>
            </div>

            <!-- Apply Search Button -->
            <div class="md:col-span-2">
                <button type="button" id="news-apply-btn"
                    class="w-full py-2.5 px-4 rounded-xl bg-navy-900 hover:bg-blue-600 text-white text-xs font-bold transition">
                    Search &amp; Filter
                </button>
            </div>
        </div>

        <!-- 10 Category Filter Pills -->
        <div class="flex flex-wrap items-center gap-2 pt-1">
            <button type="button"
                class="news-category-pill px-3 py-1.5 rounded-xl text-[11px] font-bold transition {{ $selectedCategory === 'ALL' ? 'bg-blue-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}"
                data-category="ALL">
                All Categories
            </button>
            @foreach(($newsData['categories'] ?? []) as $cat)
            <button type="button"
                class="news-category-pill px-3 py-1.5 rounded-xl text-[11px] font-bold transition {{ $selectedCategory === $cat ? 'bg-blue-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}"
                data-category="{{ $cat }}">
                {{ $cat }}
            </button>
            @endforeach
        </div>
    </div>

    <!-- Loading Indicator -->
    <div id="news-loading-banner" class="hidden bg-blue-50 border border-blue-200 text-blue-800 rounded-2xl p-4 flex items-center space-x-3 text-xs font-semibold">
        <i class="fa-solid fa-spinner fa-spin text-blue-600 text-base"></i>
        <span>Fetching latest international freight &amp; trade articles...</span>
    </div>

    <!-- Partial Source Warning -->
    <div id="news-partial-warning" class="{{ !empty($newsData['failed_sources']) && ($newsData['status'] ?? '') === 'success' ? '' : 'hidden' }} bg-amber-50 border border-amber-200 text-amber-800 rounded-2xl px-4 py-3 text-xs flex items-center space-x-2.5">
        <i class="fa-solid fa-circle-info text-amber-600"></i>
        <span>Some news feeds were temporarily unreachable (<span id="news-failed-list">{{ implode(', ', $newsData['failed_sources'] ?? []) }}</span>). Showing available verified live articles.</span>
    </div>

    <!-- Error Alert (Shown when all sources fail — NO static/dummy news) -->
    <div id="news-error-banner" class="{{ ($newsData['status'] ?? 'error') === 'error' ? '' : 'hidden' }} bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl p-5 shadow-xs">
        <div class="flex items-start space-x-3">
            <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-triangle-exclamation text-base"></i>
            </div>
            <div class="flex-1">
                <h3 class="text-sm font-bold text-rose-900">Unable to Load Live Freight News</h3>
                <p id="news-error-text" class="text-xs text-rose-700 mt-1">
                    {{ $newsData['error_message'] ?? 'News sources are currently unreachable.' }}
                </p>
            </div>
        </div>
    </div>

    <!-- News Articles Grid -->
    <div id="news-grid" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
        <!-- Populated dynamically by JS -->
    </div>

    <!-- Empty Filter State -->
    <div id="news-empty-state" class="hidden bg-white rounded-2xl border border-slate-200/80 p-10 text-center">
        <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3 text-xl">
            <i class="fa-regular fa-newspaper"></i>
        </div>
        <h3 class="text-sm font-bold text-slate-800">No Matching Articles Found</h3>
        <p class="text-xs text-slate-500 mt-1">Try selecting a different category, country, or clearing your search keywords.</p>
    </div>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    let newsState = @json($newsData);
    let currentCategory = @json($selectedCategory);
    let currentCountry = @json($selectedCountry);

    const searchInput = document.getElementById('news-search-input');
    const countrySelect = document.getElementById('news-country-select');
    const applyBtn = document.getElementById('news-apply-btn');
    const refreshBtn = document.getElementById('news-refresh-btn');
    const refreshIcon = document.getElementById('news-refresh-icon');
    const loadingBanner = document.getElementById('news-loading-banner');
    const partialWarning = document.getElementById('news-partial-warning');
    const failedList = document.getElementById('news-failed-list');
    const errorBanner = document.getElementById('news-error-banner');
    const errorText = document.getElementById('news-error-text');
    const newsGrid = document.getElementById('news-grid');
    const emptyState = document.getElementById('news-empty-state');

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function renderNews() {
        document.getElementById('news-updated-at').textContent = newsState.updated_at || 'Unavailable';
        document.getElementById('news-sources-count').textContent = (newsState.active_sources || []).length;

        if (newsState.status !== 'success') {
            newsGrid.innerHTML = '';
            emptyState.classList.add('hidden');
            partialWarning.classList.add('hidden');
            errorBanner.classList.remove('hidden');
            errorText.textContent = newsState.error_message || 'Unable to load live news.';
            return;
        }

        errorBanner.classList.add('hidden');

        if (Array.isArray(newsState.failed_sources) && newsState.failed_sources.length > 0) {
            failedList.textContent = newsState.failed_sources.join(', ');
            partialWarning.classList.remove('hidden');
        } else {
            partialWarning.classList.add('hidden');
        }

        const articles = newsState.articles || [];
        if (articles.length === 0) {
            newsGrid.innerHTML = '';
            emptyState.classList.remove('hidden');
            return;
        }

        emptyState.classList.add('hidden');

        newsGrid.innerHTML = articles.map(article => {
            const imgHtml = article.image
                ? `<img src="${escapeHtml(article.image)}" alt="${escapeHtml(article.title)}" loading="lazy"
                        onerror="this.parentElement.innerHTML='<div class=\\'w-full h-full bg-gradient-to-br from-navy-900 to-slate-800 flex flex-col items-center justify-center text-slate-300 p-4\\'><i class=\\'fa-solid fa-newspaper text-2xl text-cyan-400 mb-1.5\\'></i><span class=\\'text-[10px] font-bold uppercase tracking-wider text-slate-400\\'>${escapeHtml(article.source)}</span></div>';"
                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">`
                : `<div class="w-full h-full bg-gradient-to-br from-navy-900 to-slate-800 flex flex-col items-center justify-center text-slate-300 p-4">
                        <i class="fa-solid fa-newspaper text-2xl text-cyan-400 mb-1.5"></i>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">${escapeHtml(article.source)}</span>
                   </div>`;

            return `
                <article class="bg-white rounded-2xl border border-slate-200/80 shadow-xs hover:shadow-md transition-all duration-200 overflow-hidden flex flex-col group">
                    <div class="h-44 w-full overflow-hidden bg-slate-100 relative">
                        ${imgHtml}
                        <div class="absolute top-3 left-3 flex flex-wrap gap-1.5">
                            <span class="px-2.5 py-1 rounded-lg bg-navy-900/85 backdrop-blur text-white text-[10px] font-bold">
                                ${escapeHtml(article.category)}
                            </span>
                            <span class="px-2 py-1 rounded-lg bg-white/90 backdrop-blur text-slate-800 text-[10px] font-bold">
                                ${escapeHtml(article.country)}
                            </span>
                        </div>
                    </div>

                    <div class="p-5 flex-1 flex flex-col justify-between space-y-4">
                        <div>
                            <div class="flex items-center justify-between text-[11px] text-slate-400 mb-2 gap-2">
                                <span class="font-bold text-blue-600 truncate"><i class="fa-solid fa-tower-broadcast mr-1"></i> ${escapeHtml(article.source)}</span>
                                <span class="shrink-0 font-mono text-[10px]" title="${escapeHtml(article.published_at)}">${escapeHtml(article.published_human || article.published_at)}</span>
                            </div>

                            <h3 class="text-sm font-extrabold text-slate-900 leading-snug line-clamp-2 group-hover:text-blue-600 transition">
                                ${escapeHtml(article.title)}
                            </h3>

                            <p class="text-xs text-slate-500 mt-2 line-clamp-3 leading-relaxed">
                                ${escapeHtml(article.summary)}
                            </p>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                            <span class="text-[10px] text-slate-400 font-mono truncate">${escapeHtml(article.published_at)}</span>
                            <a href="${escapeHtml(article.url)}" target="_blank" rel="noopener noreferrer"
                                class="inline-flex items-center space-x-1.5 px-3.5 py-2 rounded-xl bg-navy-900 hover:bg-blue-600 text-white text-[11px] font-bold transition shrink-0">
                                <span>Read Full Article</span>
                                <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                            </a>
                        </div>
                    </div>
                </article>
            `;
        }).join('');
    }

    async function fetchNews(forceRefresh = false) {
        loadingBanner.classList.remove('hidden');
        refreshBtn.disabled = true;
        refreshIcon.classList.add('fa-spin');

        const search = searchInput.value.trim();
        currentCountry = countrySelect.value;

        try {
            const params = new URLSearchParams({
                category: currentCategory,
                country: currentCountry,
                search: search,
                refresh: forceRefresh ? '1' : '0',
            });
            const res = await fetch(`{{ route('freight-news.feed') }}?${params.toString()}`, {
                headers: { 'Accept': 'application/json' }
            });
            newsState = await res.json();
        } catch (err) {
            newsState = {
                status: 'error',
                error_message: 'Network error while fetching international freight news.'
            };
        } finally {
            loadingBanner.classList.add('hidden');
            refreshBtn.disabled = false;
            refreshIcon.classList.remove('fa-spin');
            renderNews();
        }
    }

    document.querySelectorAll('.news-category-pill').forEach(pill => {
        pill.addEventListener('click', () => {
            currentCategory = pill.getAttribute('data-category');
            document.querySelectorAll('.news-category-pill').forEach(p => {
                p.classList.remove('bg-blue-600', 'text-white', 'shadow-sm');
                p.classList.add('bg-slate-100', 'text-slate-600');
            });
            pill.classList.remove('bg-slate-100', 'text-slate-600');
            pill.classList.add('bg-blue-600', 'text-white', 'shadow-sm');
            fetchNews(false);
        });
    });

    countrySelect.addEventListener('change', () => fetchNews(false));
    applyBtn.addEventListener('click', () => fetchNews(false));
    searchInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            fetchNews(false);
        }
    });
    refreshBtn.addEventListener('click', () => fetchNews(true));

    // Initial render
    renderNews();
});
</script>
@endpush

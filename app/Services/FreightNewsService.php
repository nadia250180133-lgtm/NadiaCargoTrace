<?php

namespace App\Services;

use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use SimpleXMLElement;

class FreightNewsService
{
    /**
     * 10 Kategori Berita Resmi Freight News.
     *
     * @var array<int, string>
     */
    public const CATEGORIES = [
        'Shipping & Trade',
        'Logistics',
        'Freight & Cargo',
        'Maritime',
        'Aviation',
        'Economy',
        'Global Business',
        'Supply Chain',
        'International Trade',
        'Technology',
    ];

    /**
     * Daftar negara / kawasan untuk filter berita internasional.
     *
     * @var array<string, array{label: string, gl: string, ceid: string}>
     */
    protected array $countries = [
        'ALL' => ['label' => 'All Countries (Global)', 'gl' => 'US', 'ceid' => 'US:en'],
        'US'  => ['label' => 'United States', 'gl' => 'US', 'ceid' => 'US:en'],
        'GB'  => ['label' => 'United Kingdom', 'gl' => 'GB', 'ceid' => 'GB:en'],
        'ID'  => ['label' => 'Indonesia', 'gl' => 'ID', 'ceid' => 'ID:en'],
        'SG'  => ['label' => 'Singapore', 'gl' => 'SG', 'ceid' => 'SG:en'],
        'CN'  => ['label' => 'China', 'gl' => 'CN', 'ceid' => 'CN:en'],
        'JP'  => ['label' => 'Japan', 'gl' => 'JP', 'ceid' => 'JP:en'],
        'DE'  => ['label' => 'Germany', 'gl' => 'DE', 'ceid' => 'DE:en'],
        'NL'  => ['label' => 'Netherlands', 'gl' => 'NL', 'ceid' => 'NL:en'],
        'AE'  => ['label' => 'United Arab Emirates', 'gl' => 'AE', 'ceid' => 'AE:en'],
        'AU'  => ['label' => 'Australia', 'gl' => 'AU', 'ceid' => 'AU:en'],
        'IN'  => ['label' => 'India', 'gl' => 'IN', 'ceid' => 'IN:en'],
    ];

    /**
     * Sumber RSS terpercaya berdasarkan kategori.
     *
     * @var array<int, array{name: string, url: string, category: string, country: string}>
     */
    protected array $trustedFeeds = [
        ['name' => 'gCaptain', 'url' => 'https://gcaptain.com/feed/', 'category' => 'Maritime', 'country' => 'Global'],
        ['name' => 'The Loadstar', 'url' => 'https://theloadstar.com/feed/', 'category' => 'Freight & Cargo', 'country' => 'United Kingdom'],
        ['name' => 'Supply Chain Dive', 'url' => 'https://www.supplychaindive.com/feeds/news/', 'category' => 'Supply Chain', 'country' => 'United States'],
        ['name' => 'Air Cargo News', 'url' => 'https://www.aircargonews.net/feed/', 'category' => 'Aviation', 'country' => 'United Kingdom'],
        ['name' => 'FreightWaves', 'url' => 'https://www.freightwaves.com/feed', 'category' => 'Logistics', 'country' => 'United States'],
        ['name' => 'BBC Business', 'url' => 'https://feeds.bbci.co.uk/news/business/rss.xml', 'category' => 'Economy', 'country' => 'United Kingdom'],
        ['name' => 'BBC Technology', 'url' => 'https://feeds.bbci.co.uk/news/technology/rss.xml', 'category' => 'Technology', 'country' => 'United Kingdom'],
        ['name' => 'CNBC World Economy', 'url' => 'https://search.cnbc.com/rs/search/combinedcms/view.xml?partnerId=wrss01&id=100727362', 'category' => 'Global Business', 'country' => 'United States'],
    ];

    /**
     * Mengambil berita internasional real-time dengan filter kategori, negara, dan pencarian.
     *
     * @return array<string, mixed>
     */
    public function getNews(
        string $category = 'ALL',
        string $country = 'ALL',
        string $search = '',
        bool $forceRefresh = false
    ): array {
        $category = trim($category) ?: 'ALL';
        $country = strtoupper(trim($country) ?: 'ALL');
        $search = trim($search);

        $cacheKey = 'freight_news_' . md5("{$category}|{$country}|{$search}");

        if (!$forceRefresh && Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $timeout = (int) config('services.freight_news.timeout', 10);
        $articles = [];
        $failedSources = [];
        $activeSources = [];

        // 1. Jika ada API key GNews di .env, gunakan sebagai sumber tambahan
        $newsApiKey = config('services.freight_news.api_key');
        if (!empty($newsApiKey)) {
            $gnewsResult = $this->fetchFromGNews($newsApiKey, $category, $country, $search, $timeout);
            if ($gnewsResult['status'] === 'success') {
                $articles = array_merge($articles, $gnewsResult['articles']);
                $activeSources[] = 'GNews International API';
            } else {
                $failedSources[] = 'GNews API';
            }
        }

        // 2. Jika filter negara spesifik atau pencarian spesifik atau kategori Shipping & Trade / International Trade,
        //    sertakan Google News RSS topic query agar berita dari negara/topik tersebut selalu kaya & relevan.
        if ($country !== 'ALL' || $search !== '' || in_array($category, ['Shipping & Trade', 'International Trade'], true)) {
            $gnFeed = $this->fetchGoogleNewsRss($category, $country, $search, $timeout);
            if ($gnFeed['status'] === 'success') {
                $articles = array_merge($articles, $gnFeed['articles']);
                $activeSources[] = 'Google News International RSS';
            } else {
                $failedSources[] = 'Google News RSS';
            }
        }

        // 3. Ambil dari Trusted Direct Industry & Global RSS Feeds
        $feedsToFetch = $this->selectFeeds($category, $country);
        foreach ($feedsToFetch as $feed) {
            try {
                $response = Http::timeout($timeout)
                    ->withHeaders([
                        'User-Agent' => 'NadiaCargoTrace/1.0 (Freight Intelligence Aggregator)',
                        'Accept' => 'application/rss+xml, application/xml, text/xml, */*',
                    ])
                    ->get($feed['url']);

                if (!$response->successful()) {
                    $failedSources[] = $feed['name'];
                    Log::warning("Freight News RSS HTTP {$response->status()} from {$feed['name']}");
                    continue;
                }

                $parsed = $this->parseRssXml($response->body(), $feed['name'], $feed['category'], $feed['country']);
                if (!empty($parsed)) {
                    $articles = array_merge($articles, $parsed);
                    $activeSources[] = $feed['name'];
                }
            } catch (Exception $e) {
                $failedSources[] = $feed['name'];
                Log::warning("Freight News RSS Exception from {$feed['name']}: " . $e->getMessage());
            }
        }

        // 4. Filter berdasarkan kategori, negara, dan kata kunci pencarian
        $filtered = $this->filterArticles($articles, $category, $country, $search);

        // 5. Deduplikasi berdasarkan URL & judul yang dinormalisasi
        $deduplicated = $this->deduplicateArticles($filtered);

        // 6. Urutkan berdasarkan waktu publikasi terbaru
        usort($deduplicated, function (array $a, array $b) {
            return ($b['published_timestamp'] ?? 0) <=> ($a['published_timestamp'] ?? 0);
        });

        $deduplicated = array_slice($deduplicated, 0, 48);

        if (empty($deduplicated) && !empty($failedSources) && empty($activeSources)) {
            return [
                'status' => 'error',
                'articles' => [],
                'categories' => self::CATEGORIES,
                'countries' => $this->countries,
                'updated_at' => now()->toIso8601String(),
                'active_sources' => [],
                'failed_sources' => array_values(array_unique($failedSources)),
                'error_message' => 'Unable to retrieve live news from international RSS/news sources. Please check internet connectivity and try refreshing.',
            ];
        }

        $payload = [
            'status' => 'success',
            'articles' => $deduplicated,
            'total' => count($deduplicated),
            'categories' => self::CATEGORIES,
            'countries' => $this->countries,
            'updated_at' => now()->toIso8601String(),
            'active_sources' => array_values(array_unique($activeSources)),
            'failed_sources' => array_values(array_unique($failedSources)),
        ];

        Cache::put($cacheKey, $payload, now()->addMinutes(10));

        return $payload;
    }

    /**
     * Memilih feed RSS yang relevan dengan kategori yang diminta.
     *
     * @return array<int, array{name: string, url: string, category: string, country: string}>
     */
    protected function selectFeeds(string $category, string $country): array
    {
        if ($category === 'ALL') {
            return $this->trustedFeeds;
        }

        $matched = array_values(array_filter($this->trustedFeeds, function ($feed) use ($category) {
            if ($feed['category'] === $category) {
                return true;
            }
            if ($category === 'Shipping & Trade' && in_array($feed['category'], ['Maritime', 'Freight & Cargo'], true)) {
                return true;
            }
            if ($category === 'International Trade' && in_array($feed['category'], ['Economy', 'Global Business', 'Freight & Cargo'], true)) {
                return true;
            }
            return false;
        }));

        return !empty($matched) ? $matched : $this->trustedFeeds;
    }

    /**
     * Mengambil berita dari Google News RSS untuk topik/negara tertentu.
     *
     * @return array{status: string, articles: array<int, array<string, mixed>>}
     */
    protected function fetchGoogleNewsRss(string $category, string $country, string $search, int $timeout): array
    {
        $countryMeta = $this->countries[$country] ?? $this->countries['ALL'];
        $topicQuery = match ($category) {
            'Shipping & Trade' => 'shipping trade container port',
            'Logistics' => 'logistics freight forwarding',
            'Freight & Cargo' => 'freight cargo air sea',
            'Maritime' => 'maritime shipping vessel port',
            'Aviation' => 'air cargo aviation freight',
            'Economy' => 'global economy trade',
            'Global Business' => 'global business corporations',
            'Supply Chain' => 'supply chain logistics',
            'International Trade' => 'international trade tariffs exports',
            'Technology' => 'logistics technology supply chain AI',
            default => 'freight logistics shipping trade',
        };

        if ($search !== '') {
            $topicQuery = "{$search} freight OR logistics OR trade OR shipping";
        } elseif ($country !== 'ALL') {
            $topicQuery .= ' ' . $countryMeta['label'];
        }

        $url = 'https://news.google.com/rss/search?' . http_build_query([
            'q' => $topicQuery,
            'hl' => 'en-US',
            'gl' => $countryMeta['gl'],
            'ceid' => $countryMeta['ceid'],
        ]);

        try {
            $response = Http::timeout($timeout)
                ->withHeaders(['User-Agent' => 'NadiaCargoTrace/1.0'])
                ->get($url);

            if (!$response->successful()) {
                return ['status' => 'error', 'articles' => []];
            }

            $countryLabel = $country !== 'ALL' ? $countryMeta['label'] : 'Global';
            $catLabel = $category !== 'ALL' ? $category : 'Shipping & Trade';
            $articles = $this->parseRssXml($response->body(), 'Google News', $catLabel, $countryLabel);

            return ['status' => 'success', 'articles' => $articles];
        } catch (Exception $e) {
            Log::warning('Google News RSS failed: ' . $e->getMessage());
            return ['status' => 'error', 'articles' => []];
        }
    }

    /**
     * Opsional: Mengambil berita dari GNews API jika NEWS_API_KEY dikonfigurasi di .env.
     *
     * @return array{status: string, articles: array<int, array<string, mixed>>}
     */
    protected function fetchFromGNews(string $apiKey, string $category, string $country, string $search, int $timeout): array
    {
        $query = $search !== '' ? $search : ($category !== 'ALL' ? $category : 'freight logistics shipping');
        $params = [
            'q' => $query,
            'lang' => 'en',
            'max' => 15,
            'apikey' => $apiKey,
        ];
        if ($country !== 'ALL') {
            $params['country'] = strtolower($country);
        }

        try {
            $response = Http::timeout($timeout)->get('https://gnews.io/api/v4/search', $params);
            if (!$response->successful()) {
                return ['status' => 'error', 'articles' => []];
            }

            $data = $response->json();
            $articles = [];
            foreach ($data['articles'] ?? [] as $item) {
                $url = $item['url'] ?? '';
                if (!filter_var($url, FILTER_VALIDATE_URL)) {
                    continue;
                }
                $publishedAt = isset($item['publishedAt']) ? Carbon::parse($item['publishedAt']) : now();
                $articles[] = [
                    'title' => (string) ($item['title'] ?? ''),
                    'summary' => mb_strimwidth(strip_tags((string) ($item['description'] ?? '')), 0, 220, '...'),
                    'url' => $url,
                    'image' => $item['image'] ?? null,
                    'source' => $item['source']['name'] ?? 'GNews',
                    'category' => $category !== 'ALL' ? $category : 'Global Business',
                    'country' => $country !== 'ALL' ? ($this->countries[$country]['label'] ?? $country) : 'Global',
                    'published_at' => $publishedAt->format('d M Y, H:i') . ' UTC',
                    'published_human' => $publishedAt->diffForHumans(),
                    'published_timestamp' => $publishedAt->timestamp,
                ];
            }

            return ['status' => 'success', 'articles' => $articles];
        } catch (Exception $e) {
            Log::warning('GNews API exception: ' . $e->getMessage());
            return ['status' => 'error', 'articles' => []];
        }
    }

    /**
     * Parse XML RSS 2.0 / Atom menjadi struktur artikel seragam.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function parseRssXml(string $xmlContent, string $defaultSource, string $defaultCategory, string $defaultCountry): array
    {
        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($xmlContent, SimpleXMLElement::class, LIBXML_NOCDATA);
        libxml_clear_errors();

        if ($xml === false) {
            return [];
        }

        $items = $xml->channel->item ?? $xml->entry ?? [];
        $articles = [];

        foreach ($items as $item) {
            $title = trim(html_entity_decode(strip_tags((string) ($item->title ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $link = trim((string) ($item->link ?? ''));
            if ($link === '' && isset($item->link['href'])) {
                $link = trim((string) $item->link['href']);
            }

            // Pastikan link valid & mengarah ke artikel (bukan kosong)
            if ($title === '' || !filter_var($link, FILTER_VALIDATE_URL)) {
                continue;
            }

            $rawDesc = (string) ($item->description ?? $item->summary ?? $item->content ?? '');
            $namespaces = $item->getNamespaces(true);

            // Ekstrak gambar dari media:content, media:thumbnail, enclosure, atau <img> di HTML
            $image = null;
            if (isset($namespaces['media'])) {
                $media = $item->children($namespaces['media']);
                if (isset($media->content) && isset($media->content->attributes()->url)) {
                    $image = (string) $media->content->attributes()->url;
                } elseif (isset($media->thumbnail) && isset($media->thumbnail->attributes()->url)) {
                    $image = (string) $media->thumbnail->attributes()->url;
                }
            }
            if (!$image && isset($item->enclosure) && isset($item->enclosure['url'])) {
                $encType = (string) ($item->enclosure['type'] ?? '');
                if ($encType === '' || str_starts_with($encType, 'image/')) {
                    $image = (string) $item->enclosure['url'];
                }
            }
            if (!$image && preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', $rawDesc, $m)) {
                $image = $m[1];
            }
            if (!$image && isset($namespaces['content'])) {
                $contentEncoded = (string) $item->children($namespaces['content'])->encoded;
                if (preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', $contentEncoded, $m)) {
                    $image = $m[1];
                }
            }

            $cleanSummary = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($rawDesc), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
            $summary = $cleanSummary !== '' ? mb_strimwidth($cleanSummary, 0, 210, '...') : 'Click Read Full Article to view the complete report on the publisher website.';

            $sourceName = $defaultSource;
            if (isset($item->source) && trim((string) $item->source) !== '') {
                $sourceName = trim((string) $item->source);
            }

            $pubDateStr = (string) ($item->pubDate ?? $item->published ?? $item->updated ?? '');
            try {
                $pubCarbon = $pubDateStr !== '' ? Carbon::parse($pubDateStr)->utc() : now()->utc();
            } catch (Exception $e) {
                $pubCarbon = now()->utc();
            }

            $articles[] = [
                'title' => $title,
                'summary' => $summary,
                'url' => $link,
                'image' => ($image && filter_var($image, FILTER_VALIDATE_URL)) ? $image : null,
                'source' => $sourceName,
                'category' => $this->inferCategory($title . ' ' . $summary, $defaultCategory),
                'country' => $defaultCountry,
                'published_at' => $pubCarbon->format('d M Y, H:i') . ' UTC',
                'published_human' => $pubCarbon->diffForHumans(),
                'published_timestamp' => $pubCarbon->timestamp,
            ];

            if (count($articles) >= 20) {
                break;
            }
        }

        return $articles;
    }

    /**
     * Menentukan kategori terbaik jika feed bersifat umum.
     */
    protected function inferCategory(string $text, string $fallback): string
    {
        $lower = strtolower($text);

        if (str_contains($lower, 'air cargo') || str_contains($lower, 'airline') || str_contains($lower, 'aviation') || str_contains($lower, 'airport')) {
            return 'Aviation';
        }
        if (str_contains($lower, 'maritime') || str_contains($lower, 'vessel') || str_contains($lower, 'container ship') || str_contains($lower, 'seaport')) {
            return 'Maritime';
        }
        if (str_contains($lower, 'supply chain')) {
            return 'Supply Chain';
        }
        if (str_contains($lower, 'tariff') || str_contains($lower, 'import') || str_contains($lower, 'export') || str_contains($lower, 'customs')) {
            return 'International Trade';
        }
        if (str_contains($lower, 'freight') || str_contains($lower, 'cargo') || str_contains($lower, 'trucking')) {
            return 'Freight & Cargo';
        }
        if (str_contains($lower, 'logistics') || str_contains($lower, 'warehouse')) {
            return 'Logistics';
        }
        if (str_contains($lower, 'ai ') || str_contains($lower, 'tech') || str_contains($lower, 'software') || str_contains($lower, 'automation')) {
            return 'Technology';
        }

        return $fallback;
    }

    /**
     * Filter artikel berdasarkan kategori, negara, dan kata kunci pencarian.
     *
     * @param array<int, array<string, mixed>> $articles
     * @return array<int, array<string, mixed>>
     */
    protected function filterArticles(array $articles, string $category, string $country, string $search): array
    {
        $countryLabel = $country !== 'ALL' ? strtolower($this->countries[$country]['label'] ?? $country) : '';
        $q = strtolower($search);

        return array_values(array_filter($articles, function (array $a) use ($category, $country, $countryLabel, $q) {
            if ($category !== 'ALL' && strcasecmp($a['category'] ?? '', $category) !== 0) {
                // Izinkan kecocokan terkait untuk kategori gabungan
                $haystackCat = strtolower(($a['title'] ?? '') . ' ' . ($a['summary'] ?? ''));
                if (!str_contains($haystackCat, strtolower(explode(' ', $category)[0]))) {
                    return false;
                }
            }

            if ($country !== 'ALL') {
                $artCountry = strtolower($a['country'] ?? '');
                $artText = strtolower(($a['title'] ?? '') . ' ' . ($a['summary'] ?? ''));
                if ($artCountry !== $countryLabel && !str_contains($artText, $countryLabel)) {
                    return false;
                }
            }

            if ($q !== '') {
                $haystack = strtolower(
                    ($a['title'] ?? '') . ' ' .
                    ($a['summary'] ?? '') . ' ' .
                    ($a['source'] ?? '') . ' ' .
                    ($a['country'] ?? '') . ' ' .
                    ($a['category'] ?? '')
                );
                if (!str_contains($haystack, $q)) {
                    return false;
                }
            }

            return true;
        }));
    }

    /**
     * Menghindari berita duplikat berdasarkan URL dan judul.
     *
     * @param array<int, array<string, mixed>> $articles
     * @return array<int, array<string, mixed>>
     */
    protected function deduplicateArticles(array $articles): array
    {
        $unique = [];
        $seenUrls = [];
        $seenTitles = [];

        foreach ($articles as $article) {
            $normUrl = strtolower(rtrim(strtok($article['url'], '?'), '/'));
            $normTitle = preg_replace('/[^a-z0-9]/', '', strtolower($article['title']));

            if (isset($seenUrls[$normUrl]) || ($normTitle !== '' && isset($seenTitles[$normTitle]))) {
                continue;
            }

            $seenUrls[$normUrl] = true;
            if ($normTitle !== '') {
                $seenTitles[$normTitle] = true;
            }
            $unique[] = $article;
        }

        return $unique;
    }

    /**
     * Daftar negara yang didukung.
     *
     * @return array<string, array{label: string, gl: string, ceid: string}>
     */
    public function getCountries(): array
    {
        return $this->countries;
    }
}

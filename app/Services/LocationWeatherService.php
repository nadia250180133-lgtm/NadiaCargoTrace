<?php

namespace App\Services;

use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class LocationWeatherService
{
    /**
     * Hub bandara & pelabuhan logistik utama untuk quick-access (tetap mendukung pencarian bebas seluruh dunia).
     *
     * @var array<int, array<string, mixed>>
     */
    protected array $majorHubs = [
        ['code' => 'CGK', 'name' => 'Soekarno-Hatta International Airport (CGK)', 'city' => 'Jakarta', 'country' => 'Indonesia', 'lat' => -6.1256, 'lng' => 106.6559, 'type' => 'Airport'],
        ['code' => 'SIN', 'name' => 'Singapore Changi Airport & Port (SIN)', 'city' => 'Singapore', 'country' => 'Singapore', 'lat' => 1.3644, 'lng' => 103.9915, 'type' => 'Airport / Port'],
        ['code' => 'RTM', 'name' => 'Port of Rotterdam', 'city' => 'Rotterdam', 'country' => 'Netherlands', 'lat' => 51.9244, 'lng' => 4.4777, 'type' => 'Seaport'],
        ['code' => 'PVG', 'name' => 'Shanghai Pudong International Airport (PVG)', 'city' => 'Shanghai', 'country' => 'China', 'lat' => 31.1443, 'lng' => 121.8083, 'type' => 'Airport / Port'],
        ['code' => 'DXB', 'name' => 'Dubai International Airport (DXB)', 'city' => 'Dubai', 'country' => 'United Arab Emirates', 'lat' => 25.2532, 'lng' => 55.3657, 'type' => 'Airport'],
        ['code' => 'LHR', 'name' => 'London Heathrow Airport (LHR)', 'city' => 'London', 'country' => 'United Kingdom', 'lat' => 51.4700, 'lng' => -0.4543, 'type' => 'Airport'],
        ['code' => 'LAX', 'name' => 'Los Angeles International Airport & Port (LAX)', 'city' => 'Los Angeles', 'country' => 'United States', 'lat' => 33.9416, 'lng' => -118.4085, 'type' => 'Airport / Port'],
        ['code' => 'NRT', 'name' => 'Tokyo Narita International Airport (NRT)', 'city' => 'Tokyo', 'country' => 'Japan', 'lat' => 35.7720, 'lng' => 140.3929, 'type' => 'Airport'],
    ];

    /**
     * Daftar tambahan kode IATA bandara internasional untuk mendukung pencarian kode bandara langsung.
     *
     * @var array<string, array{name: string, city: string, country: string, lat: float, lng: float}>
     */
    protected array $airportDirectory = [
        'JFK' => ['name' => 'John F. Kennedy International Airport (JFK)', 'city' => 'New York', 'country' => 'United States', 'lat' => 40.6413, 'lng' => -73.7781],
        'AMS' => ['name' => 'Amsterdam Airport Schiphol (AMS)', 'city' => 'Amsterdam', 'country' => 'Netherlands', 'lat' => 52.3105, 'lng' => 4.7683],
        'FRA' => ['name' => 'Frankfurt Airport (FRA)', 'city' => 'Frankfurt', 'country' => 'Germany', 'lat' => 50.0379, 'lng' => 8.5622],
        'HKG' => ['name' => 'Hong Kong International Airport (HKG)', 'city' => 'Hong Kong', 'country' => 'Hong Kong', 'lat' => 22.3080, 'lng' => 113.9185],
        'ICN' => ['name' => 'Incheon International Airport (ICN)', 'city' => 'Seoul', 'country' => 'South Korea', 'lat' => 37.4602, 'lng' => 126.4407],
        'SYD' => ['name' => 'Sydney Kingsford Smith Airport (SYD)', 'city' => 'Sydney', 'country' => 'Australia', 'lat' => -33.9399, 'lng' => 151.1753],
        'KUL' => ['name' => 'Kuala Lumpur International Airport (KUL)', 'city' => 'Kuala Lumpur', 'country' => 'Malaysia', 'lat' => 2.7456, 'lng' => 101.7072],
        'BKK' => ['name' => 'Suvarnabhumi Airport (BKK)', 'city' => 'Bangkok', 'country' => 'Thailand', 'lat' => 13.6900, 'lng' => 100.7501],
        'SUB' => ['name' => 'Juanda International Airport (SUB)', 'city' => 'Surabaya', 'country' => 'Indonesia', 'lat' => -7.3798, 'lng' => 112.7868],
        'DPS' => ['name' => 'Ngurah Rai International Airport (DPS)', 'city' => 'Denpasar', 'country' => 'Indonesia', 'lat' => -8.7482, 'lng' => 115.1672],
        'BOM' => ['name' => 'Chhatrapati Shivaji Maharaj Airport (BOM)', 'city' => 'Mumbai', 'country' => 'India', 'lat' => 19.0896, 'lng' => 72.8656],
        'DOH' => ['name' => 'Hamad International Airport (DOH)', 'city' => 'Doha', 'country' => 'Qatar', 'lat' => 25.2731, 'lng' => 51.6081],
        'IST' => ['name' => 'Istanbul Airport (IST)', 'city' => 'Istanbul', 'country' => 'Turkey', 'lat' => 41.2753, 'lng' => 28.7519],
    ];

    /**
     * Pencarian lokasi global (kota, negara, bandara, pelabuhan) untuk autocomplete.
     *
     * @return array{status: string, results: array<int, array<string, mixed>>, error_message?: string}
     */
    public function searchLocations(string $query): array
    {
        $q = trim($query);
        if (mb_strlen($q) < 2) {
            return ['status' => 'success', 'results' => []];
        }

        $results = [];
        $upperQ = strtoupper($q);

        // 1. Cek kecocokan kode IATA atau nama hub bandara terlebih dahulu
        foreach ($this->majorHubs as $hub) {
            if (
                str_contains(strtoupper($hub['code']), $upperQ) ||
                str_contains(strtolower($hub['name']), strtolower($q)) ||
                str_contains(strtolower($hub['city']), strtolower($q))
            ) {
                $results[] = [
                    'name' => $hub['name'],
                    'city' => $hub['city'],
                    'country' => $hub['country'],
                    'admin1' => $hub['type'],
                    'latitude' => $hub['lat'],
                    'longitude' => $hub['lng'],
                    'label' => "{$hub['name']}, {$hub['country']}",
                ];
            }
        }

        foreach ($this->airportDirectory as $iata => $airport) {
            if ($upperQ === $iata || str_contains(strtolower($airport['name']), strtolower($q))) {
                $results[] = [
                    'name' => $airport['name'],
                    'city' => $airport['city'],
                    'country' => $airport['country'],
                    'admin1' => 'International Airport',
                    'latitude' => $airport['lat'],
                    'longitude' => $airport['lng'],
                    'label' => "{$airport['name']}, {$airport['country']}",
                ];
            }
        }

        // 2. Query Open-Meteo Geocoding API untuk seluruh dunia
        $geocodingUrl = (string) config('services.weather.geocoding_url', 'https://geocoding-api.open-meteo.com/v1/search');
        $timeout = (int) config('services.weather.timeout', 8);

        try {
            $response = Http::timeout($timeout)->get($geocodingUrl, [
                'name' => $q,
                'count' => 8,
                'language' => 'en',
                'format' => 'json',
            ]);

            if ($response->successful()) {
                $data = $response->json();
                foreach ($data['results'] ?? [] as $item) {
                    $name = $item['name'] ?? '';
                    $country = $item['country'] ?? '';
                    $admin1 = $item['admin1'] ?? '';
                    $labelParts = array_filter([$name, $admin1, $country]);

                    $results[] = [
                        'name' => $name,
                        'city' => $name,
                        'country' => $country,
                        'admin1' => $admin1,
                        'latitude' => (float) $item['latitude'],
                        'longitude' => (float) $item['longitude'],
                        'label' => implode(', ', $labelParts),
                    ];
                }
            }
        } catch (Exception $e) {
            Log::warning("Open-Meteo Geocoding failed for '{$q}': " . $e->getMessage());
            if (empty($results)) {
                return [
                    'status' => 'error',
                    'results' => [],
                    'error_message' => 'Location search service is currently unreachable.',
                ];
            }
        }

        // Deduplikasi berdasarkan koordinat yang berdekatan
        $unique = [];
        $seen = [];
        foreach ($results as $r) {
            $key = round($r['latitude'], 2) . ',' . round($r['longitude'], 2);
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $unique[] = $r;
            }
        }

        return [
            'status' => 'success',
            'results' => array_slice($unique, 0, 10),
        ];
    }

    /**
     * Mengambil data cuaca lengkap (saat ini, per jam, 7 hari) dari Open-Meteo Forecast API.
     *
     * @return array<string, mixed>
     */
    public function getFullWeather(float $latitude, float $longitude, string $locationLabel = '', bool $forceRefresh = false): array
    {
        $cacheKey = 'location_weather_' . round($latitude, 3) . '_' . round($longitude, 3);

        if (!$forceRefresh && Cache::has($cacheKey)) {
            $cached = Cache::get($cacheKey);
            if ($locationLabel !== '') {
                $cached['location_label'] = $locationLabel;
            }
            return $cached;
        }

        $forecastUrl = (string) config('services.weather.forecast_url', 'https://api.open-meteo.com/v1/forecast');
        $timeout = (int) config('services.weather.timeout', 8);

        try {
            $response = Http::timeout($timeout)->get($forecastUrl, [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'current' => implode(',', [
                    'temperature_2m',
                    'relative_humidity_2m',
                    'apparent_temperature',
                    'precipitation',
                    'rain',
                    'weather_code',
                    'pressure_msl',
                    'surface_pressure',
                    'wind_speed_10m',
                    'wind_direction_10m',
                    'visibility',
                ]),
                'hourly' => implode(',', [
                    'temperature_2m',
                    'relative_humidity_2m',
                    'precipitation_probability',
                    'weather_code',
                    'wind_speed_10m',
                ]),
                'daily' => implode(',', [
                    'weather_code',
                    'temperature_2m_max',
                    'temperature_2m_min',
                    'precipitation_sum',
                    'precipitation_probability_max',
                    'wind_speed_10m_max',
                ]),
                'forecast_hours' => 24,
                'forecast_days' => 7,
                'timezone' => 'auto',
            ]);

            if (!$response->successful()) {
                Log::warning("Location Weather API HTTP {$response->status()} for {$latitude},{$longitude}");
                return $this->errorResponse("Weather service responded with HTTP {$response->status()}.");
            }

            $data = $response->json();

            if (empty($data['current'])) {
                return $this->errorResponse('Weather API returned incomplete meteorological data.');
            }

            $current = $data['current'];
            $timezone = $data['timezone'] ?? 'UTC';
            $localNow = Carbon::now($timezone);

            $tempC = isset($current['temperature_2m']) ? (float) $current['temperature_2m'] : null;
            $tempF = $tempC !== null ? round(($tempC * 9 / 5) + 32, 1) : null;
            $feelsC = isset($current['apparent_temperature']) ? (float) $current['apparent_temperature'] : null;
            $feelsF = $feelsC !== null ? round(($feelsC * 9 / 5) + 32, 1) : null;

            $weatherCode = (int) ($current['weather_code'] ?? 0);
            $meta = $this->interpretWeatherCode($weatherCode);
            $windDeg = isset($current['wind_direction_10m']) ? (int) $current['wind_direction_10m'] : null;
            $visibilityMeters = isset($current['visibility']) ? (float) $current['visibility'] : null;

            // Prakiraan per jam (24 jam ke depan)
            $hourly = [];
            $hTimes = $data['hourly']['time'] ?? [];
            $hTemps = $data['hourly']['temperature_2m'] ?? [];
            $hCodes = $data['hourly']['weather_code'] ?? [];
            $hPrecipProb = $data['hourly']['precipitation_probability'] ?? [];
            $hWind = $data['hourly']['wind_speed_10m'] ?? [];
            $hHumidity = $data['hourly']['relative_humidity_2m'] ?? [];

            foreach ($hTimes as $i => $timeStr) {
                $c = isset($hTemps[$i]) ? (float) $hTemps[$i] : null;
                $wMeta = $this->interpretWeatherCode((int) ($hCodes[$i] ?? 0));
                $hourly[] = [
                    'time' => Carbon::parse($timeStr, $timezone)->format('H:i'),
                    'date' => Carbon::parse($timeStr, $timezone)->format('d M'),
                    'temp_c' => $c !== null ? round($c, 1) : null,
                    'temp_f' => $c !== null ? round(($c * 9 / 5) + 32, 1) : null,
                    'condition' => $wMeta['label'],
                    'icon' => $wMeta['icon'],
                    'precip_prob' => $hPrecipProb[$i] ?? 0,
                    'wind_speed' => isset($hWind[$i]) ? round((float) $hWind[$i], 1) : null,
                    'humidity' => $hHumidity[$i] ?? null,
                ];
            }

            // Prakiraan 7 hari ke depan
            $daily = [];
            $dTimes = $data['daily']['time'] ?? [];
            $dCodes = $data['daily']['weather_code'] ?? [];
            $dMax = $data['daily']['temperature_2m_max'] ?? [];
            $dMin = $data['daily']['temperature_2m_min'] ?? [];
            $dPrecipSum = $data['daily']['precipitation_sum'] ?? [];
            $dPrecipProb = $data['daily']['precipitation_probability_max'] ?? [];
            $dWindMax = $data['daily']['wind_speed_10m_max'] ?? [];

            foreach ($dTimes as $i => $dateStr) {
                $maxC = isset($dMax[$i]) ? (float) $dMax[$i] : null;
                $minC = isset($dMin[$i]) ? (float) $dMin[$i] : null;
                $wMeta = $this->interpretWeatherCode((int) ($dCodes[$i] ?? 0));
                $dt = Carbon::parse($dateStr, $timezone);
                $daily[] = [
                    'day' => $i === 0 ? 'Today' : $dt->format('D'),
                    'date' => $dt->format('d M Y'),
                    'condition' => $wMeta['label'],
                    'icon' => $wMeta['icon'],
                    'color' => $wMeta['color'],
                    'temp_max_c' => $maxC !== null ? round($maxC, 1) : null,
                    'temp_min_c' => $minC !== null ? round($minC, 1) : null,
                    'temp_max_f' => $maxC !== null ? round(($maxC * 9 / 5) + 32, 1) : null,
                    'temp_min_f' => $minC !== null ? round(($minC * 9 / 5) + 32, 1) : null,
                    'precip_sum' => isset($dPrecipSum[$i]) ? round((float) $dPrecipSum[$i], 1) : 0,
                    'precip_prob' => $dPrecipProb[$i] ?? 0,
                    'wind_max' => isset($dWindMax[$i]) ? round((float) $dWindMax[$i], 1) : null,
                ];
            }

            $payload = [
                'status' => 'success',
                'location_label' => $locationLabel ?: sprintf('%.4f, %.4f', $latitude, $longitude),
                'latitude' => (float) ($data['latitude'] ?? $latitude),
                'longitude' => (float) ($data['longitude'] ?? $longitude),
                'timezone' => $timezone,
                'timezone_abbr' => $data['timezone_abbreviation'] ?? '',
                'local_time' => $localNow->format('H:i'),
                'local_date' => $localNow->format('l, d F Y'),
                'current' => [
                    'temp_c' => $tempC !== null ? round($tempC, 1) : null,
                    'temp_f' => $tempF,
                    'feels_like_c' => $feelsC !== null ? round($feelsC, 1) : null,
                    'feels_like_f' => $feelsF,
                    'condition' => $meta['label'],
                    'icon' => $meta['icon'],
                    'badge_color' => $meta['color'],
                    'humidity' => $current['relative_humidity_2m'] ?? null,
                    'wind_speed' => isset($current['wind_speed_10m']) ? round((float) $current['wind_speed_10m'], 1) : null,
                    'wind_direction_deg' => $windDeg,
                    'wind_direction_cardinal' => $windDeg !== null ? $this->degreesToCardinal($windDeg) : 'N/A',
                    'pressure_hpa' => isset($current['pressure_msl']) ? round((float) $current['pressure_msl'], 1) : (isset($current['surface_pressure']) ? round((float) $current['surface_pressure'], 1) : null),
                    'visibility_km' => $visibilityMeters !== null ? round($visibilityMeters / 1000, 1) : null,
                    'precipitation_mm' => isset($current['precipitation']) ? round((float) $current['precipitation'], 2) : 0.0,
                ],
                'hourly' => $hourly,
                'daily' => $daily,
                'updated_at' => now()->toIso8601String(),
                'source' => 'Open-Meteo Forecast API',
            ];

            Cache::put($cacheKey, $payload, now()->addMinutes(10));

            return $payload;
        } catch (Exception $e) {
            Log::error("Location Weather API Exception: " . $e->getMessage());
            return $this->errorResponse('Connection to Open-Meteo Weather API timed out or failed. Please check your network and retry.');
        }
    }

    /**
     * Daftar hub bandara & pelabuhan utama.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getMajorHubs(): array
    {
        return $this->majorHubs;
    }

    /**
     * Konversi derajat arah angin (0-360) ke arah mata angin.
     */
    protected function degreesToCardinal(int $deg): string
    {
        $dirs = ['N', 'NNE', 'NE', 'ENE', 'E', 'ESE', 'SE', 'SSE', 'S', 'SSW', 'SW', 'WSW', 'W', 'WNW', 'NW', 'NNW'];
        $idx = (int) round((($deg % 360) / 22.5)) % 16;

        return $dirs[$idx];
    }

    /**
     * Terjemahan WMO Weather Code ke label, ikon FontAwesome, dan warna.
     *
     * @return array{label: string, icon: string, color: string}
     */
    protected function interpretWeatherCode(int $code): array
    {
        return match (true) {
            $code === 0 => ['label' => 'Clear Sky', 'icon' => 'fa-solid fa-sun', 'color' => 'amber'],
            $code === 1 => ['label' => 'Mainly Clear', 'icon' => 'fa-solid fa-cloud-sun', 'color' => 'sky'],
            in_array($code, [2, 3], true) => ['label' => 'Partly Cloudy / Overcast', 'icon' => 'fa-solid fa-cloud', 'color' => 'slate'],
            in_array($code, [45, 48], true) => ['label' => 'Fog / Low Visibility', 'icon' => 'fa-solid fa-smog', 'color' => 'slate'],
            in_array($code, [51, 53, 55, 56, 57], true) => ['label' => 'Drizzle', 'icon' => 'fa-solid fa-cloud-rain', 'color' => 'blue'],
            in_array($code, [61, 63, 65, 66, 67, 80, 81, 82], true) => ['label' => 'Rain / Showers', 'icon' => 'fa-solid fa-cloud-showers-heavy', 'color' => 'blue'],
            in_array($code, [71, 73, 75, 77, 85, 86], true) => ['label' => 'Snowfall', 'icon' => 'fa-solid fa-snowflake', 'color' => 'cyan'],
            in_array($code, [95, 96, 99], true) => ['label' => 'Thunderstorm / Squall', 'icon' => 'fa-solid fa-cloud-bolt', 'color' => 'rose'],
            default => ['label' => 'Moderate Conditions', 'icon' => 'fa-solid fa-cloud-sun', 'color' => 'sky'],
        };
    }

    /**
     * Respon error tanpa data palsu.
     *
     * @return array<string, mixed>
     */
    protected function errorResponse(string $message): array
    {
        return [
            'status' => 'error',
            'error_message' => $message,
            'source' => 'Open-Meteo Forecast API',
            'updated_at' => now()->toIso8601String(),
        ];
    }
}

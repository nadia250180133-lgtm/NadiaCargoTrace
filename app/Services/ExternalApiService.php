<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ExternalApiService
{
    /**
     * Timeout request HTTP dalam detik (mencegah server hang jika API eksternal lambat).
     */
    protected int $timeout = 5;

    /**
     * Mengambil kondisi cuaca terkini berdasarkan koordinat geografis (Open-Meteo API).
     * Slide 9 & 31: Menangani success, timeout, HTTP error, dan empty response.
     *
     * @return array{status: string, temperature: ?float, condition: string, wind_speed: ?float}
     */
    public function getWeather(float $latitude, float $longitude): array
    {
        $endpoint = 'https://api.open-meteo.com/v1/forecast';

        try {
            // Gunakan Laravel HTTP Client dengan batas waktu timeout 5 detik
            $response = Http::timeout($this->timeout)->get($endpoint, [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'current' => 'temperature_2m,weather_code,wind_speed_10m',
                'timezone' => 'auto',
            ]);

            // Cek jika HTTP response gagal (4xx atau 5xx)
            if (!$response->successful()) {
                Log::warning("Weather API HTTP Error: Status {$response->status()} for lat:{$latitude}, lng:{$longitude}");
                return $this->fallbackWeatherResponse('Weather service responded with error');
            }

            $data = $response->json();

            // Cek jika response kosong atau tidak memiliki data 'current'
            if (empty($data['current'])) {
                return $this->fallbackWeatherResponse('Weather data unavailable');
            }

            $current = $data['current'];
            $weatherCode = $current['weather_code'] ?? 0;

            return [
                'status' => 'success',
                'temperature' => isset($current['temperature_2m']) ? (float) $current['temperature_2m'] : null,
                'condition' => $this->interpretWeatherCode($weatherCode),
                'wind_speed' => isset($current['wind_speed_10m']) ? (float) $current['wind_speed_10m'] : null,
            ];
        } catch (Exception $e) {
            // Tangani kondisi kegagalan jaringan atau timeout tanpa membuat aplikasi crash
            Log::error("Weather API Exception: " . $e->getMessage());
            return $this->fallbackWeatherResponse('Weather service timeout or unreachable');
        }
    }

    /**
     * Geocoding: Mencari koordinat latitude dan longitude berdasarkan nama lokasi/kota (OSM Nominatim).
     *
     * @return array{latitude: float, longitude: float, display_name: string}|null
     */
    public function geocodeLocation(string $locationName): ?array
    {
        $endpoint = 'https://nominatim.openstreetmap.org/search';

        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders([
                    'User-Agent' => 'NadiaCargoTrace/1.0 (academic-project@cargotrace.local)',
                ])
                ->get($endpoint, [
                    'q' => $locationName,
                    'format' => 'json',
                    'limit' => 1,
                ]);

            if ($response->successful()) {
                $data = $response->json();
                if (!empty($data) && isset($data[0]['lat'], $data[0]['lon'])) {
                    return [
                        'latitude' => (float) $data[0]['lat'],
                        'longitude' => (float) $data[0]['lon'],
                        'display_name' => $data[0]['display_name'] ?? $locationName,
                    ];
                }
            }

            return null;
        } catch (Exception $e) {
            Log::warning("Geocoding Exception for '{$locationName}': " . $e->getMessage());
            return null;
        }
    }

    /**
     * Data fallback jika layanan cuaca gagal merespon (Graceful Degradation).
     */
    protected function fallbackWeatherResponse(string $reason): array
    {
        return [
            'status' => 'fallback',
            'temperature' => null,
            'condition' => $reason,
            'wind_speed' => null,
        ];
    }

    /**
     * Menerjemahkan kode WMO Weather ke deskripsi teks ramah pengguna.
     */
    protected function interpretWeatherCode(int $code): string
    {
        return match (true) {
            $code === 0 => 'Clear Sky',
            in_array($code, [1, 2, 3], true) => 'Partly Cloudy',
            in_array($code, [45, 48], true) => 'Foggy / Low Visibility',
            in_array($code, [51, 53, 55, 61, 63, 65], true) => 'Rain Showers',
            in_array($code, [71, 73, 75, 77, 85, 86], true) => 'Snowy Conditions',
            in_array($code, [95, 96, 99], true) => 'Severe Thunderstorm / Squall',
            default => 'Moderate Conditions',
        };
    }
}
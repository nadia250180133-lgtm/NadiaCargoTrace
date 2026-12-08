<?php

namespace App\Http\Controllers;

use App\Services\LocationWeatherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationWeatherController extends Controller
{
    public function __construct(protected LocationWeatherService $weatherService)
    {
    }

    /**
     * Halaman utama Location Weather (Cuaca Seluruh Dunia).
     */
    public function index(Request $request)
    {
        $hubs = $this->weatherService->getMajorHubs();
        $defaultHub = $hubs[0];

        $lat = $request->filled('lat') ? (float) $request->input('lat') : $defaultHub['lat'];
        $lng = $request->filled('lng') ? (float) $request->input('lng') : $defaultHub['lng'];
        $label = $request->filled('label') ? (string) $request->input('label') : "{$defaultHub['name']}, {$defaultHub['country']}";
        $forceRefresh = $request->boolean('refresh');

        $weather = $this->weatherService->getFullWeather($lat, $lng, $label, $forceRefresh);

        return view('location_weather.index', [
            'weather' => $weather,
            'majorHubs' => $hubs,
            'selectedLabel' => $label,
            'selectedLat' => $lat,
            'selectedLng' => $lng,
        ]);
    }

    /**
     * Endpoint autocomplete pencarian lokasi seluruh dunia (kota, negara, bandara).
     */
    public function search(Request $request): JsonResponse
    {
        $q = (string) $request->input('q', '');
        $res = $this->weatherService->searchLocations($q);

        return response()->json($res, $res['status'] === 'success' ? 200 : 503);
    }

    /**
     * Endpoint JSON untuk mengambil prakiraan cuaca lengkap suatu lokasi.
     */
    public function forecast(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
            'label' => 'nullable|string|max:200',
        ]);

        $weather = $this->weatherService->getFullWeather(
            (float) $validated['lat'],
            (float) $validated['lng'],
            (string) ($validated['label'] ?? ''),
            $request->boolean('refresh')
        );

        return response()->json($weather, $weather['status'] === 'success' ? 200 : 503);
    }
}

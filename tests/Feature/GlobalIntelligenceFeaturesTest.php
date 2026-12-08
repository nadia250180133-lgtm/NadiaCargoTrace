<?php

namespace Tests\Feature;

use App\Services\CurrencyFxService;
use App\Services\FreightNewsService;
use App\Services\LocationWeatherService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GlobalIntelligenceFeaturesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_currency_fx_service_fetches_world_currencies_and_metadata(): void
    {
        Http::fake([
            'https://open.er-api.com/v6/latest/USD' => Http::response([
                'result' => 'success',
                'base_code' => 'USD',
                'time_last_update_utc' => 'Mon, 30 Nov 2026 00:00:01 +0000',
                'time_next_update_utc' => 'Tue, 01 Dec 2026 00:00:01 +0000',
                'rates' => [
                    'USD' => 1,
                    'EUR' => 0.92,
                    'IDR' => 15850.5,
                    'JPY' => 152.3,
                    'GBP' => 0.79,
                    'SGD' => 1.34,
                ],
            ], 200),
        ]);

        $service = new CurrencyFxService();
        $result = $service->getRates('USD', true);

        $this->assertSame('success', $result['status']);
        $this->assertSame('USD', $result['base']);
        $this->assertSame(6, $result['total_currencies']);
        $this->assertArrayHasKey('IDR', $result['rates']);
        $this->assertSame('Rp', $service->getCurrencyMeta('IDR')['symbol']);
        $this->assertSame('€', $service->getCurrencyMeta('EUR')['symbol']);
    }

    public function test_currency_fx_service_returns_error_without_fake_data_on_failure(): void
    {
        Http::fake([
            '*' => Http::response(['result' => 'error', 'error-type' => 'quota-reached'], 503),
        ]);

        $service = new CurrencyFxService();
        $result = $service->getRates('USD', true);

        $this->assertSame('error', $result['status']);
        $this->assertEmpty($result['rates']);
        $this->assertEmpty($result['currencies']);
        $this->assertNotEmpty($result['error_message']);
    }

    public function test_location_weather_service_searches_airports_and_cities(): void
    {
        Http::fake([
            'https://geocoding-api.open-meteo.com/*' => Http::response([
                'results' => [
                    [
                        'name' => 'Rotterdam',
                        'country' => 'Netherlands',
                        'admin1' => 'South Holland',
                        'latitude' => 51.9225,
                        'longitude' => 4.47917,
                    ],
                ],
            ], 200),
        ]);

        $service = new LocationWeatherService();
        $res = $service->searchLocations('Rotterdam');

        $this->assertSame('success', $res['status']);
        $this->assertNotEmpty($res['results']);
        $this->assertSame('Rotterdam', $res['results'][0]['city']);
    }

    public function test_location_weather_service_returns_celsius_fahrenheit_hourly_and_7_day_forecast(): void
    {
        Http::fake([
            'https://api.open-meteo.com/v1/forecast*' => Http::response([
                'latitude' => -6.1256,
                'longitude' => 106.6559,
                'timezone' => 'Asia/Jakarta',
                'timezone_abbreviation' => 'WIB',
                'current' => [
                    'temperature_2m' => 30.0,
                    'apparent_temperature' => 33.5,
                    'relative_humidity_2m' => 75,
                    'precipitation' => 0.2,
                    'weather_code' => 1,
                    'pressure_msl' => 1010.5,
                    'wind_speed_10m' => 14.2,
                    'wind_direction_10m' => 90,
                    'visibility' => 10000,
                ],
                'hourly' => [
                    'time' => ['2026-11-30T13:00', '2026-11-30T14:00'],
                    'temperature_2m' => [30.0, 31.0],
                    'weather_code' => [1, 2],
                    'precipitation_probability' => [10, 20],
                    'wind_speed_10m' => [14.2, 15.0],
                    'relative_humidity_2m' => [75, 72],
                ],
                'daily' => [
                    'time' => ['2026-11-30', '2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04', '2026-12-05', '2026-12-06'],
                    'weather_code' => [1, 2, 61, 0, 1, 3, 95],
                    'temperature_2m_max' => [32, 31, 29, 33, 32, 30, 28],
                    'temperature_2m_min' => [25, 24, 24, 25, 25, 24, 23],
                    'precipitation_sum' => [0.2, 1.0, 12.5, 0, 0.5, 2.0, 18.0],
                    'precipitation_probability_max' => [15, 30, 80, 5, 20, 40, 90],
                    'wind_speed_10m_max' => [16, 18, 22, 14, 15, 19, 28],
                ],
            ], 200),
        ]);

        $service = new LocationWeatherService();
        $weather = $service->getFullWeather(-6.1256, 106.6559, 'Jakarta (CGK)', true);

        $this->assertSame('success', $weather['status']);
        $this->assertEquals(30.0, $weather['current']['temp_c']);
        $this->assertEquals(86.0, $weather['current']['temp_f']);
        $this->assertSame('E', $weather['current']['wind_direction_cardinal']);
        $this->assertEquals(10.0, $weather['current']['visibility_km']);
        $this->assertCount(2, $weather['hourly']);
        $this->assertCount(7, $weather['daily']);
    }

    public function test_freight_news_service_parses_deduplicates_and_preserves_direct_article_links(): void
    {
        $rssXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Test Maritime Feed</title>
    <item>
      <title>Global Container Shipping Rates Surge on Asia-Europe Corridor</title>
      <link>https://gcaptain.com/global-container-shipping-rates-surge-2026/</link>
      <description><![CDATA[<p>Spot freight rates climbed sharply this week across major maritime hubs.</p>]]></description>
      <pubDate>Mon, 30 Nov 2026 06:00:00 +0000</pubDate>
    </item>
    <item>
      <title>Global Container Shipping Rates Surge on Asia-Europe Corridor</title>
      <link>https://gcaptain.com/global-container-shipping-rates-surge-2026/</link>
      <description><![CDATA[<p>Duplicate item that should be removed.</p>]]></description>
      <pubDate>Mon, 30 Nov 2026 06:00:00 +0000</pubDate>
    </item>
  </channel>
</rss>
XML;

        Http::fake([
            'https://gcaptain.com/*' => Http::response($rssXml, 200),
            '*' => Http::response('', 404),
        ]);

        $service = new FreightNewsService();
        $news = $service->getNews('Maritime', 'ALL', '', true);

        $this->assertSame('success', $news['status']);
        $this->assertCount(1, $news['articles']);
        $this->assertSame(
            'https://gcaptain.com/global-container-shipping-rates-surge-2026/',
            $news['articles'][0]['url']
        );
        $this->assertCount(10, FreightNewsService::CATEGORIES);
    }

    public function test_new_routes_require_authentication(): void
    {
        $this->get('/currency-fx')->assertRedirect('/login');
        $this->get('/location-weather')->assertRedirect('/login');
        $this->get('/freight-news')->assertRedirect('/login');
    }
}

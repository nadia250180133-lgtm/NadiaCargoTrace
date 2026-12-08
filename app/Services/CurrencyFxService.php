<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CurrencyFxService
{
    /**
     * Daftar mata uang populer untuk quick-access & reference rates.
     *
     * @var array<int, string>
     */
    protected array $popularCodes = [
        'USD', 'EUR', 'GBP', 'JPY', 'CNY', 'SGD', 'IDR', 'AUD',
        'MYR', 'INR', 'AED', 'KRW', 'CHF', 'CAD', 'SAR', 'THB',
    ];

    /**
     * Metadata simbol dan nama mata uang internasional (ISO 4217).
     *
     * @var array<string, array{name: string, symbol: string, country: string}>
     */
    protected array $currencyMetadata = [
        'AED' => ['name' => 'UAE Dirham', 'symbol' => 'د.إ', 'country' => 'United Arab Emirates'],
        'AFN' => ['name' => 'Afghan Afghani', 'symbol' => '؋', 'country' => 'Afghanistan'],
        'ALL' => ['name' => 'Albanian Lek', 'symbol' => 'L', 'country' => 'Albania'],
        'AMD' => ['name' => 'Armenian Dram', 'symbol' => '֏', 'country' => 'Armenia'],
        'ANG' => ['name' => 'Netherlands Antillian Guilder', 'symbol' => 'ƒ', 'country' => 'Curaçao / Sint Maarten'],
        'AOA' => ['name' => 'Angolan Kwanza', 'symbol' => 'Kz', 'country' => 'Angola'],
        'ARS' => ['name' => 'Argentine Peso', 'symbol' => '$', 'country' => 'Argentina'],
        'AUD' => ['name' => 'Australian Dollar', 'symbol' => 'A$', 'country' => 'Australia'],
        'AWG' => ['name' => 'Aruban Florin', 'symbol' => 'ƒ', 'country' => 'Aruba'],
        'AZN' => ['name' => 'Azerbaijani Manat', 'symbol' => '₼', 'country' => 'Azerbaijan'],
        'BAM' => ['name' => 'Bosnia-Herzegovina Convertible Mark', 'symbol' => 'KM', 'country' => 'Bosnia and Herzegovina'],
        'BBD' => ['name' => 'Barbadian Dollar', 'symbol' => 'Bds$', 'country' => 'Barbados'],
        'BDT' => ['name' => 'Bangladeshi Taka', 'symbol' => '৳', 'country' => 'Bangladesh'],
        'BGN' => ['name' => 'Bulgarian Lev', 'symbol' => 'лв', 'country' => 'Bulgaria'],
        'BHD' => ['name' => 'Bahraini Dinar', 'symbol' => '.د.ب', 'country' => 'Bahrain'],
        'BIF' => ['name' => 'Burundian Franc', 'symbol' => 'FBu', 'country' => 'Burundi'],
        'BMD' => ['name' => 'Bermudian Dollar', 'symbol' => '$', 'country' => 'Bermuda'],
        'BND' => ['name' => 'Brunei Dollar', 'symbol' => 'B$', 'country' => 'Brunei'],
        'BOB' => ['name' => 'Bolivian Boliviano', 'symbol' => 'Bs.', 'country' => 'Bolivia'],
        'BRL' => ['name' => 'Brazilian Real', 'symbol' => 'R$', 'country' => 'Brazil'],
        'BSD' => ['name' => 'Bahamian Dollar', 'symbol' => 'B$', 'country' => 'Bahamas'],
        'BTN' => ['name' => 'Bhutanese Ngultrum', 'symbol' => 'Nu.', 'country' => 'Bhutan'],
        'BWP' => ['name' => 'Botswanan Pula', 'symbol' => 'P', 'country' => 'Botswana'],
        'BYN' => ['name' => 'Belarusian Ruble', 'symbol' => 'Br', 'country' => 'Belarus'],
        'BZD' => ['name' => 'Belize Dollar', 'symbol' => 'BZ$', 'country' => 'Belize'],
        'CAD' => ['name' => 'Canadian Dollar', 'symbol' => 'C$', 'country' => 'Canada'],
        'CDF' => ['name' => 'Congolese Franc', 'symbol' => 'FC', 'country' => 'DR Congo'],
        'CHF' => ['name' => 'Swiss Franc', 'symbol' => 'CHF', 'country' => 'Switzerland'],
        'CLP' => ['name' => 'Chilean Peso', 'symbol' => 'CLP$', 'country' => 'Chile'],
        'CNY' => ['name' => 'Chinese Yuan Renminbi', 'symbol' => '¥', 'country' => 'China'],
        'COP' => ['name' => 'Colombian Peso', 'symbol' => 'COL$', 'country' => 'Colombia'],
        'CRC' => ['name' => 'Costa Rican Colón', 'symbol' => '₡', 'country' => 'Costa Rica'],
        'CUP' => ['name' => 'Cuban Peso', 'symbol' => '₱', 'country' => 'Cuba'],
        'CVE' => ['name' => 'Cape Verdean Escudo', 'symbol' => 'Esc', 'country' => 'Cape Verde'],
        'CZK' => ['name' => 'Czech Koruna', 'symbol' => 'Kč', 'country' => 'Czech Republic'],
        'DJF' => ['name' => 'Djiboutian Franc', 'symbol' => 'Fdj', 'country' => 'Djibouti'],
        'DKK' => ['name' => 'Danish Krone', 'symbol' => 'kr', 'country' => 'Denmark'],
        'DOP' => ['name' => 'Dominican Peso', 'symbol' => 'RD$', 'country' => 'Dominican Republic'],
        'DZD' => ['name' => 'Algerian Dinar', 'symbol' => 'د.ج', 'country' => 'Algeria'],
        'EGP' => ['name' => 'Egyptian Pound', 'symbol' => 'E£', 'country' => 'Egypt'],
        'ERN' => ['name' => 'Eritrean Nakfa', 'symbol' => 'Nfk', 'country' => 'Eritrea'],
        'ETB' => ['name' => 'Ethiopian Birr', 'symbol' => 'Br', 'country' => 'Ethiopia'],
        'EUR' => ['name' => 'Euro', 'symbol' => '€', 'country' => 'European Union'],
        'FJD' => ['name' => 'Fijian Dollar', 'symbol' => 'FJ$', 'country' => 'Fiji'],
        'FKP' => ['name' => 'Falkland Islands Pound', 'symbol' => '£', 'country' => 'Falkland Islands'],
        'GBP' => ['name' => 'British Pound Sterling', 'symbol' => '£', 'country' => 'United Kingdom'],
        'GEL' => ['name' => 'Georgian Lari', 'symbol' => '₾', 'country' => 'Georgia'],
        'GHS' => ['name' => 'Ghanaian Cedi', 'symbol' => '₵', 'country' => 'Ghana'],
        'GIP' => ['name' => 'Gibraltar Pound', 'symbol' => '£', 'country' => 'Gibraltar'],
        'GMD' => ['name' => 'Gambian Dalasi', 'symbol' => 'D', 'country' => 'Gambia'],
        'GNF' => ['name' => 'Guinean Franc', 'symbol' => 'FG', 'country' => 'Guinea'],
        'GTQ' => ['name' => 'Guatemalan Quetzal', 'symbol' => 'Q', 'country' => 'Guatemala'],
        'GYD' => ['name' => 'Guyanaese Dollar', 'symbol' => 'G$', 'country' => 'Guyana'],
        'HKD' => ['name' => 'Hong Kong Dollar', 'symbol' => 'HK$', 'country' => 'Hong Kong'],
        'HNL' => ['name' => 'Honduran Lempira', 'symbol' => 'L', 'country' => 'Honduras'],
        'HRK' => ['name' => 'Croatian Kuna', 'symbol' => 'kn', 'country' => 'Croatia'],
        'HTG' => ['name' => 'Haitian Gourde', 'symbol' => 'G', 'country' => 'Haiti'],
        'HUF' => ['name' => 'Hungarian Forint', 'symbol' => 'Ft', 'country' => 'Hungary'],
        'IDR' => ['name' => 'Indonesian Rupiah', 'symbol' => 'Rp', 'country' => 'Indonesia'],
        'ILS' => ['name' => 'Israeli New Shekel', 'symbol' => '₪', 'country' => 'Israel'],
        'INR' => ['name' => 'Indian Rupee', 'symbol' => '₹', 'country' => 'India'],
        'IQD' => ['name' => 'Iraqi Dinar', 'symbol' => 'ع.د', 'country' => 'Iraq'],
        'IRR' => ['name' => 'Iranian Rial', 'symbol' => '﷼', 'country' => 'Iran'],
        'ISK' => ['name' => 'Icelandic Króna', 'symbol' => 'kr', 'country' => 'Iceland'],
        'JMD' => ['name' => 'Jamaican Dollar', 'symbol' => 'J$', 'country' => 'Jamaica'],
        'JOD' => ['name' => 'Jordanian Dinar', 'symbol' => 'JD', 'country' => 'Jordan'],
        'JPY' => ['name' => 'Japanese Yen', 'symbol' => '¥', 'country' => 'Japan'],
        'KES' => ['name' => 'Kenyan Shilling', 'symbol' => 'KSh', 'country' => 'Kenya'],
        'KGS' => ['name' => 'Kyrgystani Som', 'symbol' => 'с', 'country' => 'Kyrgyzstan'],
        'KHR' => ['name' => 'Cambodian Riel', 'symbol' => '៛', 'country' => 'Cambodia'],
        'KMF' => ['name' => 'Comorian Franc', 'symbol' => 'CF', 'country' => 'Comoros'],
        'KRW' => ['name' => 'South Korean Won', 'symbol' => '₩', 'country' => 'South Korea'],
        'KWD' => ['name' => 'Kuwaiti Dinar', 'symbol' => 'د.ك', 'country' => 'Kuwait'],
        'KYD' => ['name' => 'Cayman Islands Dollar', 'symbol' => 'CI$', 'country' => 'Cayman Islands'],
        'KZT' => ['name' => 'Kazakhstani Tenge', 'symbol' => '₸', 'country' => 'Kazakhstan'],
        'LAK' => ['name' => 'Laotian Kip', 'symbol' => '₭', 'country' => 'Laos'],
        'LBP' => ['name' => 'Lebanese Pound', 'symbol' => 'ل.ل', 'country' => 'Lebanon'],
        'LKR' => ['name' => 'Sri Lankan Rupee', 'symbol' => 'Rs', 'country' => 'Sri Lanka'],
        'LRD' => ['name' => 'Liberian Dollar', 'symbol' => 'L$', 'country' => 'Liberia'],
        'LSL' => ['name' => 'Lesotho Loti', 'symbol' => 'L', 'country' => 'Lesotho'],
        'LYD' => ['name' => 'Libyan Dinar', 'symbol' => 'ل.د', 'country' => 'Libya'],
        'MAD' => ['name' => 'Moroccan Dirham', 'symbol' => 'د.م.', 'country' => 'Morocco'],
        'MDL' => ['name' => 'Moldovan Leu', 'symbol' => 'L', 'country' => 'Moldova'],
        'MGA' => ['name' => 'Malagasy Ariary', 'symbol' => 'Ar', 'country' => 'Madagascar'],
        'MKD' => ['name' => 'Macedonian Denar', 'symbol' => 'ден', 'country' => 'North Macedonia'],
        'MMK' => ['name' => 'Myanmar Kyat', 'symbol' => 'K', 'country' => 'Myanmar'],
        'MNT' => ['name' => 'Mongolian Tugrik', 'symbol' => '₮', 'country' => 'Mongolia'],
        'MOP' => ['name' => 'Macanese Pataca', 'symbol' => 'MOP$', 'country' => 'Macau'],
        'MRU' => ['name' => 'Mauritanian Ouguiya', 'symbol' => 'UM', 'country' => 'Mauritania'],
        'MUR' => ['name' => 'Mauritian Rupee', 'symbol' => '₨', 'country' => 'Mauritius'],
        'MVR' => ['name' => 'Maldivian Rufiyaa', 'symbol' => 'Rf', 'country' => 'Maldives'],
        'MWK' => ['name' => 'Malawian Kwacha', 'symbol' => 'MK', 'country' => 'Malawi'],
        'MXN' => ['name' => 'Mexican Peso', 'symbol' => 'Mex$', 'country' => 'Mexico'],
        'MYR' => ['name' => 'Malaysian Ringgit', 'symbol' => 'RM', 'country' => 'Malaysia'],
        'MZN' => ['name' => 'Mozambican Metical', 'symbol' => 'MT', 'country' => 'Mozambique'],
        'NAD' => ['name' => 'Namibian Dollar', 'symbol' => 'N$', 'country' => 'Namibia'],
        'NGN' => ['name' => 'Nigerian Naira', 'symbol' => '₦', 'country' => 'Nigeria'],
        'NIO' => ['name' => 'Nicaraguan Córdoba', 'symbol' => 'C$', 'country' => 'Nicaragua'],
        'NOK' => ['name' => 'Norwegian Krone', 'symbol' => 'kr', 'country' => 'Norway'],
        'NPR' => ['name' => 'Nepalese Rupee', 'symbol' => '₨', 'country' => 'Nepal'],
        'NZD' => ['name' => 'New Zealand Dollar', 'symbol' => 'NZ$', 'country' => 'New Zealand'],
        'OMR' => ['name' => 'Omani Rial', 'symbol' => 'ر.ع.', 'country' => 'Oman'],
        'PAB' => ['name' => 'Panamanian Balboa', 'symbol' => 'B/.', 'country' => 'Panama'],
        'PEN' => ['name' => 'Peruvian Sol', 'symbol' => 'S/', 'country' => 'Peru'],
        'PGK' => ['name' => 'Papua New Guinean Kina', 'symbol' => 'K', 'country' => 'Papua New Guinea'],
        'PHP' => ['name' => 'Philippine Peso', 'symbol' => '₱', 'country' => 'Philippines'],
        'PKR' => ['name' => 'Pakistani Rupee', 'symbol' => '₨', 'country' => 'Pakistan'],
        'PLN' => ['name' => 'Polish Złoty', 'symbol' => 'zł', 'country' => 'Poland'],
        'PYG' => ['name' => 'Paraguayan Guarani', 'symbol' => '₲', 'country' => 'Paraguay'],
        'QAR' => ['name' => 'Qatari Riyal', 'symbol' => 'ر.ق', 'country' => 'Qatar'],
        'RON' => ['name' => 'Romanian Leu', 'symbol' => 'lei', 'country' => 'Romania'],
        'RSD' => ['name' => 'Serbian Dinar', 'symbol' => 'дин.', 'country' => 'Serbia'],
        'RUB' => ['name' => 'Russian Ruble', 'symbol' => '₽', 'country' => 'Russia'],
        'RWF' => ['name' => 'Rwandan Franc', 'symbol' => 'RF', 'country' => 'Rwanda'],
        'SAR' => ['name' => 'Saudi Riyal', 'symbol' => '﷼', 'country' => 'Saudi Arabia'],
        'SBD' => ['name' => 'Solomon Islands Dollar', 'symbol' => 'SI$', 'country' => 'Solomon Islands'],
        'SCR' => ['name' => 'Seychellois Rupee', 'symbol' => '₨', 'country' => 'Seychelles'],
        'SDG' => ['name' => 'Sudanese Pound', 'symbol' => 'ج.س.', 'country' => 'Sudan'],
        'SEK' => ['name' => 'Swedish Krona', 'symbol' => 'kr', 'country' => 'Sweden'],
        'SGD' => ['name' => 'Singapore Dollar', 'symbol' => 'S$', 'country' => 'Singapore'],
        'SHP' => ['name' => 'Saint Helena Pound', 'symbol' => '£', 'country' => 'Saint Helena'],
        'SLE' => ['name' => 'Sierra Leonean Leone', 'symbol' => 'Le', 'country' => 'Sierra Leone'],
        'SOS' => ['name' => 'Somali Shilling', 'symbol' => 'Sh', 'country' => 'Somalia'],
        'SRD' => ['name' => 'Surinamese Dollar', 'symbol' => '$', 'country' => 'Suriname'],
        'SSP' => ['name' => 'South Sudanese Pound', 'symbol' => '£', 'country' => 'South Sudan'],
        'STN' => ['name' => 'São Tomé & Príncipe Dobra', 'symbol' => 'Db', 'country' => 'São Tomé and Príncipe'],
        'SYP' => ['name' => 'Syrian Pound', 'symbol' => '£S', 'country' => 'Syria'],
        'SZL' => ['name' => 'Swazi Lilangeni', 'symbol' => 'E', 'country' => 'Eswatini'],
        'THB' => ['name' => 'Thai Baht', 'symbol' => '฿', 'country' => 'Thailand'],
        'TJS' => ['name' => 'Tajikistani Somoni', 'symbol' => 'SM', 'country' => 'Tajikistan'],
        'TMT' => ['name' => 'Turkmenistani Manat', 'symbol' => 'm', 'country' => 'Turkmenistan'],
        'TND' => ['name' => 'Tunisian Dinar', 'symbol' => 'د.ت', 'country' => 'Tunisia'],
        'TOP' => ['name' => 'Tongan Paʻanga', 'symbol' => 'T$', 'country' => 'Tonga'],
        'TRY' => ['name' => 'Turkish Lira', 'symbol' => '₺', 'country' => 'Turkey'],
        'TTD' => ['name' => 'Trinidad & Tobago Dollar', 'symbol' => 'TT$', 'country' => 'Trinidad and Tobago'],
        'TWD' => ['name' => 'New Taiwan Dollar', 'symbol' => 'NT$', 'country' => 'Taiwan'],
        'TZS' => ['name' => 'Tanzanian Shilling', 'symbol' => 'TSh', 'country' => 'Tanzania'],
        'UAH' => ['name' => 'Ukrainian Hryvnia', 'symbol' => '₴', 'country' => 'Ukraine'],
        'UGX' => ['name' => 'Ugandan Shilling', 'symbol' => 'USh', 'country' => 'Uganda'],
        'USD' => ['name' => 'US Dollar', 'symbol' => '$', 'country' => 'United States'],
        'UYU' => ['name' => 'Uruguayan Peso', 'symbol' => '$U', 'country' => 'Uruguay'],
        'UZS' => ['name' => 'Uzbekistani Som', 'symbol' => 'soʻm', 'country' => 'Uzbekistan'],
        'VES' => ['name' => 'Venezuelan Bolívar', 'symbol' => 'Bs.S', 'country' => 'Venezuela'],
        'VND' => ['name' => 'Vietnamese Dong', 'symbol' => '₫', 'country' => 'Vietnam'],
        'VUV' => ['name' => 'Vanuatu Vatu', 'symbol' => 'VT', 'country' => 'Vanuatu'],
        'WST' => ['name' => 'Samoan Tala', 'symbol' => 'WS$', 'country' => 'Samoa'],
        'XAF' => ['name' => 'Central African CFA Franc', 'symbol' => 'FCFA', 'country' => 'CEMAC'],
        'XCD' => ['name' => 'East Caribbean Dollar', 'symbol' => 'EC$', 'country' => 'OECS'],
        'XOF' => ['name' => 'West African CFA Franc', 'symbol' => 'CFA', 'country' => 'WAEMU'],
        'XPF' => ['name' => 'CFP Franc', 'symbol' => '₣', 'country' => 'French Polynesia'],
        'YER' => ['name' => 'Yemeni Rial', 'symbol' => '﷼', 'country' => 'Yemen'],
        'ZAR' => ['name' => 'South African Rand', 'symbol' => 'R', 'country' => 'South Africa'],
        'ZMW' => ['name' => 'Zambian Kwacha', 'symbol' => 'ZK', 'country' => 'Zambia'],
        'ZWL' => ['name' => 'Zimbabwean Dollar', 'symbol' => 'Z$', 'country' => 'Zimbabwe'],
    ];

    /**
     * Mengambil nilai tukar mata uang real-time dari API terpercaya.
     *
     * @return array<string, mixed>
     */
    public function getRates(string $base = 'USD', bool $forceRefresh = false): array
    {
        $base = strtoupper(trim($base));
        if (!preg_match('/^[A-Z]{3}$/', $base)) {
            $base = 'USD';
        }

        $cacheKey = "currency_fx_rates_{$base}";

        if (!$forceRefresh && Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $apiKey = config('services.currency_fx.key');
        $baseUrl = rtrim((string) config('services.currency_fx.url', 'https://open.er-api.com/v6/latest'), '/');
        $timeout = (int) config('services.currency_fx.timeout', 8);

        $endpoint = !empty($apiKey)
            ? "https://v6.exchangerate-api.com/v6/{$apiKey}/latest/{$base}"
            : "{$baseUrl}/{$base}";

        $sourceLabel = !empty($apiKey)
            ? 'ExchangeRate-API v6 (Authenticated)'
            : 'ExchangeRate-API Open Access (open.er-api.com)';

        try {
            $response = Http::timeout($timeout)
                ->acceptJson()
                ->get($endpoint);

            if (!$response->successful()) {
                Log::warning("Currency FX API HTTP {$response->status()} for base {$base}");
                return $this->errorResponse(
                    "Unable to fetch live exchange rates (HTTP {$response->status()}). Please verify internet connectivity or try again shortly.",
                    $base,
                    $sourceLabel
                );
            }

            $data = $response->json();

            if (!is_array($data) || ($data['result'] ?? '') !== 'success') {
                $apiError = $data['error-type'] ?? 'Unexpected API response format';
                Log::warning("Currency FX API error payload for base {$base}: {$apiError}");
                return $this->errorResponse(
                    "Exchange rate provider returned an error: {$apiError}.",
                    $base,
                    $sourceLabel
                );
            }

            $rates = $data['conversion_rates'] ?? $data['rates'] ?? [];
            if (empty($rates) || !is_array($rates)) {
                return $this->errorResponse(
                    'Exchange rate provider returned an empty rate table.',
                    $base,
                    $sourceLabel
                );
            }

            ksort($rates);

            $currencies = [];
            foreach ($rates as $code => $rate) {
                $meta = $this->getCurrencyMeta((string) $code);
                $currencies[] = [
                    'code' => (string) $code,
                    'name' => $meta['name'],
                    'symbol' => $meta['symbol'],
                    'country' => $meta['country'],
                    'rate' => (float) $rate,
                    'is_popular' => in_array((string) $code, $this->popularCodes, true),
                ];
            }

            $payload = [
                'status' => 'success',
                'base' => $data['base_code'] ?? $base,
                'rates' => $rates,
                'currencies' => $currencies,
                'popular_codes' => $this->popularCodes,
                'updated_at' => $data['time_last_update_utc'] ?? now()->toIso8601String(),
                'next_update_at' => $data['time_next_update_utc'] ?? null,
                'fetched_at' => now()->toIso8601String(),
                'source' => $sourceLabel,
                'total_currencies' => count($currencies),
            ];

            Cache::put($cacheKey, $payload, now()->addMinutes(15));

            return $payload;
        } catch (Exception $e) {
            Log::error("Currency FX API Exception for base {$base}: " . $e->getMessage());

            return $this->errorResponse(
                'Connection to the live currency exchange API timed out or failed. No fallback or synthetic rates are shown.',
                $base,
                $sourceLabel
            );
        }
    }

    /**
     * Mendapatkan metadata simbol & nama untuk suatu kode mata uang.
     *
     * @return array{name: string, symbol: string, country: string}
     */
    public function getCurrencyMeta(string $code): array
    {
        $code = strtoupper($code);

        return $this->currencyMetadata[$code] ?? [
            'name' => $code . ' Currency',
            'symbol' => $code,
            'country' => 'International',
        ];
    }

    /**
     * Daftar kode mata uang populer.
     *
     * @return array<int, string>
     */
    public function getPopularCodes(): array
    {
        return $this->popularCodes;
    }

    /**
     * Struktur respon error tanpa data palsu.
     *
     * @return array<string, mixed>
     */
    protected function errorResponse(string $message, string $base, string $source): array
    {
        return [
            'status' => 'error',
            'base' => $base,
            'rates' => [],
            'currencies' => [],
            'popular_codes' => $this->popularCodes,
            'updated_at' => null,
            'next_update_at' => null,
            'fetched_at' => now()->toIso8601String(),
            'source' => $source,
            'total_currencies' => 0,
            'error_message' => $message,
        ];
    }
}

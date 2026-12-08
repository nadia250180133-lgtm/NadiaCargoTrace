<?php

namespace App\Http\Controllers;

use App\Services\CurrencyFxService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CurrencyFxController extends Controller
{
    public function __construct(protected CurrencyFxService $currencyFxService)
    {
    }

    /**
     * Halaman utama Currency FX (Konversi Mata Uang Seluruh Dunia).
     */
    public function index(Request $request)
    {
        $base = strtoupper($request->input('from', 'USD'));
        $target = strtoupper($request->input('to', 'IDR'));
        $amount = max(0, (float) $request->input('amount', 1000));
        $forceRefresh = $request->boolean('refresh');

        $fxData = $this->currencyFxService->getRates($base, $forceRefresh);

        return view('currency_fx.index', [
            'fxData' => $fxData,
            'initialFrom' => $fxData['base'] ?? $base,
            'initialTo' => $target,
            'initialAmount' => $amount,
        ]);
    }

    /**
     * Endpoint JSON untuk refresh / ganti base currency secara dinamis (AJAX).
     */
    public function rates(Request $request): JsonResponse
    {
        $base = strtoupper($request->input('base', 'USD'));
        $forceRefresh = $request->boolean('refresh');

        $fxData = $this->currencyFxService->getRates($base, $forceRefresh);

        return response()->json($fxData, $fxData['status'] === 'success' ? 200 : 503);
    }
}

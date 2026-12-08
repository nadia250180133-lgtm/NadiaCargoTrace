<?php

namespace App\Http\Controllers;

use App\Services\FreightNewsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FreightNewsController extends Controller
{
    public function __construct(protected FreightNewsService $freightNewsService)
    {
    }

    /**
     * Halaman utama Freight News (Berita Internasional Real-Time).
     */
    public function index(Request $request)
    {
        $category = (string) $request->input('category', 'ALL');
        $country = (string) $request->input('country', 'ALL');
        $search = (string) $request->input('search', '');
        $forceRefresh = $request->boolean('refresh');

        $newsData = $this->freightNewsService->getNews($category, $country, $search, $forceRefresh);

        return view('freight_news.index', [
            'newsData' => $newsData,
            'selectedCategory' => $category,
            'selectedCountry' => $country,
            'searchQuery' => $search,
        ]);
    }

    /**
     * Endpoint JSON untuk refresh / filter / pencarian berita secara dinamis.
     */
    public function feed(Request $request): JsonResponse
    {
        $category = (string) $request->input('category', 'ALL');
        $country = (string) $request->input('country', 'ALL');
        $search = (string) $request->input('search', '');
        $forceRefresh = $request->boolean('refresh');

        $newsData = $this->freightNewsService->getNews($category, $country, $search, $forceRefresh);

        return response()->json($newsData, $newsData['status'] === 'success' ? 200 : 503);
    }
}

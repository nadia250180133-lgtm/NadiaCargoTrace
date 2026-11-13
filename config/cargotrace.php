<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Skenario Kelompok & Rute Logistik (Slide 23)
    |--------------------------------------------------------------------------
    */
    'scenario' => env('CARGOTRACE_SCENARIO', 'Group A'),
    'primary_route' => 'Southeast Asia -> Europe',
    'primary_exception' => 'CUSTOMS_HOLD',

    /*
    |--------------------------------------------------------------------------
    | Delay Severity Thresholds (dalam satuan Jam) - Slide 8 & 23
    |--------------------------------------------------------------------------
    | Aturan deterministik:
    | - 0 s/d low_threshold jam        => Severity: LOW
    | - > low_threshold s/d medium_threshold jam => Severity: MEDIUM
    | - > medium_threshold jam         => Severity: HIGH
    */
    'delay_thresholds' => [
        'low' => (int) env('DELAY_THRESHOLD_LOW', 6),       // 0 - 6 jam = LOW
        'medium' => (int) env('DELAY_THRESHOLD_MEDIUM', 24), // > 6 - 24 jam = MEDIUM
        // Di atas 24 jam otomatis dinilai HIGH
    ],

    /*
    |--------------------------------------------------------------------------
    | Satuan Standar Kargo
    |--------------------------------------------------------------------------
    */
    'weight_unit' => 'kg',
    'volume_unit' => 'CBM', // Cubic Meters
];
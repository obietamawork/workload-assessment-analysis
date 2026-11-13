<?php

return [

    /*
    | Layanan AI: OpenRouter. API key hanya dibaca dari .env dan tidak pernah ditulis ke log.
    */

    'openrouter' => [
        'api_key' => env('OPENROUTER_API_KEY'),
        'base_url' => env('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1'),
        'model' => env('OPENROUTER_MODEL', 'deepseek/deepseek-v4.1-flash-1017'),
        'timeout' => (int) env('OPENROUTER_TIMEOUT', 60),
        'seed' => 2026,
        'max_tokens' => 8000,

        // Mode "berpikir" model dimatikan supaya cepat dan hemat. Bisa diganti lewat .env,
        // misalnya OPENROUTER_REASONING_EFFORT=low.
        'reasoning' => env('OPENROUTER_REASONING_EFFORT')
            ? ['effort' => env('OPENROUTER_REASONING_EFFORT')]
            : ['enabled' => false],
    ],

    /*
    | Coba ulang. Gangguan sementara (koneksi, 408, 429, 5xx) dicoba lagi dengan jeda
    | yang makin panjang; jawaban yang tidak valid diminta ulang dengan daftar kesalahannya.
    */

    'retry' => [
        'backoff_seconds' => [10, 30, 60],
        'max_retry_after_seconds' => 120,
        'invalid_response_retries' => 2,
    ],

    /*
    | Mode simulasi gagal untuk demo: 0.3 berarti sekitar 30% panggilan pura-pura gagal
    | sementara, supaya retry terlihat. Nilai bawaan 0 (mati).
    */

    'simulate_failure_rate' => (float) env('AI_SIMULATE_FAILURE_RATE', 0),

];

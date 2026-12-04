<?php

return [

    'api_key' => env('ANTHROPIC_API_KEY'),

    'base_url' => env('ANTHROPIC_BASE_URL', 'https://api.anthropic.com/v1/messages'),

    'version' => '2023-06-01',

    'max_tokens' => (int) env('ANTHROPIC_MAX_TOKENS', 2048),

    // HTTP zaman aşımı (saniye). ProcessOfferJob::$timeout ve Horizon'daki
    // ai kuyruğu zaman aşımından küçük olmalı.
    'timeout' => (int) env('ANTHROPIC_TIMEOUT', 120),

    /*
     * Faz 5.1: hız/maliyet için 'fast' (Haiku), kalite için 'quality' (Sonnet).
     * OfferPromptBuilder/ProcessOfferJob varsayılan olarak bu tier'ı kullanır,
     * çağrı sırasında ihtiyaç halinde ezilebilir.
     */
    'model' => env('ANTHROPIC_OFFER_MODEL', 'quality'),

    'models' => [
        'fast' => 'claude-haiku-4-5',
        'quality' => 'claude-sonnet-5',
    ],

];

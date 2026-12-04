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

    // Faz 2.7: maliyet hesabı için USD / 1M token (Anthropic liste fiyatları,
    // 2026-11 itibarıyla). cache_write = 5 dk cache yazımı (girdi x1,25),
    // cache_read = girdi x0,1. Fiyat değişirse env ile güncellenebilir;
    // geçmiş tekliflerin maliyeti kayıt anındaki fiyatla saklanır.
    'pricing' => [
        'claude-sonnet-5' => [
            'input' => (float) env('CLAUDE_PRICE_SONNET_INPUT', 2.00),
            'output' => (float) env('CLAUDE_PRICE_SONNET_OUTPUT', 10.00),
            'cache_write' => (float) env('CLAUDE_PRICE_SONNET_CACHE_WRITE', 2.50),
            'cache_read' => (float) env('CLAUDE_PRICE_SONNET_CACHE_READ', 0.20),
        ],
        'claude-haiku-4-5' => [
            'input' => (float) env('CLAUDE_PRICE_HAIKU_INPUT', 1.00),
            'output' => (float) env('CLAUDE_PRICE_HAIKU_OUTPUT', 5.00),
            'cache_write' => (float) env('CLAUDE_PRICE_HAIKU_CACHE_WRITE', 1.25),
            'cache_read' => (float) env('CLAUDE_PRICE_HAIKU_CACHE_READ', 0.10),
        ],
    ],

    'models' => [
        'fast' => 'claude-haiku-4-5',
        'quality' => 'claude-sonnet-5',
    ],

];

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

    /*
     * Faz 2.7: maliyet hesabı için USD / 1M token.
     * Kaynak: https://platform.claude.com/docs/en/about-claude/pricing
     * (kontrol: 2026-12-05). cache_write = 5 dakikalık cache yazımı (kod 1
     * saatlik cache kullanmıyor). Sonnet 5.5'te cache okuma girdinin 0,05
     * katı. Haiku 5.5, promptu (girdi + cache yazma + cache okuma) 100.000
     * token'ı aşan isteklerde tüm kalemlerde 'long_context' fiyatlarını öder.
     *
     * Anahtarlar API'nin döndürdüğü model adının ön ekidir: sürüm tarihli bir
     * ad (ör. claude-sonnet-5-5-20261201) en uzun eşleşen anahtarın fiyatını
     * alır (bkz. ClaudeUsage). Fiyat değişirse env ile güncellenebilir;
     * geçmiş tekliflerin maliyeti kayıt anındaki fiyatla saklanır.
     */
    'pricing' => [
        'claude-sonnet-5-5' => [
            'input' => (float) env('CLAUDE_PRICE_SONNET_INPUT', 2.00),
            'output' => (float) env('CLAUDE_PRICE_SONNET_OUTPUT', 10.00),
            'cache_write' => (float) env('CLAUDE_PRICE_SONNET_CACHE_WRITE', 2.50),
            'cache_read' => (float) env('CLAUDE_PRICE_SONNET_CACHE_READ', 0.10),
        ],
        'claude-haiku-5-5' => [
            'input' => (float) env('CLAUDE_PRICE_HAIKU_INPUT', 0.10),
            'output' => (float) env('CLAUDE_PRICE_HAIKU_OUTPUT', 0.50),
            'cache_write' => (float) env('CLAUDE_PRICE_HAIKU_CACHE_WRITE', 0.125),
            'cache_read' => (float) env('CLAUDE_PRICE_HAIKU_CACHE_READ', 0.01),
            'long_context' => [
                'threshold' => 100_000,
                'input' => 0.50,
                'output' => 2.50,
                'cache_write' => 0.625,
                'cache_read' => 0.05,
            ],
        ],
    ],

    'models' => [
        'fast' => 'claude-haiku-5-5',
        'quality' => 'claude-sonnet-5-5',
    ],

    /*
     * Teklif üretimi tek adımlı, yapılandırılmış bir görev: thinking kapalı,
     * gecikme ve maliyet öngörülebilir kalsın. Modele göre farklı yazılıyor:
     * Sonnet 5.5 {"type": "disabled"}'ı 400 ile reddeder, thinking'i
     * 'between_tools' ile kapatır (yalnızca Sonnet 5.5 kabul eder). Haiku 5.5
     * 'disabled'ı varsayılan effort'ta (medium) kabul eder. Listede olmayan
     * modelde thinking alanı gönderilmez (modelin varsayılanı).
     */
    'thinking' => [
        'claude-sonnet-5-5' => ['type' => 'between_tools'],
        'claude-haiku-5-5' => ['type' => 'disabled'],
    ],

];

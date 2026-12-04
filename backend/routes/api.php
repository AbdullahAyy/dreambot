<?php

use App\Http\Controllers\Api\V1\AnswerController;
use App\Http\Controllers\Api\V1\BotController;
use App\Http\Controllers\Api\V1\SessionController;
use App\Http\Controllers\Api\V1\TrackController;
use App\Http\Middleware\ResolveBotFromPublicKey;
use App\Http\Middleware\ResolveBotFromSession;
use Illuminate\Support\Facades\Route;

/**
 * Public widget API (Faz 4) — bkz. docs/archive/roadmap.md Faz 3/4 API sözleşmesi notu.
 * `throttle:widget` (IP + bot başına; bkz. AppServiceProvider) ile spam/aşırı
 * istek sınırlanıyor. CORS: config/cors.php + HandleWidgetCors — yalnızca
 * widget CDN'i ve kayıtlı bot domain'leri (Faz 2.9).
 */
Route::prefix('v1')->middleware('throttle:widget')->group(function () {
    Route::get('bots/{public_key}', [BotController::class, 'show'])
        ->middleware(ResolveBotFromPublicKey::class);

    Route::post('track', [TrackController::class, 'store'])
        ->middleware(ResolveBotFromPublicKey::class);

    Route::post('sessions', [SessionController::class, 'store'])
        ->middleware(ResolveBotFromPublicKey::class);

    Route::post('sessions/{session}/answers', [AnswerController::class, 'store'])
        ->middleware(ResolveBotFromSession::class);

    Route::post('sessions/{session}/abandon', [SessionController::class, 'abandon'])
        ->middleware(ResolveBotFromSession::class);

    Route::post('sessions/{session}/complete', [SessionController::class, 'complete'])
        ->middleware(ResolveBotFromSession::class);
});

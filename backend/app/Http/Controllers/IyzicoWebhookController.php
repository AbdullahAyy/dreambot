<?php

namespace App\Http\Controllers;

use App\Services\Billing\CheckoutOutcome;
use App\Services\Billing\CheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * iyzico bildirimi (webhook), B4. Kullanıcı 3DS sonrası pencereyi
 * kapatıp callback hiç gelmese de ödeme buradan tamamlanır. Callback ile
 * aynı idempotent işleyiciye düşer (CheckoutService::complete).
 *
 * İmza (iyzico dokümanı, Checkout Form/HPP bildirimi):
 *   X-IYZ-SIGNATURE-V3 = hex(HMAC-SHA256(
 *       secretKey + iyziEventType + iyziPaymentId + token + paymentConversationId + status,
 *       secretKey))
 *
 * Yanıt kodları: geçersiz imza 401; işlenemeyen (ödeme alınmış ama kayıt
 * yazılamamış) durumda 500 (iyzico tekrar dener); diğer her durumda 200.
 */
class IyzicoWebhookController extends Controller
{
    public function __invoke(Request $request, CheckoutService $checkouts): JsonResponse
    {
        if (! self::hasValidSignature($request)) {
            Log::warning('iyzico webhook: geçersiz imza', ['ip' => $request->ip()]);

            return response()->json(['error' => 'invalid signature'], 401);
        }

        $token = (string) $request->input('token');

        if ($token === '') {
            Log::warning('iyzico webhook: token yok, yok sayıldı', ['event' => $request->input('iyziEventType')]);

            return response()->json(['status' => 'ignored']);
        }

        $outcome = $checkouts->complete($token, 'webhook');

        Log::warning('iyzico webhook işlendi', [
            'event' => $request->input('iyziEventType'),
            'result' => $outcome->result,
            'conversation_id' => $outcome->checkout?->conversation_id,
        ]);

        return response()->json(['status' => $outcome->result], $outcome->is(CheckoutOutcome::ERROR) ? 500 : 200);
    }

    public static function signatureFor(array $payload, string $secretKey): string
    {
        $message = $secretKey
            .($payload['iyziEventType'] ?? '')
            .($payload['iyziPaymentId'] ?? '')
            .($payload['token'] ?? '')
            .($payload['paymentConversationId'] ?? '')
            .($payload['status'] ?? '');

        return hash_hmac('sha256', $message, $secretKey);
    }

    private static function hasValidSignature(Request $request): bool
    {
        $secret = (string) config('iyzico.secret_key');
        $given = strtolower((string) $request->header('X-IYZ-SIGNATURE-V3'));

        if ($secret === '' || $given === '') {
            return false;
        }

        return hash_equals(self::signatureFor($request->all(), $secret), $given);
    }
}

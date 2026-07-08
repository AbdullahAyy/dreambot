<?php

namespace App\Services;

use App\Models\Bot;
use App\Models\ChatSession;
use App\Models\ChatSessionAnswer;
use App\Models\ChatSessionEvent;
use App\Models\Client;
use App\Models\Question;
use App\Models\QuestionFlow;
use App\Models\SiteVisit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Bot(lar) için huni (funnel) metrikleri: site ziyareti -> widget açılma ->
 * soru bazlı ilerleme -> tamamlanma. Sonuçlar kısa süreli (5dk) cache'lenir —
 * rapor sayfaları sık yenilense de veritabanına her seferinde gitmez, ama
 * veri de fazla bayatlamaz (Görev 7.3).
 */
class FunnelReportService
{
    private const CACHE_TTL_SECONDS = 300;

    /**
     * Verilen bot id'leri (tek bot ya da bir müşterinin tüm bot'ları) için
     * özet huni sayıları.
     */
    public function summaryForBots(array $botIds, Carbon $from, Carbon $to): array
    {
        sort($botIds);

        $key = $this->cacheKey('summary', $botIds, $from, $to);

        return Cache::remember($key, self::CACHE_TTL_SECONDS, function () use ($botIds, $from, $to) {
            $siteVisits = SiteVisit::whereIn('bot_id', $botIds)
                ->whereBetween('visited_at', [$from, $to])
                ->count();

            $sessions = ChatSession::whereIn('bot_id', $botIds)
                ->whereBetween('started_at', [$from, $to]);

            $widgetOpened = (clone $sessions)->count();
            $completed = (clone $sessions)->where('status', 'completed')->count();
            $abandoned = (clone $sessions)->where('status', 'abandoned')->count();
            $inProgress = (clone $sessions)->where('status', 'open')->count();

            return [
                'site_visits' => $siteVisits,
                'widget_opened' => $widgetOpened,
                'completed' => $completed,
                'abandoned' => $abandoned,
                'in_progress' => $inProgress,
                'open_rate' => $siteVisits > 0 ? round($widgetOpened / $siteVisits * 100, 1) : null,
                'completion_rate' => $widgetOpened > 0 ? round($completed / $widgetOpened * 100, 1) : null,
            ];
        });
    }

    /**
     * Bir akıştaki her soru için: kaç oturum bu soruya ulaştı (question_viewed),
     * kaçı cevapladı, kaçı tam bu soruda terk etti (chat_sessions.last_question_id
     * + status=abandoned — oturumun donduğu son nokta).
     *
     * @return Collection<int, array{question_id:int, question_text:string, order:int, reached:int, answered:int, dropped:int, drop_rate:?float}>
     */
    public function questionFunnel(QuestionFlow $flow, Carbon $from, Carbon $to): Collection
    {
        $key = $this->cacheKey('question_funnel', [$flow->id], $from, $to);

        // Cache::remember() serializes the return value via PHP's native
        // serialize() (database/file stores) — caching a Collection object
        // directly is fragile across deploys/OPcache reloads (a mid-TTL
        // deploy can leave a cache entry whose serialized class table no
        // longer matches, unserialize() then silently degrades the value to
        // __PHP_Incomplete_Class and this method's return type blows up).
        // Caching the plain array and rehydrating avoids that failure mode.
        $rows = Cache::remember($key, self::CACHE_TTL_SECONDS, function () use ($flow, $from, $to) {
            $botId = $flow->bot_id;

            return $flow->questions->map(function (Question $question) use ($botId, $from, $to) {
                $reached = ChatSessionEvent::where('event_type', 'question_viewed')
                    ->where('meta->question_id', $question->id)
                    ->whereBetween('created_at', [$from, $to])
                    ->whereHas('chatSession', fn ($q) => $q->where('bot_id', $botId))
                    ->count();

                $answered = ChatSessionAnswer::where('question_id', $question->id)
                    ->whereBetween('answered_at', [$from, $to])
                    ->whereHas('chatSession', fn ($q) => $q->where('bot_id', $botId))
                    ->count();

                $dropped = ChatSession::where('bot_id', $botId)
                    ->where('last_question_id', $question->id)
                    ->where('status', 'abandoned')
                    ->whereBetween('started_at', [$from, $to])
                    ->count();

                return [
                    'question_id' => $question->id,
                    'question_text' => $question->question_text,
                    'order' => $question->order,
                    'reached' => $reached,
                    'answered' => $answered,
                    'dropped' => $dropped,
                    'drop_rate' => $reached > 0 ? round($dropped / $reached * 100, 1) : null,
                ];
            })->values()->all();
        });

        return collect($rows);
    }

    /**
     * Tekli/çoklu seçim sorularında hangi seçeneğin kaç kez seçildiği.
     * Serbest metin/email sorularında anlamsız olduğu için boş döner.
     *
     * @return Collection<string, int>
     */
    public function answerDistribution(Question $question, Carbon $from, Carbon $to): Collection
    {
        if (! in_array($question->type, ['single_choice', 'multi_choice'], true)) {
            return collect();
        }

        $key = $this->cacheKey('answer_distribution', [$question->id], $from, $to);

        // See questionFunnel() above for why this caches a plain array
        // instead of the Collection directly.
        $tally = Cache::remember($key, self::CACHE_TTL_SECONDS, function () use ($question, $from, $to) {
            $tally = [];

            foreach ($question->options ?? [] as $option) {
                $tally[$option] = 0;
            }

            $answers = ChatSessionAnswer::where('question_id', $question->id)
                ->whereBetween('answered_at', [$from, $to])
                ->pluck('answer_value');

            foreach ($answers as $raw) {
                $decoded = json_decode($raw, true);
                $selectedOptions = is_array($decoded) ? $decoded : [$raw];

                foreach ($selectedOptions as $option) {
                    $tally[$option] = ($tally[$option] ?? 0) + 1;
                }
            }

            return $tally;
        });

        return collect($tally);
    }

    /**
     * Superadmin ana sayfası için platform genelinde özet: toplam hesap/bot
     * sayısı (all-time) + verilen aralıktaki session sayısı ve genel
     * dönüşüm oranı (R5 revizyonu).
     */
    public function platformSummary(Carbon $from, Carbon $to): array
    {
        $key = $this->cacheKey('platform_summary', [0], $from, $to);

        return Cache::remember($key, self::CACHE_TTL_SECONDS, function () use ($from, $to) {
            $sessions = ChatSession::whereBetween('started_at', [$from, $to]);
            $widgetOpened = (clone $sessions)->count();
            $completed = (clone $sessions)->where('status', 'completed')->count();

            return [
                'total_accounts' => Client::count(),
                'total_bots' => Bot::count(),
                'sessions_in_range' => $widgetOpened,
                'completion_rate' => $widgetOpened > 0 ? round($completed / $widgetOpened * 100, 1) : null,
            ];
        });
    }

    /**
     * Verilen aralıktaki her gün için (platform genelinde, tüm bot'lar) yeni
     * session sayısı — superadmin ana sayfasındaki trend grafiği için.
     *
     * @return Collection<int, array{date:string, count:int}>
     */
    public function dailySessionTrend(Carbon $from, Carbon $to): Collection
    {
        $key = $this->cacheKey('daily_session_trend', [0], $from, $to);

        // See questionFunnel() above for why this caches a plain array
        // instead of the Collection directly.
        $days = Cache::remember($key, self::CACHE_TTL_SECONDS, function () use ($from, $to) {
            $counts = ChatSession::whereBetween('started_at', [$from, $to])
                ->selectRaw('DATE(started_at) as day, COUNT(*) as total')
                ->groupBy('day')
                ->pluck('total', 'day');

            $rows = [];
            for ($date = $from->copy()->startOfDay(); $date->lte($to); $date->addDay()) {
                $dayKey = $date->format('Y-m-d');
                $rows[] = ['date' => $dayKey, 'count' => (int) ($counts[$dayKey] ?? 0)];
            }

            return $rows;
        });

        return collect($days);
    }

    /**
     * En çok session alan N hesap (client) — superadmin ana sayfasındaki
     * "en aktif hesaplar" tablosu için.
     *
     * @return Collection<int, Client>
     */
    public function topClients(int $limit, Carbon $from, Carbon $to): Collection
    {
        $key = $this->cacheKey('top_clients', [$limit], $from, $to);

        // Ham Client modellerini değil attribute dizilerini cache'liyoruz —
        // bkz. questionFunnel()'daki not: Cache::remember() bir Collection<Model>
        // döndürürse serialize() protected alanları NUL byte içeren isimlerle
        // saklar, database cache driver'ın utf8mb4 kolonu bunu bozup
        // unserialize()'ı __PHP_Incomplete_Class'a düşürebilir.
        $rows = Cache::remember($key, self::CACHE_TTL_SECONDS, function () use ($limit, $from, $to) {
            return Client::query()
                ->withCount(['sessions' => function ($query) use ($from, $to) {
                    $query->whereBetween('started_at', [$from, $to]);
                }])
                ->orderByDesc('sessions_count')
                ->limit($limit)
                ->get()
                ->map(fn (Client $client) => $client->getAttributes())
                ->all();
        });

        return collect($rows)->map(fn (array $attributes) => (new Client)->newFromBuilder($attributes));
    }

    private function cacheKey(string $prefix, array $ids, Carbon $from, Carbon $to): string
    {
        return sprintf(
            'funnel_report:%s:%s:%s:%s',
            $prefix,
            implode(',', $ids),
            $from->timestamp,
            $to->timestamp,
        );
    }
}

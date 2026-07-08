<?php

namespace Tests\Feature;

use App\Jobs\SendOfferEmailJob;
use App\Mail\OfferMail;
use App\Models\Bot;
use App\Models\ChatSession;
use App\Models\Client;
use App\Models\Offer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SendOfferEmailJobTest extends TestCase
{
    use RefreshDatabase;

    protected function makeOffer(?string $emailAnswer): Offer
    {
        $client = Client::factory()->create(['company_name' => 'Lezzet Restoran']);
        $bot = Bot::factory()->for($client)->create(['domain' => null]);
        $flow = $bot->questionFlows()->create(['version' => 1, 'is_active' => true]);
        $session = ChatSession::create([
            'bot_id' => $bot->id, 'flow_id' => $flow->id, 'visitor_hash' => 'v1',
            'started_at' => now(), 'status' => 'completed', 'completed_at' => now(),
        ]);

        if ($emailAnswer !== null) {
            $q = $flow->questions()->create(['order' => 1, 'question_text' => 'E-posta?', 'type' => 'email']);
            $session->answers()->create(['question_id' => $q->id, 'answer_value' => $emailAnswer, 'answered_at' => now()]);
        }

        return $session->offer()->create([
            'ai_raw_response' => json_encode(['subject' => 'Teklifiniz hazır', 'body_html' => '<p>Merhaba</p>']),
            'offer_html' => '<p>Merhaba</p>',
            'email_status' => 'queued',
        ]);
    }

    public function test_it_sends_the_offer_to_the_collected_email_address(): void
    {
        Mail::fake();
        $offer = $this->makeOffer('musteri@example.com');

        (new SendOfferEmailJob($offer->id))->handle();

        Mail::assertSent(OfferMail::class, fn ($mail) => $mail->hasTo('musteri@example.com') && $mail->offer->is($offer));
        $offer->refresh();
        $this->assertSame('sent', $offer->email_status);
        $this->assertNotNull($offer->sent_at);
    }

    public function test_it_sets_reply_to_and_signature_when_bot_has_them_configured(): void
    {
        Mail::fake();
        $offer = $this->makeOffer('musteri@example.com');
        $offer->chatSession->bot->update([
            'email_reply_to' => 'teklifler@ajans.test',
            'email_signature' => "Saygılarımızla,\nDijital Ajans Ekibi",
        ]);

        (new SendOfferEmailJob($offer->id))->handle();

        Mail::assertSent(OfferMail::class, function ($mail) {
            $mail->assertHasReplyTo('teklifler@ajans.test');
            $html = $mail->render();

            return str_contains($html, 'Dijital Ajans Ekibi');
        });
    }

    public function test_it_fails_gracefully_when_no_email_question_was_answered(): void
    {
        Mail::fake();
        $offer = $this->makeOffer(null);

        (new SendOfferEmailJob($offer->id))->handle();

        Mail::assertNothingSent();
        $offer->refresh();
        $this->assertSame('failed', $offer->email_status);
        $this->assertNotNull($offer->error_message);
    }

    public function test_it_fails_gracefully_when_the_collected_value_is_not_a_valid_email(): void
    {
        Mail::fake();
        $offer = $this->makeOffer('bu bir email degil');

        (new SendOfferEmailJob($offer->id))->handle();

        Mail::assertNothingSent();
        $this->assertSame('failed', $offer->fresh()->email_status);
    }

    public function test_failed_marks_the_offer_as_failed(): void
    {
        $offer = $this->makeOffer('musteri@example.com');

        (new SendOfferEmailJob($offer->id))->failed(new \RuntimeException('SMTP bağlantı hatası.'));

        $this->assertSame('failed', $offer->fresh()->email_status);
        $this->assertSame('SMTP bağlantı hatası.', $offer->fresh()->error_message);
    }
}

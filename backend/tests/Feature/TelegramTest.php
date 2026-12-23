<?php

namespace Tests\Feature;

use App\Enums\LeadStatus;
use App\Enums\MessageStatus;
use App\Models\Lead;
use App\Models\OutboundMessage;
use App\Services\LeadRouter;
use App\Telegram\UpdateHandler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TelegramTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['leads.telegram.token' => 'SECRET', 'leads.telegram.manager_chat_id' => '-500']);
        Http::preventStrayRequests();
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => true])]);
    }

    public function test_urgent_message_alerts_the_manager_and_answers_in_the_clients_language(): void
    {
        $this->clientWrites('Терміново! Сайт не працює');

        $this->assertSent('sendMessage', fn ($r) => $r['chat_id'] === '77' && str_contains($r['text'], 'Дякуємо за звернення'));
        $this->assertSent('sendMessage', fn ($r) => $r['chat_id'] === '-500'
            && str_contains($r['text'], 'Urgent lead')
            && $r['reply_markup']['inline_keyboard'][0][0]['callback_data'] === 'take:'.Lead::sole()->id);
    }

    public function test_normal_lead_does_not_disturb_the_manager_and_spam_gets_no_reply(): void
    {
        $this->clientWrites('I need a website');
        $this->assertSame(['acknowledgement'], OutboundMessage::pluck('purpose')->map->value->all());

        $this->clientWrites('Buy backlinks', 2);
        $this->assertSame(1, OutboundMessage::count());
    }

    public function test_buttons_work_only_from_the_manager_chat(): void
    {
        $this->clientWrites('Urgent: the shop is down');
        $lead = Lead::sole();

        $this->press("take:{$lead->id}", chat: 77);
        $this->assertSame(LeadStatus::Open, $lead->fresh()->status);

        $this->press("take:{$lead->id}", chat: -500);
        $this->assertSame('Anna', $lead->fresh()->taken_by);

        $this->press("snooze:{$lead->id}", chat: -500);
        $this->assertSame(LeadStatus::Taken, $lead->fresh()->status);
        $this->assertSent('answerCallbackQuery', fn ($r) => str_contains($r['text'], 'Anna'));
    }

    public function test_postponed_lead_alerts_again_exactly_once(): void
    {
        $this->clientWrites('Urgent: the shop is down');
        $lead = Lead::sole();
        $this->press("snooze:{$lead->id}", chat: -500);

        $this->artisan('leads:tick');
        $this->assertSame(1, OutboundMessage::where('purpose', 'manager_alert')->count());

        $this->travel(61)->minutes();
        $this->artisan('leads:tick');
        $this->artisan('leads:tick');
        $this->assertSame(2, OutboundMessage::where('purpose', 'manager_alert')->count());
        $this->assertSame(1, OutboundMessage::where('purpose', 'acknowledgement')->count());
    }

    public function test_without_a_token_messages_go_to_the_journal(): void
    {
        config(['leads.telegram.token' => null]);

        $this->clientWrites('Urgent: the shop is down');

        Http::assertNothingSent();
        $this->assertSame([MessageStatus::Demo, MessageStatus::Demo], OutboundMessage::pluck('status')->all());
    }

    public function test_reply_loop_is_stopped(): void
    {
        foreach (range(1, 7) as $id) {
            $this->clientWrites('I need a website', $id);
        }

        $this->assertSame(5, OutboundMessage::where('status', 'sent')->count());
        $this->assertSame(2, OutboundMessage::where('status', 'skipped')->count());
    }

    public function test_token_does_not_leak_into_errors(): void
    {
        Http::swap(new Factory);
        Http::fake(fn ($request) => throw new ConnectionException('failed for '.$request->url()));
        $lead = Lead::create(['source' => 'telegram', 'external_id' => 'x', 'body' => 'x', 'status' => 'open', 'telegram_chat_id' => '77', 'received_at' => now()]);

        try {
            app(LeadRouter::class)->route($lead);
        } catch (\RuntimeException $e) {
            $this->assertStringNotContainsString('SECRET', $e->getMessage().$e->getTraceAsString().$e->getPrevious()?->getMessage());

            return;
        }
        $this->fail('Expected an exception');
    }

    public function test_webhook_requires_the_secret(): void
    {
        $update = $this->message('I need a website', 1);

        $this->postJson('/api/telegram/webhook', $update)->assertForbidden();
        config(['leads.telegram.webhook_secret' => 'hook']);
        $this->postJson('/api/telegram/webhook', $update, ['X-Telegram-Bot-Api-Secret-Token' => 'bad'])->assertForbidden();
        $this->assertSame(0, Lead::count());

        $this->postJson('/api/telegram/webhook', $update, ['X-Telegram-Bot-Api-Secret-Token' => 'hook'])->assertNoContent();
        $this->assertSame(1, Lead::count());
    }

    private function clientWrites(string $text, int $id = 1): void
    {
        app(UpdateHandler::class)->handle($this->message($text, $id));
    }

    private function message(string $text, int $id): array
    {
        return ['update_id' => $id, 'message' => [
            'message_id' => $id, 'text' => $text,
            'chat' => ['id' => 77, 'type' => 'private'], 'from' => ['first_name' => 'Olena'],
        ]];
    }

    private function press(string $data, int $chat): void
    {
        app(UpdateHandler::class)->handle(['update_id' => 9, 'callback_query' => [
            'id' => 'q1', 'data' => $data, 'from' => ['first_name' => 'Anna'],
            'message' => ['message_id' => 5, 'text' => 'Alert', 'chat' => ['id' => $chat]],
        ]]);
    }

    private function assertSent(string $method, callable $check): void
    {
        Http::assertSent(fn ($r) => str_ends_with($r->url(), "/{$method}") && $check($r));
    }
}

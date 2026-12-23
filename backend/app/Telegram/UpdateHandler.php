<?php

namespace App\Telegram;

use App\Enums\LeadSource;
use App\Intake\IncomingLead;
use App\Intake\LeadIntake;
use App\Models\Lead;
use App\Services\LeadWorkflow;
use App\Services\UndeliverableMessage;

/** Handles one update. Polling, webhook and the demo tools all end up here. */
class UpdateHandler
{
    public function __construct(
        private TelegramClient $telegram,
        private LeadIntake $intake,
        private LeadWorkflow $workflow,
    ) {}

    public function handle(array $update): void
    {
        if (isset($update['callback_query'])) {
            $this->button($update['callback_query']);
        } elseif (isset($update['message'])) {
            $this->message($update['message']);
        }
    }

    private function message(array $message): void
    {
        $chatId = (string) $message['chat']['id'];

        // The manager chat only receives alerts, and groups are not a way to send a request.
        if ($chatId === $this->managerChat() || ($message['chat']['type'] ?? '') !== 'private') {
            return;
        }

        $text = trim($message['text'] ?? $message['caption'] ?? '');
        if ($text === '' || $text === '/start') {
            $this->hint($chatId);

            return;
        }

        $this->intake->accept(new IncomingLead(
            source: LeadSource::Telegram,
            externalId: "{$chatId}:{$message['message_id']}",
            body: $text,
            senderName: trim(($message['from']['first_name'] ?? '').' '.($message['from']['last_name'] ?? '')),
            telegramChatId: $chatId,
        ));
    }

    private function button(array $query): void
    {
        $chatId = (string) ($query['message']['chat']['id'] ?? '');
        $isManager = $this->managerChat() !== null && $chatId === $this->managerChat();

        if (! $isManager || ! preg_match('/^(take|snooze):(\d+)$/', $query['data'] ?? '', $match)) {
            return;
        }

        $lead = Lead::find((int) $match[2]);
        $actor = trim(($query['from']['first_name'] ?? '').' '.($query['from']['last_name'] ?? '')) ?: 'Telegram';

        $done = match (true) {
            $lead === null => false,
            $match[1] === 'take' => $this->workflow->take($lead, $actor),
            default => $this->workflow->snooze($lead, $actor),
        };

        $text = fn (string $key, array $values = []) => __("manager.{$key}", $values, config('leads.manager_locale'));
        $lead?->refresh();
        $result = match (true) {
            $lead === null => $text('not_found'),
            ! $done && $lead->taken_by !== null => $text('already_taken', ['name' => $lead->taken_by]),
            ! $done => $text('already_done'),
            $match[1] === 'take' => $text('taken', ['name' => $actor]),
            default => $text('snoozed', ['time' => $lead->snoozed_until->timezone(config('leads.timezone'))->format('H:i')]),
        };

        if (! $this->telegram->isConfigured()) {
            return;
        }

        try {
            $this->telegram->answerCallback($query['id'], $result);
            $this->telegram->editMessage($chatId, $query['message']['message_id'], ($query['message']['text'] ?? '')."\n\n".$result);
        } catch (UndeliverableMessage) {
            // The button is too old or the text did not change. The lead itself is already updated.
        }
    }

    private function hint(string $chatId): void
    {
        if ($this->telegram->isConfigured()) {
            $this->telegram->sendMessage($chatId, "Опишіть, будь ласка, ваше питання одним повідомленням.\nPlease describe your request in one message.");
        }
    }

    private function managerChat(): ?string
    {
        return config('leads.telegram.manager_chat_id') ?: null;
    }
}

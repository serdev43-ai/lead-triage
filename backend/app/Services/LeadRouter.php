<?php

namespace App\Services;

use App\Enums\LeadStatus;
use App\Enums\MessagePurpose;
use App\Enums\MessageStatus;
use App\Enums\Urgency;
use App\Jobs\DeliverMessage;
use App\Models\Lead;
use App\Models\OutboundMessage;

/** Decides what happens after a lead got its status. The LLM only fills in fields, the code acts. */
class LeadRouter
{
    /** Stops ping-pong with another auto-responder that does not mark its messages. */
    private const MAX_ACKS_PER_HOUR = 5;

    /** @param string $occasion makes repeated alerts for the same lead distinguishable */
    public function route(Lead $lead, string $occasion = 'first'): void
    {
        if ($lead->status === LeadStatus::NeedsReview) {
            $this->alertManager($lead, $occasion);
        }

        if ($lead->status === LeadStatus::Open) {
            $this->acknowledge($lead);

            if ($lead->urgency === Urgency::High || $occasion !== 'first') {
                $this->alertManager($lead, $occasion);
            }
        }
    }

    private function acknowledge(Lead $lead): void
    {
        $recipient = $lead->telegram_chat_id ?? $lead->sender_email;
        if ($lead->is_automated || $recipient === null) {
            return;
        }

        $recent = OutboundMessage::where('recipient', $recipient)
            ->where('purpose', MessagePurpose::Acknowledgement)
            ->where('created_at', '>', now()->subHour())
            ->count();

        // Unknown languages fall back to English. The text never repeats what the client wrote:
        // anyone can put a stranger's address into the form, and we must not deliver their content.
        $locale = in_array($lead->language, config('leads.reply_languages'), true) ? $lead->language : 'en';
        $lines = [
            __('ack.greeting', locale: $locale),
            __('ack.received', ['id' => $lead->id], $locale),
            __($lead->urgency === Urgency::High ? 'ack.urgent' : 'ack.normal', locale: $locale),
            __('ack.signature', ['company' => config('mail.from.name')], $locale),
        ];

        $this->queue($lead, 'ack', [
            'purpose' => MessagePurpose::Acknowledgement,
            'channel' => $lead->telegram_chat_id !== null ? 'telegram' : 'email',
            'recipient' => $recipient,
            'body' => implode("\n\n", $lines),
            ...$recent >= self::MAX_ACKS_PER_HOUR
                ? ['status' => MessageStatus::Skipped, 'error' => 'Too many replies to this recipient within an hour']
                : [],
        ]);
    }

    private function alertManager(Lead $lead, string $occasion): void
    {
        $title = match (true) {
            $lead->status === LeadStatus::NeedsReview => 'review',
            $lead->urgency === Urgency::High => 'urgent',
            default => 'postponed',
        };
        $text = fn (string $key, array $values = []) => __("manager.{$key}", $values, config('leads.manager_locale'));
        $sender = $lead->sender_name ?? $lead->sender_email ?? 'unknown';
        $contacts = collect($lead->contacts)->only('email', 'phone')->filter()->implode(', ');

        $this->queue($lead, "alert:{$occasion}", [
            'purpose' => MessagePurpose::ManagerAlert,
            'channel' => 'telegram',
            'recipient' => config('leads.telegram.manager_chat_id'),
            'body' => implode("\n", array_filter([
                $text($title, ['id' => $lead->id]),
                $text('from', ['sender' => $sender, 'source' => $lead->source->value]),
                $contacts ? $text('contacts', ['contacts' => $contacts]) : null,
                '',
                $lead->summary ?? mb_strimwidth($lead->body, 0, 300, '…'),
            ], fn ($line) => $line !== null)),
        ]);
    }

    private function queue(Lead $lead, string $key, array $attributes): void
    {
        $message = OutboundMessage::createOrFirst(
            ['dedupe_key' => "lead:{$lead->id}:{$key}"],
            ['lead_id' => $lead->id, 'status' => MessageStatus::Pending, ...$attributes],
        );

        if ($message->wasRecentlyCreated && $message->status === MessageStatus::Pending) {
            DeliverMessage::dispatch($message)->afterCommit();
        }
    }
}

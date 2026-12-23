<?php

namespace App\Services;

use App\Enums\LeadSource;
use App\Enums\MessagePurpose;
use App\Enums\MessageStatus;
use App\Models\OutboundMessage;
use App\Telegram\TelegramClient;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;

class MessageSender
{
    public function __construct(private TelegramClient $telegram) {}

    public function send(OutboundMessage $message): MessageStatus
    {
        return match ($message->channel) {
            'email' => $this->sendEmail($message),
            'telegram' => $this->sendTelegram($message),
            default => throw new UndeliverableMessage("Unknown channel {$message->channel}"),
        };
    }

    private function sendTelegram(OutboundMessage $message): MessageStatus
    {
        // Without a token the message stays in the journal, visible in the panel.
        if (! $this->telegram->isConfigured()) {
            return MessageStatus::Demo;
        }
        if (! $message->recipient) {
            throw new UndeliverableMessage('TELEGRAM_MANAGER_CHAT_ID is not set');
        }

        $this->telegram->sendMessage(
            $message->recipient,
            $message->body,
            $message->purpose === MessagePurpose::ManagerAlert ? $this->buttons($message->lead_id) : [],
        );

        return MessageStatus::Sent;
    }

    private function sendEmail(OutboundMessage $message): MessageStatus
    {
        $lead = $message->lead;
        $isReply = $lead->source === LeadSource::Email && $lead->subject !== null;
        $subject = $isReply
            ? 'Re: '.preg_replace('/^(re:\s*)+/i', '', $lead->subject)
            : __('ack.subject', locale: in_array($lead->language, config('leads.reply_languages'), true) ? $lead->language : 'en');

        Mail::raw($message->body, function (Message $mail) use ($message, $lead, $subject) {
            $mail->to($message->recipient)->subject($subject);
            $headers = $mail->getHeaders();
            // RFC 3834: tells other auto-responders not to answer.
            $headers->addTextHeader('Auto-Submitted', 'auto-replied');

            // Keeps the reply in the same thread in the client's mailbox.
            if ($lead->source === LeadSource::Email && preg_match('/^[^\s<>@:]+@[^\s<>@]+$/', $lead->external_id)) {
                $headers->addIdHeader('In-Reply-To', $lead->external_id);
                $headers->addIdHeader('References', $lead->external_id);
            }
        });

        return MessageStatus::Sent;
    }

    private function buttons(int $leadId): array
    {
        return [
            ['text' => __('manager.take', locale: config('leads.manager_locale')), 'callback_data' => "take:{$leadId}"],
            ['text' => __('manager.snooze', locale: config('leads.manager_locale')), 'callback_data' => "snooze:{$leadId}"],
        ];
    }
}

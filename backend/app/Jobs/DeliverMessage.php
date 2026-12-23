<?php

namespace App\Jobs;

use App\Enums\MessageStatus;
use App\Models\OutboundMessage;
use App\Services\MessageSender;
use App\Services\UndeliverableMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class DeliverMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public array $backoff = [5, 15, 60, 180];

    public function __construct(public OutboundMessage $message) {}

    public function handle(MessageSender $sender): void
    {
        if ($this->message->status !== MessageStatus::Pending) {
            return;
        }

        try {
            $this->message->update(['status' => $sender->send($this->message)]);
        } catch (UndeliverableMessage $e) {
            $this->markFailed($e->getMessage());
        }
    }

    public function failed(?Throwable $e): void
    {
        $this->markFailed($e?->getMessage() ?? 'Unknown error');
    }

    private function markFailed(string $reason): void
    {
        $this->message->update(['status' => MessageStatus::Failed, 'error' => $reason]);
        $this->message->lead->record('message_failed', details: [
            'purpose' => $this->message->purpose->value,
            'channel' => $this->message->channel,
        ]);
    }
}

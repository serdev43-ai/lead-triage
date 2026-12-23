<?php

namespace App\Intake;

use App\Jobs\ProcessLead;
use App\Models\Lead;
use Illuminate\Support\Facades\DB;

/**
 * Single entry point for all sources. The lead is stored first and processed later,
 * so an LLM or network failure can delay a lead but never lose it.
 */
class LeadIntake
{
    private const MAX_BODY = 20000;

    public function accept(IncomingLead $incoming): Lead
    {
        $body = trim(mb_scrub($incoming->body));
        $isCut = mb_strlen($body) > self::MAX_BODY;

        return DB::transaction(function () use ($incoming, $body, $isCut) {
            $lead = Lead::createOrFirst([
                'source' => $incoming->source,
                'external_id' => $this->key($incoming->externalId),
            ], [
                'body' => mb_substr($body, 0, self::MAX_BODY),
                'sender_name' => $this->line($incoming->senderName),
                'sender_email' => $this->line($incoming->senderEmail),
                'telegram_chat_id' => $incoming->telegramChatId,
                'subject' => $this->line($incoming->subject),
                'is_automated' => $incoming->isAutomated,
                'received_at' => $incoming->receivedAt ?? now(),
            ]);

            if ($lead->wasRecentlyCreated) {
                $lead->record('received', details: $isCut ? ['body_cut_to' => self::MAX_BODY] : []);
                ProcessLead::dispatch($lead)->afterCommit();
            }

            return $lead;
        });
    }

    /** Message ids are chosen by the sender and may be longer than the column. */
    private function key(string $id): string
    {
        return mb_strlen($id) > 200 ? 'sha256:'.hash('sha256', $id) : $id;
    }

    private function line(?string $value): ?string
    {
        $value = mb_substr(trim(preg_replace('/\s+/u', ' ', mb_scrub((string) $value))), 0, 250);

        return $value === '' ? null : $value;
    }
}

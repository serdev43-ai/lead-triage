<?php

namespace App\Jobs;

use App\Enums\LeadStatus;
use App\Enums\LeadType;
use App\Llm\ClassificationFailed;
use App\Llm\ClassificationService;
use App\Models\Lead;
use App\Services\LeadRouter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Throwable;

class ProcessLead implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** Seconds between retries when the LLM is unreachable or rate limited. */
    public array $backoff = [10, 30, 60, 120];

    public function __construct(public Lead $lead) {}

    public function handle(ClassificationService $service, LeadRouter $router): void
    {
        if ($this->lead->status !== LeadStatus::Received) {
            return;
        }

        try {
            $result = $service->classify($this->lead);
        } catch (ClassificationFailed $e) {
            $this->sendToReview($e->getMessage());

            return;
        }

        $applied = $this->finish([
            'status' => $result->type === LeadType::Spam ? LeadStatus::Spam : LeadStatus::Open,
            'type' => $result->type,
            'urgency' => $result->urgency,
            'language' => $result->language,
            'summary' => $result->summary,
            'contacts' => $result->contacts,
            'classified_by' => $service->classifierName(),
            'classification_attempts' => $result->attempts,
            'classified_at' => now(),
        ], 'classified', ['type' => $result->type->value, 'urgency' => $result->urgency->value, 'attempts' => $result->attempts]);

        if ($applied) {
            $router->route($this->lead);
        }
    }

    /** Called by the queue when all retries are used up. */
    public function failed(?Throwable $e): void
    {
        $this->sendToReview('LLM is unavailable: '.class_basename($e ?? 'unknown error'));
    }

    private function sendToReview(string $reason): void
    {
        $applied = $this->finish(
            ['status' => LeadStatus::NeedsReview, 'review_reason' => $reason],
            'needs_review',
            ['reason' => $reason],
        );

        if ($applied) {
            app(LeadRouter::class)->route($this->lead);
        }
    }

    private function finish(array $changes, string $event, array $details): bool
    {
        return DB::transaction(function () use ($changes, $event, $details) {
            $current = Lead::whereKey($this->lead->id)->lockForUpdate()->first();
            if ($current?->status !== LeadStatus::Received) {
                return false;
            }
            $current->update($changes);
            $current->record($event, details: $details);
            $this->lead->refresh();

            return true;
        });
    }
}

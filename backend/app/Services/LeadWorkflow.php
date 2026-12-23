<?php

namespace App\Services;

use App\Enums\LeadStatus;
use App\Enums\LeadType;
use App\Enums\Urgency;
use App\Models\Lead;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The only place that changes a lead's status on behalf of a manager.
 * Used by both the panel and the Telegram buttons, so the rules are the same.
 */
class LeadWorkflow
{
    /** Statuses from which a manager can pick up or postpone a lead. */
    private const WAITING = [LeadStatus::Open, LeadStatus::Snoozed, LeadStatus::NeedsReview];

    /** Returns false when somebody else was faster or the lead is already finished. */
    public function take(Lead $lead, string $actor): bool
    {
        return $this->transition($lead, self::WAITING, 'taken', $actor, fn () => [
            'status' => LeadStatus::Taken,
            'taken_by' => $actor,
            'taken_at' => now(),
            'snoozed_until' => null,
        ]);
    }

    public function snooze(Lead $lead, string $actor, ?Carbon $until = null): bool
    {
        $until ??= now()->addMinutes(config('leads.snooze_minutes'));

        return $this->transition($lead, self::WAITING, 'snoozed', $actor, fn () => [
            'status' => LeadStatus::Snoozed,
            'snoozed_until' => $until,
        ], ['until' => $until->toIso8601String()]);
    }

    public function wake(Lead $lead): bool
    {
        return $this->transition($lead, [LeadStatus::Snoozed], 'woken', 'system', fn () => [
            'status' => LeadStatus::Open,
            'snoozed_until' => null,
        ]);
    }

    public function close(Lead $lead, string $actor): bool
    {
        return $this->transition($lead, [LeadStatus::Taken], 'closed', $actor, fn () => [
            'status' => LeadStatus::Closed,
        ]);
    }

    /** Manual decision for leads the classifier could not handle or got wrong. */
    public function reclassify(Lead $lead, string $actor, LeadType $type, Urgency $urgency): bool
    {
        return $this->transition($lead, [...self::WAITING, LeadStatus::Spam], 'reclassified', $actor, fn () => [
            'status' => $type === LeadType::Spam ? LeadStatus::Spam : LeadStatus::Open,
            'type' => $type,
            'urgency' => $urgency,
            'snoozed_until' => null,
            'review_reason' => null,
        ], ['type' => $type->value, 'urgency' => $urgency->value]);
    }

    private function transition(Lead $lead, array $from, string $event, string $actor, callable $changes, array $details = []): bool
    {
        return DB::transaction(function () use ($lead, $from, $event, $actor, $changes, $details) {
            // The row lock makes two simultaneous "Take" clicks safe.
            $current = Lead::whereKey($lead->id)->lockForUpdate()->firstOrFail();

            if (! in_array($current->status, $from, true)) {
                return false;
            }

            $current->update($changes());
            $current->record($event, $actor, $details);
            $lead->refresh();

            return true;
        });
    }
}

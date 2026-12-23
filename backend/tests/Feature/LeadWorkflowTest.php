<?php

namespace Tests\Feature;

use App\Enums\LeadStatus;
use App\Enums\LeadType;
use App\Enums\Urgency;
use App\Models\Lead;
use App\Services\LeadWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_first_manager_takes_a_lead(): void
    {
        $lead = $this->lead();
        $workflow = new LeadWorkflow;

        $this->assertTrue($workflow->take($lead, 'Anna'));
        // The second click works with a stale copy, as it does in real life.
        $this->assertFalse($workflow->take(Lead::find($lead->id), 'Boris'));

        $this->assertSame('Anna', $lead->fresh()->taken_by);
        $this->assertSame(1, $lead->events()->where('name', 'taken')->count());
    }

    public function test_snoozed_lead_wakes_up_and_can_be_taken(): void
    {
        $this->freezeSecond();
        $lead = $this->lead();
        $workflow = new LeadWorkflow;

        $this->assertTrue($workflow->snooze($lead, 'Anna'));
        $this->assertSame(LeadStatus::Snoozed, $lead->status);
        $this->assertTrue($lead->snoozed_until->equalTo(now()->addMinutes(60)));

        $this->assertTrue($workflow->wake($lead));
        $this->assertTrue($workflow->take($lead, 'Anna'));
        $this->assertNull($lead->snoozed_until);
    }

    public function test_spam_cannot_be_taken_but_can_be_corrected(): void
    {
        $lead = $this->lead(['status' => 'spam', 'type' => 'spam']);
        $workflow = new LeadWorkflow;

        $this->assertFalse($workflow->take($lead, 'Anna'));
        $this->assertTrue($workflow->reclassify($lead, 'Anna', LeadType::Sales, Urgency::Normal));
        $this->assertSame(LeadStatus::Open, $lead->status);
    }

    private function lead(array $attributes = []): Lead
    {
        return Lead::create([
            'source' => 'web', 'external_id' => 'x1', 'body' => 'Hello', 'status' => 'open',
            'received_at' => now(), ...$attributes,
        ]);
    }
}

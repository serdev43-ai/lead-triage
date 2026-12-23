<?php

namespace Tests\Feature;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Intake\IncomingLead;
use App\Intake\LeadIntake;
use App\Jobs\ProcessLead;
use App\Llm\LeadClassifier;
use App\Models\Lead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ProcessLeadTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_form_creates_one_lead_even_when_sent_twice(): void
    {
        $form = [
            'id' => 'b3b0c2f2-5d1e-4d0c-9a53-0d6a9f3f1a11',
            'name' => 'Emma', 'email' => 'emma@example.com',
            'message' => 'Our shop is down, please help',
        ];

        $this->postJson('/api/leads', $form)->assertStatus(202);
        $this->postJson('/api/leads', $form)->assertStatus(202);

        $lead = Lead::sole();
        $this->assertSame(LeadStatus::Open, $lead->status);
        $this->assertSame('support', $lead->type->value);
        $this->assertSame('high', $lead->urgency->value);
        $this->assertSame(['received', 'classified'], $lead->events()->pluck('name')->take(2)->all());
    }

    public function test_honeypot_looks_like_success_but_stores_nothing(): void
    {
        $this->postJson('/api/leads', [
            'id' => 'b3b0c2f2-5d1e-4d0c-9a53-0d6a9f3f1a11', 'name' => 'Bot', 'email' => 'bot@example.com',
            'message' => 'Hello there', 'website' => 'http://spam.example',
        ])->assertStatus(202);

        $this->assertSame(0, Lead::count());
    }

    public function test_invalid_answer_is_retried_with_the_error(): void
    {
        $classifier = $this->fakeClassifier(['not json', $this->answer(['urgency' => 'very']), $this->answer()]);

        $lead = $this->accept();

        $this->assertSame(LeadStatus::Open, $lead->status);
        $this->assertSame(3, $lead->classification_attempts);
        $this->assertNull($classifier->errors[0]);
        $this->assertStringContainsString('not valid JSON', $classifier->errors[1]);
        $this->assertStringContainsString('Schema violation', $classifier->errors[2]);
    }

    public function test_lead_goes_to_manual_review_when_answers_stay_invalid(): void
    {
        $this->fakeClassifier(['{}', '{}', '{}']);

        $lead = $this->accept();

        $this->assertSame(LeadStatus::NeedsReview, $lead->status);
        $this->assertStringContainsString('after 3 attempts', $lead->review_reason);
    }

    public function test_invented_contacts_are_rejected(): void
    {
        $contacts = ['name' => null, 'email' => 'ceo@invented.example', 'phone' => null, 'company' => null];
        $classifier = $this->fakeClassifier([$this->answer(['contacts' => $contacts]), $this->answer()]);

        $lead = $this->accept();

        $this->assertStringContainsString('contacts.email does not appear', $classifier->errors[1]);
        $this->assertNull($lead->contacts['email']);
    }

    public function test_phone_may_be_reformatted_but_not_changed(): void
    {
        $phone = fn (string $value) => $this->answer(['contacts' => ['name' => null, 'email' => null, 'phone' => $value, 'company' => null]]);
        $classifier = $this->fakeClassifier([$phone('+380501112299'), $phone('+380501112233')]);

        $lead = $this->accept('Call me: +38 (050) 111-22-33');

        $this->assertCount(2, $classifier->errors);
        $this->assertSame('+380501112233', $lead->contacts['phone']);
    }

    public function test_exhausted_queue_retries_end_in_manual_review(): void
    {
        Queue::fake();
        $lead = $this->accept();

        (new ProcessLead($lead))->failed(new \RuntimeException('timeout'));

        $this->assertSame(LeadStatus::NeedsReview, $lead->fresh()->status);
    }

    private function accept(string $body = 'I need a website'): Lead
    {
        return app(LeadIntake::class)->accept(new IncomingLead(LeadSource::Web, 'id-1', $body))->refresh();
    }

    private function answer(array $changes = []): string
    {
        return json_encode([
            'type' => 'sales', 'urgency' => 'normal', 'language' => 'en', 'summary' => 'Needs a website.',
            'contacts' => ['name' => null, 'email' => null, 'phone' => null, 'company' => null],
            ...$changes,
        ]);
    }

    private function fakeClassifier(array $answers): LeadClassifier
    {
        $fake = new class($answers) implements LeadClassifier
        {
            public array $errors = [];

            public function __construct(private array $answers) {}

            public function name(): string
            {
                return 'fake';
            }

            public function classify(Lead $lead, ?string $previousError = null): string
            {
                $this->errors[] = $previousError;

                return array_shift($this->answers);
            }
        };
        $this->app->instance(LeadClassifier::class, $fake);

        return $fake;
    }
}

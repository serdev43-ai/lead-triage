<?php

namespace Tests\Feature;

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\OutboundMessage;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_panel_is_closed_for_guests(): void
    {
        foreach (['me', 'leads', 'stats'] as $path) {
            $this->get("/api/panel/{$path}")->assertUnauthorized();
        }
        $this->postJson('/api/panel/demo/telegram')->assertUnauthorized();
    }

    public function test_login(): void
    {
        User::create(['name' => 'Anna', 'email' => 'anna@example.com', 'password' => 'secret-1']);

        $this->postJson('/api/panel/login', ['email' => 'anna@example.com', 'password' => 'no'])->assertUnprocessable();
        $this->postJson('/api/panel/login', ['email' => 'anna@example.com', 'password' => 'secret-1'])->assertOk()->assertJson(['name' => 'Anna']);
        $this->getJson('/api/panel/me')->assertOk();
    }

    public function test_filters_and_hidden_spam(): void
    {
        $this->signIn();
        $this->lead(['type' => 'sales', 'body' => '100% ready']);
        $this->lead(['type' => 'support', 'body' => '100 pages']);
        $this->lead(['type' => 'spam', 'status' => 'spam']);

        $this->getJson('/api/panel/leads')->assertJsonPath('total', 2);
        $this->getJson('/api/panel/leads?status=spam')->assertJsonPath('total', 1);
        $this->getJson('/api/panel/leads?type=support')->assertJsonPath('total', 1);
        $this->getJson('/api/panel/leads?q=100%25')->assertJsonPath('total', 1);
        $this->getJson('/api/panel/leads?type=wrong')->assertUnprocessable();
    }

    public function test_second_take_is_a_conflict(): void
    {
        $this->signIn();
        $lead = $this->lead();

        $this->postJson("/api/panel/leads/{$lead->id}/take")->assertOk()->assertJsonPath('taken_by', 'Anna');
        $this->postJson("/api/panel/leads/{$lead->id}/take")->assertConflict();
        $this->postJson("/api/panel/leads/{$lead->id}/close")->assertOk()->assertJsonPath('status', 'closed');
    }

    public function test_reviewed_lead_gets_its_confirmation(): void
    {
        $this->signIn();
        $lead = $this->lead(['status' => 'needs_review', 'sender_email' => 'client@example.com']);

        $this->postJson("/api/panel/leads/{$lead->id}/classify", ['type' => 'sales', 'urgency' => 'normal'])->assertOk();

        $this->assertSame(LeadStatus::Open, $lead->fresh()->status);
        $this->assertSame(['acknowledgement'], OutboundMessage::pluck('purpose')->map->value->all());
    }

    public function test_weekly_statistics(): void
    {
        $this->travelTo('2026-03-11 12:00:00');
        $this->signIn();
        $this->lead(['type' => 'sales', 'received_at' => now()->subHour(), 'taken_at' => now()->subMinutes(50)]);
        $this->lead(['type' => 'support', 'received_at' => now()->subDay(), 'taken_at' => now()->subDay()->addMinutes(20)]);
        $this->lead(['type' => 'spam', 'status' => 'spam', 'received_at' => now()->subDay()]);
        // 23:30 UTC is already the next day in Kyiv.
        $this->lead(['type' => 'sales', 'received_at' => '2026-03-08 23:30:00']);
        $this->lead(['type' => 'sales', 'received_at' => now()->subDays(9)]);

        $stats = $this->getJson('/api/panel/stats')->assertOk();

        $stats->assertJson(['total' => 4, 'previous_total' => 1, 'spam' => 1, 'reaction_minutes' => 15]);
        $days = collect($stats->json('per_day'))->keyBy('date');
        $this->assertCount(7, $days);
        $this->assertSame(1, $days['2026-03-09']['leads']);
        $this->assertSame(['date' => '2026-03-10', 'leads' => 1, 'spam' => 1], $days['2026-03-10']);
    }

    public function test_demo_telegram_uses_the_real_pipeline_and_can_be_disabled(): void
    {
        $this->signIn();
        $input = ['name' => 'Olena', 'message' => 'Терміново потрібен сайт'];

        $this->postJson('/api/panel/demo/telegram', $input)->assertStatus(202);
        $this->assertSame('high', Lead::sole()->urgency->value);

        config(['leads.demo_mode' => false]);
        $this->postJson('/api/panel/demo/telegram', $input)->assertNotFound();
    }

    public function test_demo_data_is_consistent(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertSame(56, Lead::count());
        $this->assertSame(0, Lead::whereColumn('taken_at', '<', 'received_at')->orWhere('taken_at', '>', now())->count());
        $this->assertSame(0, Lead::where('status', 'open')->whereNotNull('taken_at')->count());
    }

    private function signIn(): void
    {
        $this->actingAs(User::create(['name' => 'Anna', 'email' => 'anna@example.com', 'password' => 'secret-1']));
    }

    private function lead(array $attributes = []): Lead
    {
        static $id = 0;

        return Lead::create([
            'source' => 'web', 'external_id' => 'p'.++$id, 'body' => 'Hello', 'status' => 'open',
            'received_at' => now(), ...$attributes,
        ]);
    }
}

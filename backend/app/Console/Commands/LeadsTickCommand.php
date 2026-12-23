<?php

namespace App\Console\Commands;

use App\Enums\LeadStatus;
use App\Jobs\ProcessLead;
use App\Models\Lead;
use App\Services\LeadRouter;
use App\Services\LeadWorkflow;
use Illuminate\Console\Command;

class LeadsTickCommand extends Command
{
    protected $signature = 'leads:tick';

    protected $description = 'Return postponed leads and restart processing of stuck ones';

    public function handle(LeadWorkflow $workflow, LeadRouter $router): int
    {
        Lead::where('status', LeadStatus::Snoozed)->where('snoozed_until', '<=', now())->get()
            ->each(function (Lead $lead) use ($workflow, $router) {
                $occasion = 'snooze-'.$lead->snoozed_until->timestamp;
                if ($workflow->wake($lead)) {
                    $router->route($lead, $occasion);
                }
            });

        // Safety net for a crash between storing a lead and queueing it. Normal retries end sooner.
        Lead::where('status', LeadStatus::Received)->where('created_at', '<', now()->subMinutes(20))->get()
            ->each(fn (Lead $lead) => ProcessLead::dispatch($lead));

        return self::SUCCESS;
    }
}

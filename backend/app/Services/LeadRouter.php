<?php

namespace App\Services;

use App\Models\Lead;

/** Decides what happens after a lead got its status. The LLM only fills in fields, the code acts. */
class LeadRouter
{
    public function route(Lead $lead): void
    {
        // Outgoing messages are added together with their channels.
    }
}

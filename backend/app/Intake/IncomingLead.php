<?php

namespace App\Intake;

use App\Enums\LeadSource;
use Illuminate\Support\Carbon;

readonly class IncomingLead
{
    public function __construct(
        public LeadSource $source,
        public string $externalId,
        public string $body,
        public ?string $senderName = null,
        public ?string $senderEmail = null,
        public ?string $telegramChatId = null,
        public ?string $subject = null,
        public bool $isAutomated = false,
        public ?Carbon $receivedAt = null,
    ) {}
}

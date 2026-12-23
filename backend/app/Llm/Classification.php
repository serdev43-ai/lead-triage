<?php

namespace App\Llm;

use App\Enums\LeadType;
use App\Enums\Urgency;

readonly class Classification
{
    /** @param array{name: ?string, email: ?string, phone: ?string, company: ?string} $contacts */
    public function __construct(
        public LeadType $type,
        public Urgency $urgency,
        public string $language,
        public string $summary,
        public array $contacts,
        public int $attempts = 1,
    ) {}
}

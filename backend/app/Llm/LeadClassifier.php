<?php

namespace App\Llm;

use App\Models\Lead;

interface LeadClassifier
{
    /** Shown in the panel next to the result, for example "mock" or a model id. */
    public function name(): string;

    /**
     * Returns the raw JSON text. It is untrusted until ClassificationValidator accepts it.
     *
     * @param  string|null  $previousError  why the previous answer was rejected
     *
     * @throws ClassificationFailed when trying again makes no sense
     */
    public function classify(Lead $lead, ?string $previousError = null): string;
}

<?php

namespace App\Llm;

use App\Models\Lead;
use Illuminate\Support\Facades\Log;

class ClassificationService
{
    public const MAX_ATTEMPTS = 3;

    public function __construct(
        private LeadClassifier $classifier,
        private ClassificationValidator $validator,
    ) {}

    public function classifierName(): string
    {
        return $this->classifier->name();
    }

    /**
     * One request plus up to two corrections. Network errors are not handled here:
     * they bubble up so that the queue retries the whole job later.
     *
     * @throws ClassificationFailed
     */
    public function classify(Lead $lead): Classification
    {
        $error = null;

        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            try {
                return $this->validator->validate($this->classifier->classify($lead, $error), $lead, $attempt);
            } catch (InvalidClassification $e) {
                $error = $e->getMessage();
                Log::warning('Classification rejected', ['lead' => $lead->id, 'attempt' => $attempt, 'error' => $error]);
            }
        }

        throw new ClassificationFailed('No valid answer after '.self::MAX_ATTEMPTS." attempts. Last error: {$error}");
    }
}

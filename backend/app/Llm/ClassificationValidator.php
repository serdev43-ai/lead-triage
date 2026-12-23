<?php

namespace App\Llm;

use App\Enums\LeadType;
use App\Enums\Urgency;
use App\Models\Lead;
use Opis\JsonSchema\Errors\ErrorFormatter;
use Opis\JsonSchema\Validator;

/**
 * Checks the answer twice: against the JSON schema, then against rules a schema cannot express.
 * The most important one: extracted contacts must really be present in the lead.
 */
class ClassificationValidator
{
    private const MAX_SUMMARY = 300;

    public static function schema(): array
    {
        return json_decode(file_get_contents(resource_path('schemas/lead-classification.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    /** @throws InvalidClassification */
    public function validate(string $json, Lead $lead, int $attempts = 1): Classification
    {
        $data = json_decode($json);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new InvalidClassification('The answer is not valid JSON: '.json_last_error_msg());
        }

        $schema = file_get_contents(resource_path('schemas/lead-classification.json'));
        $result = (new Validator)->validate($data, $schema);
        if (! $result->isValid()) {
            $errors = (new ErrorFormatter)->formatFlat($result->error());
            throw new InvalidClassification('Schema violation: '.implode('; ', $errors));
        }

        $contacts = array_map($this->clean(...), (array) $data->contacts);
        $summary = trim($data->summary);
        $source = implode("\n", [$lead->sender_name, $lead->sender_email, $lead->subject, $lead->body]);

        $error = match (true) {
            ! preg_match('/^[a-z]{2}$/', $data->language) => 'language must be a two-letter ISO 639-1 code',
            $summary === '' => 'summary must not be empty',
            mb_strlen($summary) > self::MAX_SUMMARY => 'summary must be at most '.self::MAX_SUMMARY.' characters',
            $contacts['email'] !== null && ! filter_var($contacts['email'], FILTER_VALIDATE_EMAIL) => 'contacts.email is not a valid email address',
            $contacts['email'] !== null && mb_stripos($source, $contacts['email']) === false => 'contacts.email does not appear in the message, use null',
            $contacts['phone'] !== null && ! $this->containsPhone($source, $contacts['phone']) => 'contacts.phone does not appear in the message, use null',
            default => null,
        };
        if ($error !== null) {
            throw new InvalidClassification($error);
        }

        return new Classification(
            LeadType::from($data->type),
            Urgency::from($data->urgency),
            $data->language,
            $summary,
            $contacts,
            $attempts,
        );
    }

    private function clean(?string $value): ?string
    {
        $value = mb_substr(trim((string) $value), 0, 200);

        return $value === '' ? null : $value;
    }

    /** Formatting may change ("+38 (050)..." and "+38050..."), the digits may not. */
    private function containsPhone(string $source, string $phone): bool
    {
        $digits = preg_replace('/\D/', '', $phone);

        return strlen($digits) >= 5 && str_contains(preg_replace('/\D/', '', $source), $digits);
    }
}

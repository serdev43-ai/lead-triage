<?php

namespace App\Llm;

use App\Models\Lead;

/**
 * Free offline replacement for the LLM: keyword rules, always the same answer for the same text.
 * Good enough for a demo and for tests, not meant for real traffic.
 */
class MockClassifier implements LeadClassifier
{
    private const TYPES = [
        'spam' => ['backlink', 'casino', 'crypto', 'viagra', 'click here', 'rank #1', 'казино', 'криптовалют', 'заробіток без', 'заработок без', 'wygrana'],
        'partnership' => ['partner', 'cooperat', 'collaborat', 'співпрац', 'партнер', 'сотруднич', 'współprac', 'zusammenarbeit', 'kooperation'],
        'support' => ['error', 'broken', 'is down', 'not working', "doesn't work", 'help', 'bug', 'не працює', 'помилк', 'не приход', 'зламал', 'не работает', 'ошибк', 'сломал', 'nie działa', 'błąd', 'zmian', 'funktioniert nicht', 'fehler'],
    ];

    private const URGENT = ['urgent', 'asap', 'immediately', 'is down', 'losing', 'today', 'терміново', 'сьогодні', 'втрачаємо', 'срочно', 'сегодня', 'теряем', 'pilne', 'dzisiaj', 'dringend', 'sofort', 'heute'];

    private const RELAXED = ['no rush', 'whenever', 'не поспіша', 'не горить', 'не срочно', 'не терміново', 'bez pośpiechu', 'keine eile'];

    public function name(): string
    {
        return 'mock';
    }

    public function classify(Lead $lead, ?string $previousError = null): string
    {
        $text = trim("{$lead->subject}\n{$lead->body}");
        $lower = mb_strtolower($text);

        $type = 'sales';
        foreach (self::TYPES as $candidate => $words) {
            if ($this->contains($lower, $words)) {
                $type = $candidate;
                break;
            }
        }

        $urgency = match (true) {
            $type === 'spam', $this->contains($lower, self::RELAXED) => 'low',
            $this->contains($lower, self::URGENT) => 'high',
            default => 'normal',
        };

        preg_match('/[\w.+-]+@[\w-]+(\.[\w-]+)+/u', $text, $email);
        preg_match('/\+?\d[\d\s().-]{7,}\d/', $text, $phone);

        return json_encode([
            'type' => $type,
            'urgency' => $urgency,
            'language' => $this->language($lower),
            'summary' => mb_strimwidth(trim(preg_replace('/\s+/u', ' ', $lead->body)), 0, 200, '…'),
            'contacts' => [
                'name' => $lead->sender_name,
                'email' => $email[0] ?? $lead->sender_email,
                'phone' => $phone[0] ?? null,
                'company' => null,
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    }

    private function contains(string $text, array $words): bool
    {
        foreach ($words as $word) {
            if (str_contains($text, $word)) {
                return true;
            }
        }

        return false;
    }

    private function language(string $text): string
    {
        return match (true) {
            (bool) preg_match('/[іїєґ]/u', $text) => 'uk',
            (bool) preg_match('/[а-я]/u', $text) => 'ru',
            (bool) preg_match('/[ąćęłńśźż]/u', $text) => 'pl',
            (bool) preg_match('/[äöüß]|\b(und|wir|ich|bitte)\b/u', $text) => 'de',
            default => 'en',
        };
    }
}

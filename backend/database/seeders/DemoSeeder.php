<?php

namespace Database\Seeders;

use App\Enums\LeadStatus;
use App\Models\Lead;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * A believable two weeks of leads. Deterministic, so screenshots and tests are repeatable.
 */
class DemoSeeder extends Seeder
{
    /** [type, urgency, language, sender, subject, body, summary] */
    private const SAMPLES = [
        ['sales', 'high', 'en', 'Emma Clarke', 'Website redesign, launch in 3 weeks', 'Hi! We need a new website before our product launch on the 20th. Budget is around $8,000. Can we talk today?', 'Wants a website redesign before a product launch in three weeks, budget about $8,000.'],
        ['sales', 'normal', 'uk', 'Олена Коваль', 'Інтернет-магазин', 'Добрий день! Цікавить розробка інтернет-магазину на 200 товарів. Скільки це коштує і які терміни?', 'Asks for price and timeline of an online store with 200 products.'],
        ['support', 'high', 'en', 'Liam Murphy', 'Checkout is down', 'Our checkout page returns an error since this morning and we are losing orders. Please help urgently!', 'Checkout has been failing since the morning, the client is losing orders.'],
        ['support', 'normal', 'uk', 'Андрій Шевчук', 'Не приходять листи', 'Вітаю! Після оновлення сайту не приходять листи з форми зворотного зв’язку. Перевірте, будь ласка.', 'Contact form emails stopped arriving after a site update.'],
        ['partnership', 'low', 'en', 'Sofia Rossi', 'Agency partnership', 'We are a branding agency from Milan and look for a development partner for joint projects.', 'Milan branding agency is looking for a development partner.'],
        ['spam', 'low', 'en', 'SEO Expert', 'Rank #1 on Google', 'Buy 10,000 backlinks today and get to the first page of Google! Limited offer, click here.', 'Mass offer of paid backlinks.'],
        ['sales', 'normal', 'de', 'Jonas Weber', 'Anfrage Landingpage', 'Guten Tag, wir möchten eine Landingpage für unsere Praxis. Können Sie uns bitte ein Angebot schicken?', 'A medical practice asks for a quote for a landing page.'],
        ['support', 'low', 'pl', 'Marta Nowak', 'Zmiana numeru telefonu', 'Dzień dobry, proszę o zmianę numeru telefonu na stronie kontaktowej. Dziękuję!', 'Asks to change the phone number on the contact page.'],
        ['sales', 'high', 'uk', 'Дмитро Бойко', 'Терміново потрібен лендінг', 'Терміново потрібен лендінг до п’ятниці, бюджет 30 000 грн. Зателефонуйте мені, будь ласка: +380 50 000 00 01', 'Needs a landing page by Friday, budget 30,000 UAH, asks for a call.'],
        ['partnership', 'normal', 'uk', 'Ірина Мельник', 'Співпраця', 'Ми організовуємо конференцію для малого бізнесу і шукаємо партнерів. Чи цікава вам співпраця?', 'Small business conference is looking for partners.'],
    ];

    public function run(): void
    {
        mt_srand(42);
        $sources = ['web', 'email', 'telegram', 'web', 'email'];

        for ($i = 0; $i < 56; $i++) {
            [$type, $urgency, $language, $name, $subject, $body, $summary] = self::SAMPLES[mt_rand(0, count(self::SAMPLES) - 1)];
            $source = $sources[mt_rand(0, 4)];
            // Leads are spread evenly over 14 days, the newest is a few minutes old.
            $received = now()->subMinutes(12 + $i * 355 + mt_rand(0, 180));
            $email = $source === 'telegram' ? null : 'client'.($i + 1).'@example.com';

            $lead = Lead::create([
                'source' => $source,
                'external_id' => "demo-{$i}",
                'sender_name' => $name,
                'sender_email' => $email,
                'telegram_chat_id' => $source === 'telegram' ? (string) (900000 + $i) : null,
                'subject' => $source === 'telegram' ? null : $subject,
                'body' => $body,
                'type' => $type,
                'urgency' => $urgency,
                'language' => $language,
                'summary' => $summary,
                'contacts' => [
                    'name' => $name,
                    'email' => $email,
                    'phone' => str_contains($body, '+380') ? '+380 50 000 00 01' : null,
                    'company' => null,
                ],
                'classified_by' => 'demo',
                'classification_attempts' => 1,
                'received_at' => $received,
                'classified_at' => $received->copy()->addSeconds(mt_rand(2, 9)),
            ]);
            $this->event($lead, 'received', $received);
            $this->event($lead, 'classified', $lead->classified_at);
            $this->finish($lead, $i, $urgency);
        }
    }

    private function finish(Lead $lead, int $i, string $urgency): void
    {
        if ($lead->type->value === 'spam') {
            $lead->update(['status' => LeadStatus::Spam]);

            return;
        }

        $lead->messages()->create([
            'dedupe_key' => "lead:{$lead->id}:ack",
            'purpose' => 'acknowledgement',
            'channel' => $lead->source->value === 'telegram' ? 'telegram' : 'email',
            'recipient' => $lead->telegram_chat_id ?? $lead->sender_email,
            'body' => 'Sample acknowledgement (demo data).',
            'status' => 'demo',
        ]);

        // The few newest leads are still waiting for a manager.
        if ($i < 6) {
            $lead->update(['status' => LeadStatus::Open]);

            return;
        }

        $minutes = $urgency === 'high' ? mt_rand(3, 25) : mt_rand(20, 240);
        $taken = $lead->received_at->copy()->addMinutes($minutes);
        $lead->update([
            'status' => $i < 14 ? LeadStatus::Taken : LeadStatus::Closed,
            'taken_by' => 'Manager',
            'taken_at' => $taken,
        ]);
        $this->event($lead, 'taken', $taken, 'Manager');
    }

    private function event(Lead $lead, string $name, Carbon $at, string $actor = 'system'): void
    {
        $lead->events()->create(['name' => $name, 'actor' => $actor, 'created_at' => $at]);
    }
}

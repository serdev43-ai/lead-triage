<?php

namespace Tests\Unit;

use App\Llm\ClassificationValidator;
use App\Llm\MockClassifier;
use App\Models\Lead;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MockClassifierTest extends TestCase
{
    #[DataProvider('messages')]
    public function test_classifies_typical_messages(string $body, string $type, string $urgency, string $language): void
    {
        $lead = new Lead(['body' => $body, 'sender_name' => 'Test']);

        // The mock has to satisfy the same contract as the real model.
        $result = (new ClassificationValidator)->validate((new MockClassifier)->classify($lead), $lead);

        $this->assertSame([$type, $urgency, $language], [$result->type->value, $result->urgency->value, $result->language]);
    }

    public static function messages(): array
    {
        return [
            ['Терміново потрібен лендінг, телефон +380 50 111 22 33', 'sales', 'high', 'uk'],
            ['После обновления сайт не работает', 'support', 'normal', 'ru'],
            ['We would like to partner with your studio', 'partnership', 'normal', 'en'],
            ['Buy 1000 backlinks today!', 'spam', 'low', 'en'],
            ['Wir möchten eine neue Webseite', 'sales', 'normal', 'de'],
            ['Strona nie działa, pilne! mail: jan@example.com', 'support', 'high', 'pl'],
        ];
    }
}

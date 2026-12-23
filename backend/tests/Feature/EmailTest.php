<?php

namespace Tests\Feature;

use App\Enums\LeadSource;
use App\Intake\EmailReader;
use App\Intake\IncomingLead;
use App\Intake\LeadIntake;
use App\Models\OutboundMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use Webklex\PHPIMAP\Message;

class EmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_reads_an_encoded_html_only_message(): void
    {
        $lead = (new EmailReader)->read($this->parse(implode("\r\n", [
            'Message-ID: <abc@mail.example.com>',
            'From: =?UTF-8?B?0J7Qu9C10L3QsA==?= <Olena@example.com>',
            'Subject: =?UTF-8?B?0KHQsNC50YI=?=',
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=utf-8',
            '',
            '<style>p{color:red}</style><p>Потрібен сайт</p><p>Tom &amp; Co</p>',
        ])));

        $this->assertSame('abc@mail.example.com', $lead->externalId);
        $this->assertSame('Олена', $lead->senderName);
        $this->assertSame('olena@example.com', $lead->senderEmail);
        $this->assertSame('Сайт', $lead->subject);
        $this->assertSame("Потрібен сайт\nTom & Co", $lead->body);
        $this->assertFalse($lead->isAutomated);
    }

    public function test_ignores_our_own_address(): void
    {
        config(['mail.from.address' => 'leads@example.test']);

        $this->assertNull((new EmailReader)->read($this->parse("Message-ID: <a@b.c>\r\nFrom: leads@example.test\r\nSubject: x\r\n\r\nHi")));
    }

    #[DataProvider('headers')]
    public function test_recognises_automated_messages(string $headers, string $from, bool $expected): void
    {
        $this->assertSame($expected, (new EmailReader)->isAutomated($headers, $from));
    }

    public static function headers(): array
    {
        return [
            ["Subject: Hi\r\nAuto-Submitted: no", 'a@example.com', false],
            ["Subject: Hi\r\nAuto-Submitted: auto-replied", 'a@example.com', true],
            ["Precedence: bulk\r\nSubject: News", 'a@example.com', true],
            ['List-Unsubscribe: <https://example.com>', 'a@example.com', true],
            ['Subject: Failure', 'mailer-daemon@example.com', true],
        ];
    }

    public function test_reply_is_threaded_localised_and_marked_as_automatic(): void
    {
        $this->accept('Dzień dobry, proszę o wycenę');

        $mail = Mail::getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame('Re: Wycena', $mail->getSubject());
        $this->assertStringContainsString('Dziękujemy za wiadomość', $mail->getTextBody());
        $this->assertSame('auto-replied', $mail->getHeaders()->get('Auto-Submitted')->getBodyAsString());
        $this->assertSame('<m1@example.com>', $mail->getHeaders()->get('In-Reply-To')->getBodyAsString());
    }

    public function test_automated_message_gets_no_reply(): void
    {
        $this->accept('Out of office', automated: true);

        $this->assertSame(0, OutboundMessage::count());
    }

    private function accept(string $body, bool $automated = false): void
    {
        app(LeadIntake::class)->accept(new IncomingLead(
            source: LeadSource::Email, externalId: 'm1@example.com', body: $body,
            senderEmail: 'jan@example.com', subject: 'Re: Wycena', isAutomated: $automated,
        ));
    }

    private function parse(string $raw): Message
    {
        return Message::fromString($raw);
    }
}

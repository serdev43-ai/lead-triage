<?php

namespace App\Intake;

use App\Enums\LeadSource;
use Webklex\PHPIMAP\Message;

/** Turns an email into a lead. */
class EmailReader
{
    /** Returns null for messages that are not leads at all: our own letters. */
    public function read(Message $message): ?IncomingLead
    {
        $from = $message->getFrom()->first();
        $address = mb_strtolower((string) ($from->mail ?? ''));

        if ($address === mb_strtolower((string) config('mail.from.address'))) {
            return null;
        }

        $body = trim((string) $message->getTextBody());
        if ($body === '') {
            $body = $this->htmlToText((string) $message->getHTMLBody());
        }

        $id = trim((string) $message->getMessageId(), "<> \t");

        return new IncomingLead(
            source: LeadSource::Email,
            externalId: $id !== '' ? $id : 'sha256:'.hash('sha256', $message->getHeader()->raw.$message->getRawBody()),
            body: $body !== '' ? $body : '(empty message)',
            senderName: $this->decode((string) ($from->personal ?? '')),
            senderEmail: filter_var($address, FILTER_VALIDATE_EMAIL) ? $address : null,
            subject: $this->decode((string) $message->getSubject()),
            isAutomated: $this->isAutomated($message->getHeader()->raw, $address),
        );
    }

    /** Answering a robot can start an endless exchange, so any sign of automation is enough. */
    public function isAutomated(string $rawHeaders, string $from): bool
    {
        return $from === ''
            || preg_match('/^(mailer-daemon|postmaster|no-?reply|do-?not-?reply)@/i', $from)
            || preg_match('/^Auto-Submitted:\s*(?!no\b)\S/mi', $rawHeaders)
            || preg_match('/^Precedence:\s*(bulk|list|junk|auto_reply)/mi', $rawHeaders)
            || preg_match('/^(List-Id|List-Unsubscribe|X-Autoreply|X-Autorespond):/mi', $rawHeaders)
            || preg_match('/^Return-Path:\s*<>/mi', $rawHeaders);
    }

    /** The IMAP library leaves some encoded headers (=?UTF-8?B?...?=) as they are. */
    private function decode(string $header): string
    {
        return str_contains($header, '=?')
            ? (iconv_mime_decode($header, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8') ?: $header)
            : $header;
    }

    private function htmlToText(string $html): string
    {
        $html = preg_replace('#<(style|script|head)\b.*?</\1>#is', '', $html);
        $html = preg_replace('#<br\s*/?>|</(p|div|tr|li|h\d)>#i', "\n", $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5);

        return trim(preg_replace(['/[ \t\x{A0}]+/u', '/\n\s*\n\s*/'], [' ', "\n\n"], $text));
    }
}

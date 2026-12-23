<?php

namespace App\Telegram;

use App\Services\UndeliverableMessage;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class TelegramClient
{
    public function isConfigured(): bool
    {
        return (bool) config('leads.telegram.token');
    }

    /** @param array<array{text: string, callback_data: string}> $buttons */
    public function sendMessage(string $chatId, string $text, array $buttons = []): void
    {
        // Plain text without parse_mode: client content cannot break the markup or inject links.
        $this->call('sendMessage', [
            'chat_id' => $chatId,
            'text' => mb_substr($text, 0, 4096),
            'link_preview_options' => ['is_disabled' => true],
            ...$buttons ? ['reply_markup' => ['inline_keyboard' => [$buttons]]] : [],
        ]);
    }

    public function answerCallback(string $callbackId, string $text): void
    {
        $this->call('answerCallbackQuery', ['callback_query_id' => $callbackId, 'text' => $text]);
    }

    /** Replaces the text and removes the buttons. */
    public function editMessage(string $chatId, int $messageId, string $text): void
    {
        $this->call('editMessageText', ['chat_id' => $chatId, 'message_id' => $messageId, 'text' => mb_substr($text, 0, 4096)]);
    }

    public function getUpdates(int $offset, int $waitSeconds): array
    {
        return $this->call('getUpdates', [
            'offset' => $offset,
            'timeout' => $waitSeconds,
            'allowed_updates' => ['message', 'callback_query'],
        ], $waitSeconds + 10);
    }

    public function setWebhook(string $url, string $secret): void
    {
        $this->call('setWebhook', ['url' => $url, 'secret_token' => $secret, 'allowed_updates' => ['message', 'callback_query']]);
    }

    public function deleteWebhook(): void
    {
        $this->call('deleteWebhook', []);
    }

    private function call(string $method, array $params, int $timeout = 15): mixed
    {
        $token = config('leads.telegram.token');

        try {
            $response = Http::timeout($timeout)->connectTimeout(5)->post("https://api.telegram.org/bot{$token}/{$method}", $params);
        } catch (ConnectionException) {
            // The original message contains the URL, and the URL contains the bot token.
            throw new RuntimeException("Telegram is unreachable ({$method})");
        }

        if ($response->json('ok') === true) {
            return $response->json('result');
        }

        $error = "Telegram {$method}: HTTP {$response->status()} ".$response->json('description', '');
        if (in_array($response->status(), [400, 401, 403, 404], true)) {
            throw new UndeliverableMessage($error);
        }
        throw new RuntimeException($error);
    }
}

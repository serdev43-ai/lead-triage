<?php

namespace App\Console\Commands;

use App\Telegram\TelegramClient;
use Illuminate\Console\Command;

class TelegramWebhookCommand extends Command
{
    protected $signature = 'telegram:webhook';

    protected $description = 'Register the webhook (production, APP_URL must be public HTTPS)';

    public function handle(TelegramClient $telegram): int
    {
        $secret = config('leads.telegram.webhook_secret');
        if (! $telegram->isConfigured() || ! $secret) {
            $this->error('Set TELEGRAM_BOT_TOKEN and TELEGRAM_WEBHOOK_SECRET first.');

            return self::FAILURE;
        }

        $url = rtrim(config('app.url'), '/').'/api/telegram/webhook';
        $telegram->setWebhook($url, $secret);
        $this->info("Webhook registered: {$url}");

        return self::SUCCESS;
    }
}

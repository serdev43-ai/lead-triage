<?php

namespace App\Console\Commands;

use App\Telegram\TelegramClient;
use App\Telegram\UpdateHandler;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class TelegramPollCommand extends Command
{
    private const MAX_FAILURES = 5;

    protected $signature = 'telegram:poll';

    protected $description = 'Receive Telegram updates with long polling';

    private bool $running = true;

    public function handle(TelegramClient $telegram, UpdateHandler $handler): int
    {
        // SIGQUIT: the php-fpm image tells Docker to stop containers with it.
        $this->trap([SIGTERM, SIGINT, SIGQUIT], function () {
            $this->running = false;
        });

        if (! $telegram->isConfigured() || config('leads.telegram.mode') !== 'polling') {
            $this->info('Polling is off: no TELEGRAM_BOT_TOKEN or TELEGRAM_MODE is not "polling".');
            while ($this->running) {
                sleep(5);
            }

            return self::SUCCESS;
        }

        $offset = 0;
        $failures = 0;
        $webhookRemoved = false;

        while ($this->running) {
            try {
                // Telegram refuses polling while a webhook is set.
                $webhookRemoved || $telegram->deleteWebhook();
                $webhookRemoved = true;

                foreach ($telegram->getUpdates($offset, 25) as $update) {
                    $handler->handle($update);
                    // Asking for the next offset confirms the update, so it moves only after success.
                    $offset = $update['update_id'] + 1;
                    $failures = 0;
                }
            } catch (Throwable $e) {
                Log::error('Telegram polling failed', ['error' => $e->getMessage()]);
                // One broken update must not block all the following ones forever.
                if (isset($update) && $update['update_id'] >= $offset && ++$failures >= self::MAX_FAILURES) {
                    Log::error('Telegram update skipped', ['update_id' => $update['update_id']]);
                    $offset = $update['update_id'] + 1;
                    $failures = 0;
                }
                sleep(3);
            }
        }

        return self::SUCCESS;
    }
}

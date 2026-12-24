<?php

namespace App\Console\Commands;

use App\Intake\EmailReader;
use App\Intake\LeadIntake;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;
use Webklex\PHPIMAP\Client;
use Webklex\PHPIMAP\ClientManager;

class MailPollCommand extends Command
{
    private const BATCH = 20;

    protected $signature = 'mail:poll {--once : Check the mailbox one time and exit}';

    protected $description = 'Read new messages from the leads mailbox';

    private bool $running = true;

    public function handle(EmailReader $reader, LeadIntake $intake): int
    {
        $this->trap([SIGTERM, SIGINT, SIGQUIT], function () {
            $this->running = false;
        });

        do {
            $failed = false;
            try {
                $this->check($reader, $intake);
            } catch (Throwable $e) {
                $failed = true;
                Log::error('Mailbox check failed', ['error' => $e->getMessage()]);
            }

            for ($i = 0; ! $this->option('once') && $this->running && $i < config('leads.imap.interval'); $i++) {
                sleep(1);
            }
        } while (! $this->option('once') && $this->running);

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    private function check(EmailReader $reader, LeadIntake $intake): void
    {
        $client = $this->connect();

        try {
            $messages = $client->getFolderByPath('INBOX')->query()->unseen()->leaveUnread()->limit(self::BATCH)->get();

            foreach ($messages as $message) {
                try {
                    $lead = $reader->read($message);
                } catch (Throwable $e) {
                    // Leave a star for a person instead of failing on the same message forever.
                    Log::error('Unreadable email', ['uid' => $message->getUid(), 'error' => $e->getMessage()]);
                    $message->setFlag(['Seen', 'Flagged']);

                    continue;
                }

                // Marked as read only after the lead is stored. A crash in between is safe: ids are unique.
                $lead && $intake->accept($lead);
                $message->setFlag('Seen');
            }
        } finally {
            $client->disconnect();
        }
    }

    private function connect(): Client
    {
        $imap = config('leads.imap');
        $client = (new ClientManager)->make([
            'host' => $imap['host'],
            'port' => $imap['port'],
            'encryption' => $imap['encryption'],
            'validate_cert' => true,
            'username' => $imap['username'],
            'password' => $imap['password'],
            'protocol' => 'imap',
            'timeout' => 20,
        ]);
        $client->connect();

        return $client;
    }
}

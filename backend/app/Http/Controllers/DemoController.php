<?php

namespace App\Http\Controllers;

use App\Telegram\TelegramClient;
use App\Telegram\UpdateHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;

/** Lets a visitor try the Telegram and email channels without real accounts. */
class DemoController extends Controller
{
    /** Goes through the same handler as a real Telegram update. */
    public function telegram(Request $request, UpdateHandler $handler, TelegramClient $client): JsonResponse
    {
        abort_if($client->isConfigured(), 409, 'A real bot is connected: write to it in Telegram.');
        $data = $this->input($request);

        $handler->handle(['update_id' => 0, 'message' => [
            'message_id' => (int) (microtime(true) * 1000),
            'chat' => ['id' => random_int(100000, 999999), 'type' => 'private'],
            'from' => ['first_name' => $data['name']],
            'text' => $data['message'],
        ]]);

        return response()->json(['status' => 'accepted'], 202);
    }

    /** Sends a real message over SMTP. The mail poller picks it up over IMAP a few seconds later. */
    public function email(Request $request): JsonResponse
    {
        abort_if(config('mail.mailers.smtp.host') !== 'greenmail', 409, 'A real mailbox is connected: send an email to it.');
        $data = $this->input($request);

        Mail::raw($data['message'], fn (Message $mail) => $mail
            ->from('client'.random_int(1000, 9999).'@example.test', $data['name'])
            ->to(config('leads.imap.username'))
            ->subject(mb_strimwidth($data['message'], 0, 50, '…')));

        return response()->json(['status' => 'accepted'], 202);
    }

    private function input(Request $request): array
    {
        abort_unless(config('leads.demo_mode'), 404);

        return $request->validate(['name' => ['required', 'string', 'max:60'], 'message' => ['required', 'string', 'min:5', 'max:2000']]);
    }
}

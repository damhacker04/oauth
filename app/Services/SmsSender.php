<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Twilio\Rest\Client;

class SmsSender
{
    public function sendMessage(string $to, string $message): bool
    {
        $sid = (string) config('services.twilio.sid');
        $token = (string) config('services.twilio.token');
        $from = (string) config('services.twilio.from');

        if ($sid === '' || $token === '' || $from === '') {
            Log::info('SMS fallback transport used.', [
                'to' => $to,
                'message' => $message,
            ]);

            return true;
        }

        try {
            $client = new Client($sid, $token);
            $client->messages->create($to, [
                'from' => $from,
                'body' => $message,
            ]);

            return true;
        } catch (\Throwable $exception) {
            Log::error('Failed sending SMS OTP.', [
                'to' => $to,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }
}

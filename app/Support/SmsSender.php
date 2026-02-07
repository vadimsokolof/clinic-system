<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;

class SmsSender
{
    public static function send(string $phone, string $message, array $context = []): void
    {
        // Placeholder implementation. Integrate with SMS provider here.
        Log::info('SMS placeholder', [
            'phone' => $phone,
            'message' => $message,
            'context' => $context,
        ]);
    }
}

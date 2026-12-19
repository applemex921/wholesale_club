<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Log;

/** ডেভেলপমেন্টের জন্য: আসল SMS না পাঠিয়ে storage/logs/laravel.log এ লিখে রাখে। */
class LogDriver implements SmsDriver
{
    public function send(string $phone, string $message): array
    {
        Log::info("[SMS] {$phone}: {$message}");

        return [true, 'logged'];
    }
}

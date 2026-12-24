<?php

namespace App\Services;

use App\Jobs\SendSmsJob;
use App\Models\SmsLog;
use App\Services\Sms\BulkSmsBdDriver;
use App\Services\Sms\CustomHttpDriver;
use App\Services\Sms\GreenwebDriver;
use App\Services\Sms\LogDriver;
use App\Services\Sms\SmsDriver;
use App\Services\Sms\SslWirelessDriver;

/**
 * SMS পাঠানোর একমাত্র জায়গা। sms_logs এ এন্ট্রি করে SendSmsJob চালায়।
 *   - $now = true (যেমন OTP) → সাথে সাথে পাঠায়, queue worker লাগে না।
 *   - বাকিগুলো কিউতে যায়। .env এ QUEUE_CONNECTION=sync থাকলে সেগুলোও সাথে সাথে যায়;
 *     database থাকলে `php artisan queue:work` চালু রাখতে হবে।
 * কোন প্রোভাইডার: সুপার অ্যাডমিন → সেটআপ → SMS (না থাকলে .env এর SMS_DRIVER)। log = টেস্ট মোড।
 */
class SmsService
{
    /** আসল SMS পাঠানো প্রোভাইডারগুলো (log = টেস্ট মোড, SMS যায় না) */
    public const REAL_DRIVERS = ['mram', 'bulksmsbd', 'smsnetbd', 'greenweb', 'sslwireless', 'twilio', 'custom'];

    public function send(string $phone, string $message, string $type, ?int $userId = null, bool $now = false): bool
    {
        // v6.1: সুপার অ্যাডমিন → OTP ও SMS থেকে যে SMS বন্ধ করা আছে সেটা যাবে না (OTP ও ডেলিভারি কোড সবসময় যায়)
        if (! str_starts_with($type, 'otp') && $type !== 'delivery_otp' && $type !== 'test' && \App\Models\Setting::get('sms_off_' . (['due_reminder' => 'reminder'][$type] ?? $type)) === '1') {
            return false;
        }
        $log = SmsLog::create([
            'user_id' => $userId,
            'phone' => $phone,
            'message' => $message,
            'type' => $type,
            'status' => 'queued',
        ]);
        if ($now) {
            SendSmsJob::dispatchSync($log->id);

            return $log->fresh()->status === 'sent';
        }
        SendSmsJob::dispatch($log->id);

        return true;
    }

    /** SMS_DRIVER=log হলে আসল SMS যায় না (ডেভেলপমেন্ট মোড) */
    public function isFake(): bool
    {
        return ! in_array(\App\Support\Gateway::sms()['driver'], self::REAL_DRIVERS, true);
    }

    /** 01XXXXXXXXX → 8801XXXXXXXXX (বাংলাদেশি গেটওয়েগুলো এই ফরম্যাট চায়) */
    public static function msisdn(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone);
        if (str_starts_with($digits, '01') && strlen($digits) === 11) {
            return '88' . $digits;
        }

        return $digits;
    }

    /** আন্তর্জাতিক ফরম্যাট (+8801..., +91...) — Twilio এর জন্য। ১১ ডিজিটের 01... কে বাংলাদেশ ধরা হয়। */
    public static function e164(string $phone): string
    {
        $p = trim($phone);
        if (str_starts_with($p, '+')) {
            return '+' . preg_replace('/\D/', '', $p);
        }

        return '+' . self::msisdn($p);
    }

    public function driver(): SmsDriver
    {
        $cfg = \App\Support\Gateway::sms(); // সুপার অ্যাডমিনের সেটিং, না থাকলে .env

        return match ($cfg['driver']) {
            'mram' => new \App\Services\Sms\MramDriver($cfg),
            'bulksmsbd' => new BulkSmsBdDriver($cfg),
            'greenweb' => new GreenwebDriver($cfg),
            'sslwireless' => new SslWirelessDriver($cfg),
            'smsnetbd' => new \App\Services\Sms\SmsNetBdDriver($cfg),
            'twilio' => new \App\Services\Sms\TwilioDriver($cfg),
            'custom' => new CustomHttpDriver($cfg),
            default => new LogDriver(),
        };
    }
}

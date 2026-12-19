<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;

/**
 * BulkSMSBD (bulksmsbd.net)। সফল হলে রেসপন্সে response_code = 202।
 * জরুরি: bulksmsbd ড্যাশবোর্ড → Phone Book → IP White List → "disabled" করো,
 * নাহলে তোমার কম্পিউটার/সার্ভার থেকে SMS যাবে না (1032 এরর)।
 */
class BulkSmsBdDriver implements SmsDriver
{
    public function __construct(private array $cfg)
    {
    }

    public function send(string $phone, string $message): array
    {
        $res = Http::timeout(20)->asForm()->post($this->cfg['bulksmsbd_url'], [
            'api_key' => $this->cfg['api_key'],
            'senderid' => $this->cfg['sender_id'],
            'number' => \App\Services\SmsService::msisdn($phone),
            'message' => $message,
            'type' => ($this->cfg['unicode'] ?? true) ? 'unicode' : 'text', // বাংলা SMS এর জন্য Unicode
        ]);

        return [$res->successful() && (int) ($res->json('response_code') ?? 0) === 202, $res->body()];
    }
}

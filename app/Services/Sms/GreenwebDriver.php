<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;

/** Greenweb (greenweb.com.bd)। */
class GreenwebDriver implements SmsDriver
{
    public function __construct(private array $cfg)
    {
    }

    public function send(string $phone, string $message): array
    {
        $res = Http::timeout(20)->asForm()->post($this->cfg['greenweb_url'], [
            'token' => $this->cfg['api_key'],
            'to' => \App\Services\SmsService::msisdn($phone),
            'message' => $message,
        ]);

        return [$res->successful() && str_contains(strtolower($res->body()), 'ok'), $res->body()];
    }
}

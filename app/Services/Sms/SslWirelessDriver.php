<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** SSL Wireless (smsplus)। */
class SslWirelessDriver implements SmsDriver
{
    public function __construct(private array $cfg)
    {
    }

    public function send(string $phone, string $message): array
    {
        $res = Http::timeout(20)->acceptJson()->post($this->cfg['sslwireless_url'], [
            'api_token' => $this->cfg['api_key'],
            'sid' => $this->cfg['sender_id'],
            'msisdn' => \App\Services\SmsService::msisdn($phone),
            'sms' => $message,
            'csms_id' => Str::random(20),
        ]);

        return [$res->successful() && $res->json('status') === 'SUCCESS', $res->body()];
    }
}

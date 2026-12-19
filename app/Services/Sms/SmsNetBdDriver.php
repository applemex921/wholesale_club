<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;

/**
 * Alpha SMS / sms.net.bd (https://api.sms.net.bd/sendsms)।
 * প্যারামিটার: api_key, msg, to, sender_id (ঐচ্ছিক — অনুমোদিত হলে)। সফল হলে উত্তরে error = 0।
 */
class SmsNetBdDriver implements SmsDriver
{
    public function __construct(private array $cfg)
    {
    }

    public function send(string $phone, string $message): array
    {
        $res = Http::timeout(20)->asForm()->post($this->cfg['smsnetbd_url'], array_filter([
            'api_key' => $this->cfg['api_key'],
            'msg' => $message,
            'to' => \App\Services\SmsService::msisdn($phone),
            'sender_id' => $this->cfg['sender_id'] ?: null,
        ]));

        return [$res->successful() && (string) $res->json('error') === '0', $res->body()];
    }
}

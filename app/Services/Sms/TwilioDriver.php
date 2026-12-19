<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;

/**
 * Twilio (বিদেশি নম্বর — ভারত ও অন্যান্য দেশের দোকানদারের জন্য)।
 * Account SID + Auth Token + From নম্বর (Twilio থেকে কেনা) বা Messaging Service SID (MG...)।
 */
class TwilioDriver implements SmsDriver
{
    public function __construct(private array $cfg)
    {
    }

    public function send(string $phone, string $message): array
    {
        $sid = $this->cfg['twilio_sid'];
        $from = (string) $this->cfg['twilio_from'];
        $to = \App\Services\SmsService::e164($phone);
        $body = ['To' => $to, 'Body' => $message] + (str_starts_with($from, 'MG') ? ['MessagingServiceSid' => $from] : ['From' => $from]);
        $res = Http::timeout(20)->asForm()->withBasicAuth($sid, (string) $this->cfg['twilio_token'])
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", $body);

        return [$res->successful() && $res->json('sid') && ! $res->json('error_code'), $res->status() . ' ' . $res->body()];
    }
}

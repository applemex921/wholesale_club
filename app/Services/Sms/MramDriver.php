<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;

/**
 * MRAM SMS (msg.mram.com.bd)। API: /smsapi?api_key=..&type=text|unicode&contacts=8801..&senderid=..&msg=..&label=transactional
 * সফল হলে উত্তরে "SMS SUBMITTED: ID - ..." আসে; ভুল হলে 1002–1019 কোড (যেমন 1007 = ব্যালেন্স নেই, 1016 = IP অনুমোদিত না)।
 * ব্যালেন্স: /miscapi/{api_key}/getBalance
 */
class MramDriver implements SmsDriver
{
    public const BASE = 'https://msg.mram.com.bd';

    public const ERRORS = [
        '1002' => 'Sender Id/Masking Not Found', '1003' => 'API Not Found', '1004' => 'SPAM Detected', '1005' => 'Internal Error',
        '1006' => 'Internal Error', '1007' => 'Balance Insufficient', '1008' => 'Message is empty', '1009' => 'Message Type Not Set',
        '1010' => 'Invalid User & Password', '1011' => 'Invalid User Id', '1012' => 'Invalid Number', '1013' => 'API limit error',
        '1014' => 'No matching template', '1015' => 'SMS Content Validation Fails', '1016' => 'IP address not allowed', '1019' => 'Sms Purpose Missing',
    ];

    public function __construct(private array $cfg)
    {
    }

    public function send(string $phone, string $message): array
    {
        $res = Http::timeout(20)->asForm()->post(self::BASE . '/smsapi', array_filter([
            'api_key' => $this->cfg['api_key'],
            'type' => ($this->cfg['unicode'] ?? true) ? 'unicode' : 'text', // বাংলা SMS এর জন্য unicode
            'contacts' => \App\Services\SmsService::msisdn($phone),
            'senderid' => $this->cfg['sender_id'] ?: null,
            'msg' => $message,
            'label' => 'transactional',
        ], fn ($v) => $v !== null && $v !== ''));

        return [self::ok($res->successful(), $res->body()), self::explain($res->body())];
    }

    public static function ok(bool $http, string $body): bool
    {
        $b = trim($body);

        return $http && $b !== '' && ! preg_match('/^\D{0,20}(10\d\d)\b/', $b) && (stripos($b, 'SUBMITTED') !== false || stripos($b, 'success') !== false || preg_match('/ID\s*[-:]/i', $b));
    }

    /** উত্তরে এরর কোড থাকলে মানেটাও লগে লিখে দেয় */
    public static function explain(string $body): string
    {
        if (preg_match('/\b(10\d\d)\b/', $body, $m) && isset(self::ERRORS[$m[1]])) {
            return trim($body) . ' (' . self::ERRORS[$m[1]] . ')';
        }

        return $body;
    }

    /** অ্যাকাউন্টের বাকি ব্যালেন্স (সেটআপ পেজে দেখাতে) */
    public static function balance(string $apiKey): ?string
    {
        if ($apiKey === '') {
            return null;
        }
        $res = Http::timeout(15)->get(self::BASE . '/miscapi/' . rawurlencode($apiKey) . '/getBalance');

        return $res->successful() ? mb_substr(trim(strip_tags($res->body())), 0, 120) : null;
    }
}

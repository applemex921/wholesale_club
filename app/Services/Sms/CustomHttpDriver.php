<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;

/**
 * যেকোনো SMS প্রোভাইডারের HTTP API (সুপার অ্যাডমিন → সেটআপ → SMS → "অন্য যেকোনো")।
 * প্রোভাইডার যে URL, মেথড ও প্যারামিটার দেয়, সেটাই বসাবেন। প্যারামিটার প্রতি লাইনে key=value (বা & দিয়ে)।
 * প্লেসহোল্ডার: {api_key} {sender_id} {username} {password} {phone} (8801XXXXXXXXX) {phone11} (01XXXXXXXXX)
 *              {phone_plus} (+8801XXXXXXXXX) {message} {type} (unicode/text) {unicode} (1/0)
 * Body: query (URL এ), form (application/x-www-form-urlencoded), json
 * Header: প্রতি লাইনে "Name: value" (যেমন Authorization: Bearer {api_key})
 * Auth: none / basic ({username}:{password}) / bearer ({api_key})
 * সফল চেনা: উত্তরে এই লেখা থাকলে সফল; ফাঁকা থাকলে HTTP 2xx মানেই সফল।
 */
class CustomHttpDriver implements SmsDriver
{
    public function __construct(private array $cfg)
    {
    }

    public function send(string $phone, string $message): array
    {
        if (! $this->cfg['custom_url']) {
            return [false, 'Custom SMS URL সেট করা নেই'];
        }
        $msisdn = \App\Services\SmsService::msisdn($phone);
        $unicode = (bool) ($this->cfg['unicode'] ?? true);
        $map = [
            '{api_key}' => (string) $this->cfg['api_key'],
            '{sender_id}' => (string) $this->cfg['sender_id'],
            '{username}' => (string) ($this->cfg['username'] ?? ''),
            '{password}' => (string) ($this->cfg['password'] ?? ''),
            '{phone}' => $msisdn,
            '{phone11}' => preg_replace('/^88/', '', $msisdn),
            '{phone_plus}' => '+' . $msisdn,
            '{message}' => $message,
            '{type}' => $unicode ? 'unicode' : 'text',
            '{unicode}' => $unicode ? '1' : '0',
        ];
        $params = [];
        foreach (preg_split('/\r\n|\r|\n|&/', (string) $this->cfg['custom_params']) as $pair) {
            if (trim($pair) === '' || ! str_contains($pair, '=')) {
                continue;
            }
            [$k, $v] = explode('=', $pair, 2);
            $params[trim($k)] = strtr(trim($v), $map);
        }
        $headers = [];
        foreach (preg_split('/\r\n|\r|\n/', (string) ($this->cfg['custom_headers'] ?? '')) as $line) {
            if (str_contains($line, ':')) {
                [$k, $v] = explode(':', $line, 2);
                $headers[trim($k)] = strtr(trim($v), $map);
            }
        }

        $http = Http::timeout(20)->withHeaders($headers);
        $http = match ($this->cfg['custom_auth'] ?? 'none') {
            'basic' => $http->withBasicAuth((string) $this->cfg['username'], (string) $this->cfg['password']),
            'bearer' => $http->withToken((string) $this->cfg['api_key']),
            default => $http,
        };
        $url = strtr((string) $this->cfg['custom_url'], array_map('rawurlencode', $map));
        $method = $this->cfg['custom_method'] === 'POST' ? 'POST' : 'GET';
        $body = $this->cfg['custom_body'] ?? 'query';
        $res = match (true) {
            $method === 'GET' => $http->get($url, $params),
            $body === 'json' => $http->asJson()->post($url, $params),
            $body === 'query' => $http->post($url . (str_contains($url, '?') ? '&' : '?') . http_build_query($params)),
            default => $http->asForm()->post($url, $params),
        };
        $ok = $res->successful() && ($this->cfg['custom_success'] === '' || str_contains($res->body(), $this->cfg['custom_success']));

        return [$ok, $res->status() . ' ' . mb_substr($res->body(), 0, 1000)];
    }
}

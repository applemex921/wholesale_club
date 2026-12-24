<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * v6.1 ভিজিটর গোনা (অ্যাডমিন/শপ ম্যানেজার → ভিজিটর রিপোর্ট)।
 * প্রতিটা সাধারণ পেজ দেখা (GET, HTML) visits টেবিলে এক লাইন। অ্যাডমিন প্যানেল, ছবি/ফাইল, AJAX, বট গোনা হয় না।
 * একই ব্রাউজার = একই ভিজিটর (wc_vid কুকি, ২ বছর)। IP সরাসরি রাখা হয় না, শুধু hash।
 */
class TrackVisit
{
    private const BOT = '/bot|crawl|spider|slurp|facebookexternalhit|whatsapp|telegram|preview|curl|wget|python|httpclient|headless|lighthouse|pingdom|uptime/i';

    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        try {
            if (! $this->countable($request, $response)) {
                return $response;
            }
            $vid = (string) $request->cookie('wc_vid');
            if (! preg_match('/^[A-Za-z0-9]{20,40}$/', $vid)) {
                $vid = Str::random(32);
                $response->headers->setCookie(cookie()->forever('wc_vid', $vid, null, null, null, true));
            }
            $ua = (string) $request->userAgent();
            $ref = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);
            $ref = $ref && $ref !== $request->getHost() ? mb_substr($ref, 0, 120) : null;
            $src = $request->query('utm_source') ?: ($request->query('fbclid') ? 'facebook' : ($request->query('gclid') ? 'google' : null));
            if (! $src && $ref) {
                $src = match (true) {
                    str_contains($ref, 'facebook') || str_contains($ref, 'fb.') || str_contains($ref, 'messenger') => 'facebook',
                    str_contains($ref, 'google') => 'google',
                    str_contains($ref, 'youtube') => 'youtube',
                    str_contains($ref, 'bing') => 'bing',
                    str_contains($ref, 'instagram') => 'instagram',
                    str_contains($ref, 'tiktok') => 'tiktok',
                    default => 'other',
                };
            }
            DB::table('visits')->insert([
                'visitor' => $vid,
                'user_id' => $request->user()?->id,
                'path' => mb_substr('/' . ltrim($request->path(), '/'), 0, 255),
                'referrer' => $ref,
                'source' => $src ? mb_substr(Str::lower((string) $src), 0, 60) : ($ref ? 'other' : 'direct'),
                'device' => preg_match('/ipad|tablet/i', $ua) ? 'tablet' : (preg_match('/mobi|android|iphone/i', $ua) ? 'mobile' : 'desktop'),
                'browser' => match (true) {
                    str_contains($ua, 'Edg/') => 'Edge', str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
                    str_contains($ua, 'SamsungBrowser') => 'Samsung', str_contains($ua, 'UCBrowser') => 'UC',
                    str_contains($ua, '; wv)') => 'App (WebView)', str_contains($ua, 'Chrome/') => 'Chrome',
                    str_contains($ua, 'Firefox/') => 'Firefox', str_contains($ua, 'Safari/') => 'Safari', default => 'Other',
                },
                'os' => match (true) {
                    (bool) preg_match('/android/i', $ua) => 'Android', (bool) preg_match('/iphone|ipad|ipod/i', $ua) => 'iOS',
                    (bool) preg_match('/windows/i', $ua) => 'Windows', (bool) preg_match('/mac os/i', $ua) => 'macOS',
                    (bool) preg_match('/linux/i', $ua) => 'Linux', default => 'Other',
                },
                'in_app' => \App\Support\Brand::inApp() || $request->query('source') === 'pwa',
                'ip_hash' => hash('sha256', $request->ip() . config('app.key')),
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // গোনায় সমস্যা হলেও পেজ যেন কখনো না আটকায় (যেমন migrate না করা থাকলে)
        }

        return $response;
    }

    private function countable(Request $request, $response): bool
    {
        if (! $request->isMethod('GET') || $request->ajax() || $request->expectsJson() || $request->prefetch()) {
            return false;
        }
        if ($request->is('admin', 'admin/*', 'up', 'sw.js', 'manifest.webmanifest', 'app-icon/*', 'storage/*', 'build/*', 'robots.txt', 'sitemap.xml', 'csrf-token', 'locations/*', 'locale/*', 'otp-check', '.well-known/*', 'payment/*', 'app/download*', 'livewire/*')) {
            return false;
        }
        if ($response->getStatusCode() !== 200 || ! str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return false;
        }
        if (preg_match(self::BOT, (string) $request->userAgent()) || ! Setting::enabled('analytics_enabled')) {
            return false;
        }
        $u = $request->user();

        return ! ($u && ! $u->isShopkeeper()); // স্টাফ (অ্যাডমিন/ম্যানেজার) নিজেরা গোনা হবে না
    }
}

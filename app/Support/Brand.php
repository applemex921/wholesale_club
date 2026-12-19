<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

/**
 * লোগো/নাম/অ্যাপ বাটনের তথ্য এক জায়গায়।
 * লোগো: সুপার অ্যাডমিন → সেটআপ → ব্র্যান্ডিং থেকে আপলোড; না থাকলে public/images/logo.webp (PNG: logo.png) (ডিফল্ট)।
 */
class Brand
{
    public static function name(): string
    {
        return (string) rescue(fn () => Setting::get('company_name'), 'Wholesale Club', false);
    }

    public static function logo(): string
    {
        $path = rescue(fn () => Setting::get('company_logo'), null, false);

        if (! $path) {
            return asset('images/logo.webp');
        }

        return Storage::disk('public')->url(self::cleanLogoPath($path));
    }

    /**
     * আপলোড করা লোগোর চার কোনার সাদা অংশ বাদ দেওয়া কপি (branding/xxx-clean.png), একবারই তৈরি হয়।
     * আগে আপলোড করা লোগোতেও কাজ করে। তৈরি করা না গেলে আসল লোগোই দেখায়।
     */
    public static function cleanLogoPath(string $path): string
    {
        if (str_ends_with(strtolower($path), '.svg')) {
            return $path;
        }
        $clean = self::cleanName($path);
        $disk = Storage::disk('public');
        if ($disk->exists($clean)) {
            return $clean;
        }
        $ok = rescue(fn () => $disk->exists($path) && \App\Support\LogoCleaner::clean($disk->path($path), $disk->path($clean)), false, false);

        return $ok && $disk->exists($clean) ? $clean : $path;
    }

    public static function cleanName(string $path): string
    {
        return preg_replace('/\.[a-z0-9]+$/i', '', $path) . '-clean.png';
    }

    /** "অ্যাপ নিন" ড্রপডাউনের অপশন: apk (ডাউনলোড), playstore, pwa */
    public static function app(): array
    {
        $empty = ['enabled' => false, 'apk' => null, 'playstore' => null, 'pwa' => false, 'apk_name' => null, 'apk_size' => null, 'version' => null,
            'desktop' => null, 'desktop_name' => null, 'desktop_size' => null, 'desktop_version' => null, 'kit' => false];

        return rescue(fn () => self::inApp() ? $empty : [
            'enabled' => Setting::enabled('app_button_enabled'),
            'apk' => self::appFile('apk') ? route('app.download') : null,
            'apk_name' => Setting::get('app_apk_name'),
            'apk_size' => self::mb(Setting::get('app_apk_size')),
            'version' => Setting::get('app_apk_version'),
            'playstore' => Setting::get('app_playstore_url') ?: null,
            'desktop' => self::appFile('desktop') ? route('app.download.desktop') : (Setting::get('app_desktop_url') ?: null),
            'desktop_name' => self::appFile('desktop') ? Setting::get('app_desktop_name') : null,
            'desktop_size' => self::appFile('desktop') ? self::mb(Setting::get('app_desktop_size')) : null,
            'desktop_version' => Setting::get('app_desktop_version'),
            'pwa' => Setting::enabled('pwa_enabled'),
            'kit' => PwaKit::current() !== null, // ওয়েব অ্যাপ কিট আপলোড করা আছে → "ল্যাপটপ / কম্পিউটারে ইনস্টল" অপশন
        ], $empty, false);
    }

    /** আপলোড করা অ্যাপ ফাইলটা সত্যিই ডিস্কে আছে এবং ওয়েব অ্যাপ কিট zip না — তবেই ডাউনলোড বাটন (নইলে 404 আসত) */
    public static function appFile(string $slot): bool
    {
        $path = (string) Setting::get('app_' . $slot . '_path');

        return $path !== '' && Storage::disk('local')->exists($path) && ! PwaKit::isStoredKit($path);
    }

    private static function mb($bytes): ?string
    {
        return $bytes ? round(((int) $bytes) / 1048576, 1) . ' MB' : null;
    }

    /**
     * সাইটটা কি আমাদের নিজেদের অ্যাপের ভেতরে (APK / ডেস্কটপ WebView) খোলা হয়েছে? তাহলে "অ্যাপ নিন" দেখানো হবে না।
     * চেনার উপায় (যেকোনো একটা মিললেই):
     *   ১. অ্যাপের Start URL এ ?app=1 → একটা কুকি সেভ হয়, পরের সব পেজেও চেনা যায় (?app=0 দিলে বাতিল)
     *   ২. User-Agent এ সেটআপে দেওয়া টোকেন (ডিফল্ট "WholesaleClubApp")
     *   ৩. Android WebView ("; wv)") বা Electron ডেস্কটপ অ্যাপ
     * (হোমস্ক্রিনে ইনস্টল করা PWA তে CSS দিয়ে লুকানো হয় — app.css এর display-mode: standalone)
     */
    public static function inApp(): bool
    {
        $req = request();
        if (in_array($req->query('app'), ['0', '1'], true)) {
            return $req->query('app') === '1'; // কুকি সেভ করে App\Http\Middleware\DetectAppShell
        }
        if ($req->cookie('wc_app') === '1') {
            return true;
        }
        $ua = (string) $req->userAgent();
        $token = trim((string) Setting::get('app_ua_token'));

        return ($token !== '' && stripos($ua, $token) !== false) || str_contains($ua, '; wv)') || stripos($ua, 'Electron/') !== false;
    }
}

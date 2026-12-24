<?php

namespace App\Support;

use App\Models\Setting;

/**
 * v6.1 SEO — সব মেটা ট্যাগ, Open Graph (ফেসবুকে শেয়ারের ছবি/লেখা), গুগল/বিং/ফেসবুক ভেরিফিকেশন, JSON-LD (প্রতিষ্ঠানের তথ্য),
 * Facebook Pixel, Google Analytics 4, Google Tag Manager। সব সেটিং: সুপার অ্যাডমিন → SEO ও ট্র্যাকিং।
 * partials/head.blade.php সব পেজে Seo::head() দিয়ে বসায়। অ্যাডমিন প্যানেল সবসময় noindex, সেখানে Pixel/GA চলে না।
 */
class Seo
{
    public static function isPanel(): bool
    {
        return request()->is('admin', 'admin/*', 'otp-check', 'payment/*');
    }

    /** কোন পাবলিক পেজ (home/login/register/shop) */
    public static function page(): ?string
    {
        $r = request();

        return match (true) {
            $r->routeIs('home') => 'home',
            $r->routeIs('login') => 'login',
            $r->routeIs('register') => 'register',
            $r->routeIs('public.shop', 'public.product') => 'shop',
            default => null,
        };
    }

    public static function siteName(): string
    {
        return (string) (Setting::get('company_name') ?: 'Wholesale Club');
    }

    /** ব্রাউজারের ট্যাবের ও গুগলের টাইটেল */
    public static function title(?string $pageTitle): string
    {
        $page = self::page();
        $custom = $page ? trim((string) Setting::get('seo_' . $page . '_title')) : '';
        if ($custom !== '') {
            return $custom;
        }
        if ($page === 'home' && trim((string) Setting::get('seo_title')) !== '') {
            return trim((string) Setting::get('seo_title'));
        }

        return trim(($pageTitle ? $pageTitle . ' — ' : '') . self::siteName());
    }

    public static function description(?string $pageDesc = null): string
    {
        $page = self::page();
        $d = $pageDesc ?: ($page ? trim((string) Setting::get('seo_' . $page . '_description')) : '');

        return mb_substr(trim($d ?: (string) (Setting::get('seo_description') ?: Setting::get('company_tagline'))), 0, 300);
    }

    public static function image(?string $override = null): string
    {
        if ($override) {
            return $override;
        }
        $og = (string) Setting::get('seo_og_image');

        return $og !== '' ? asset('storage/' . $og) : url(Brand::logo());
    }

    public static function robots(): string
    {
        if (self::isPanel() || ! Setting::enabled('seo_index') || request()->user()) {
            return 'noindex, nofollow';
        }

        return self::page() ? 'index, follow, max-image-preview:large' : 'noindex, follow';
    }

    /** প্রতিষ্ঠানের তথ্য (গুগলের Knowledge panel / রিচ রেজাল্টের জন্য) */
    public static function organizationJson(): string
    {
        $same = array_values(array_filter([Setting::get('seo_facebook'), Setting::get('seo_youtube'), Setting::get('seo_instagram'), Setting::get('seo_twitter'), Setting::get('seo_linkedin')]));
        $data = array_filter([
            '@context' => 'https://schema.org',
            '@type' => Setting::get('seo_org_type') ?: 'Organization',
            'name' => self::siteName(),
            'url' => url('/'),
            'logo' => url(Brand::logo()),
            'image' => self::image(),
            'description' => self::description(),
            'telephone' => Setting::get('company_phone') ?: null,
            'address' => Setting::get('company_address') ? ['@type' => 'PostalAddress', 'streetAddress' => Setting::get('company_address'), 'addressCountry' => 'BD'] : null,
            'sameAs' => $same ?: null,
        ]);
        $site = ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => self::siteName(), 'url' => url('/')];

        return json_encode([$data, $site], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public static function tracking(): bool
    {
        return ! self::isPanel();
    }

    public static function pixelId(): ?string
    {
        $id = trim((string) Setting::get('fb_pixel_id'));

        return Setting::enabled('fb_pixel_enabled') && preg_match('/^\d{6,20}$/', $id) ? $id : null;
    }

    /** একবারের Pixel/GA ইভেন্ট (যেমন Purchase) — পরের পেজে head এ বসে */
    public static function event(string $name, array $data = []): void
    {
        $list = session('px_events', []);
        $list[] = ['n' => $name, 'd' => $data];
        session()->flash('px_events', $list);
    }

    /** SEO পেজে "কী কী বাকি" তালিকা */
    public static function checklist(): array
    {
        $s = fn ($k) => trim((string) Setting::get($k)) !== '';
        $https = str_starts_with((string) config('app.url'), 'https://');

        return [
            [$s('seo_title'), __('হোম পেজের টাইটেল (৫০–৬০ অক্ষর)')],
            [$s('seo_description') && mb_strlen((string) Setting::get('seo_description')) >= 70, __('মেটা ডিসক্রিপশন (১২০–১৬০ অক্ষর)')],
            [$s('seo_og_image'), __('শেয়ারের ছবি (১২০০×৬৩০)')],
            [Setting::enabled('seo_index'), __('গুগলে দেখানো চালু (index)')],
            [$s('seo_google_verify'), __('Google Search Console ভেরিফিকেশন')],
            [$https, __('APP_URL https:// দিয়ে (.env)')],
            [$s('company_phone') && $s('company_address'), __('কোম্পানির ফোন ও ঠিকানা')],
            [$s('seo_facebook'), __('ফেসবুক পেজের লিংক')],
            [Setting::enabled('seo_public_products'), __('পাবলিক প্রোডাক্ট পেজ (/shop) — গুগলে প্রোডাক্ট দেখাবে')],
            [(bool) self::pixelId(), __('Facebook Pixel')],
            [$s('ga4_id') || $s('gtm_id'), __('Google Analytics / Tag Manager')],
        ];
    }
}

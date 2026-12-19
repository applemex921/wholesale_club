<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * প্রতিটা রিকোয়েস্টে সাইটের ভাষা ঠিক করে।
 * ক্রম: সেশনে বাছাই করা ভাষা → লগইন করা ইউজারের users.locale → কুকি → ডিফল্ট English (en)। বাংলা/हिन्दी হেডারের টগল বা দেশ বাছাই থেকে।
 * ভাষা বদলায়: হেডারের বাং/EN টগল (route: locale.switch) আর লগইন পেজের দেশ বাছাই।
 * অনুবাদ ফাইল: lang/en.json, lang/hi.json (বাংলা লেখাটাই কী), lang/{bn,en,hi}/status.php
 */
class SetLocale
{
    public const SUPPORTED = ['bn', 'en', 'hi'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale')
            ?? $request->user()?->locale
            ?? $request->cookie('locale')
            ?? config('app.locale', 'en'); // ডিফল্ট ইংরেজি

        if (! in_array($locale, self::SUPPORTED, true)) {
            $locale = 'en';
        }

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}

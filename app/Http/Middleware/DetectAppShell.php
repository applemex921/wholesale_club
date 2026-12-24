<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * অ্যাপের (APK / ডেস্কটপ WebView) Start URL এ ?app=1 থাকলে "wc_app" কুকি সেভ করে,
 * যাতে লগইনের পরের সব পেজেও "অ্যাপ নিন" বাটন লুকানো থাকে। ?app=0 দিলে কুকি মুছে যায়।
 * কোন পেজে বাটন লুকাবে তার সিদ্ধান্ত: App\Support\Brand::inApp()
 */
class DetectAppShell
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        // v6.1: অ্যাপ (APK/WebView) থেকে ঢুকলে মনে রাখা — পরে ব্রাউজারে "ডাউনলোড" চাপলে "আগেই ইনস্টল করা আছে" জিজ্ঞেস করবে
        $user = $request->user();
        if ($user && \App\Support\Brand::inApp() && (! $user->app_seen_at || $user->app_seen_at->lt(now()->subHours(6)))) {
            rescue(fn () => $user->forceFill(['app_seen_at' => now()])->saveQuietly(), null, false);
        }
        if ($request->has('app') && in_array($request->query('app'), ['0', '1'], true) && method_exists($response, 'withCookie')) {
            $response->withCookie($request->query('app') === '1' ? cookie()->forever('wc_app', '1') : cookie()->forget('wc_app'));
        }

        return $response;
    }
}

<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * নিষ্ক্রিয় থাকলে অটো লগআউট (PDF v1.1): অ্যাডমিন/ম্যানেজার ডিফল্ট ৩০ মিনিট, দোকানদার ১২০ মিনিট।
 * সময় বদলাতে: সুপার অ্যাডমিন → সেটআপ → নিয়ম।
 * "মনে রাখুন" দিয়ে লগইন করলে দোকানদারের ক্ষেত্রে এই টাইমআউট প্রযোজ্য নয়।
 */
class SessionTimeout
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user) {
            $minutes = (int) Setting::get($user->isShopkeeper() ? 'shopkeeper_session_minutes' : 'admin_session_minutes', 60);
            $last = (int) $request->session()->get('last_activity', time());
            $skip = $user->isShopkeeper() && Auth::viaRemember();
            if (! $skip && $minutes > 0 && time() - $last > $minutes * 60) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route($user->isShopkeeper() ? 'login' : 'admin.login')->with('error', __('অনেকক্ষণ নিষ্ক্রিয় ছিলেন, নিরাপত্তার জন্য লগআউট করা হয়েছে।'));
            }
            $request->session()->put('last_activity', time());
        }

        return $next($request);
    }
}

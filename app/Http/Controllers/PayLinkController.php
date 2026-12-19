<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * SMS-এর ছোট পেমেন্ট লিংক /p/{code} (PDF v1.1 A13)।
 * কোড ২৪ ঘণ্টা বৈধ, শুধু যে দোকানদারের জন্য বানানো তার জন্য। লগইন না থাকলে লগইন পেজে নিয়ে যায়,
 * লগইনের পর সরাসরি কিস্তি পেমেন্ট পেজ। অন্য কেউ লিংক খুললে কোনো তথ্য দেখে না।
 */
class PayLinkController extends Controller
{
    public static function make(User $user): string
    {
        $code = Str::random(8);
        Cache::put('paylink.' . $code, $user->id, now()->addDay());

        return route('pay.short', $code);
    }

    public function __invoke(string $code)
    {
        $userId = Cache::get('paylink.' . $code);
        if (! $userId) {
            return redirect()->route('login')->with('error', __('লিংকের মেয়াদ শেষ। লগইন করে কিস্তি পরিশোধ করুন।'));
        }
        $me = auth()->user();
        if ($me && $me->id !== (int) $userId) {
            abort(403);
        }
        if (! $me) {
            session()->put('url.intended', route('pay'));

            return redirect()->route('login');
        }

        return redirect()->route('pay');
    }
}

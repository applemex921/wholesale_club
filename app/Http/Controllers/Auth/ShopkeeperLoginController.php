<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * দোকানদার / সাধারণ কাস্টমারের লগইন (/login)।
 * v6.0: ডিফল্ট মোবাইল + OTP (পাসওয়ার্ড লাগে না, সেটিং otp_login); পাসওয়ার্ড দিয়েও লগইন করা যায়।
 * ৫ বার ভুল হলে ১৫ মিনিট লক (PDF 6.1)।
 * মোবাইল OTP যাচাই না হয়ে থাকলে লগইন না করিয়ে OTP পেজে পাঠায়।
 */
class ShopkeeperLoginController extends Controller
{
    public function show(Request $request)
    {
        return view('auth.login', [
            'countries' => \App\Models\Country::where('is_active', true)->orderBy('id')->get(),
            'selectedCountry' => (int) ($request->session()->get('country_id') ?? old('country_id', 0)),
            'otpLogin' => \App\Models\Setting::enabled('otp_login'),
            'customerOn' => \App\Models\Setting::enabled('customer_enabled'),
            'app' => \App\Support\Brand::app(),
        ]);
    }

    public function login(Request $request, OtpService $otp)
    {
        // v6.0: পাসওয়ার্ড না দিলে (আর OTP লগইন চালু থাকলে) মোবাইলে OTP যায় → OTP বসালেই লগইন
        $otpMode = ! $request->filled('password') && \App\Models\Setting::enabled('otp_login');
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'password' => [$otpMode ? 'nullable' : 'required', 'string'],
            'country_id' => ['nullable', 'integer', 'exists:countries,id'],
        ]);

        $data['phone'] = \App\Support\Phone::normalize($data['phone']);

        // দেশ বাছাই → ভাষা: বাংলাদেশ = বাংলা, ভারত = हिन्दी, বাকি = English (countries.locale কলাম)
        // ভাষা: পেজে যেটা দেখছে সেটাই (ডিফল্ট English; দেশ বাছাই বা বাং/EN টগলে বদলায়)
        $locale = $request->session()->get('locale'); // লগইন পেজে নিজে বাছাই করলে
        if (! empty($data['country_id'])) {
            // নতুন দেশ বাছাই করে সরাসরি সাবমিট করলে সেই দেশের ভাষা; একই দেশ হলে পেজে বাছাই করা ভাষাই থাকবে
            if ((int) $request->session()->get('country_id') !== (int) $data['country_id']) {
                $locale = \App\Models\Country::find($data['country_id'])?->locale ?: 'en';
            }
            $request->session()->put('country_id', (int) $data['country_id']);
        }

        if ($otpMode) {
            return $this->sendLoginOtp($request, $data['phone'], $otp, $locale);
        }

        $key = 'shop-login:' . $data['phone'] . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $minutes = ceil(RateLimiter::availableIn($key) / 60);
            throw ValidationException::withMessages(['phone' => __('অনেকবার ভুল চেষ্টা। :minutes মিনিট পর আবার চেষ্টা করুন।', ['minutes' => $minutes])]);
        }

        $user = User::where('phone', $data['phone'])->where('role', User::ROLE_SHOPKEEPER)->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($key, 15 * 60);
            \App\Models\LoginLog::record($user, $data['phone'], 'shopkeeper', false);
            throw ValidationException::withMessages(['phone' => __('মোবাইল নম্বর বা পাসওয়ার্ড ভুল।')]);
        }
        RateLimiter::clear($key);

        if ($user->status === 'blocked') {
            throw ValidationException::withMessages(['phone' => __('আপনার অ্যাকাউন্ট বন্ধ আছে। অফিসে যোগাযোগ করুন।')]);
        }

        // মোবাইল যাচাই হয়নি → OTP পাঠিয়ে যাচাই পেজে
        if (! $user->phone_verified_at) {
            try {
                $otp->send($user->phone, 'register', $user->id);
            } catch (BusinessException) {
                // ১ মিনিটের মধ্যে আগেই OTP গেছে, সেটাই ব্যবহার করবে
            }
            $request->session()->put(['otp_phone' => $user->phone, 'otp_purpose' => 'register']);

            return redirect()->route('otp.show')->with('success', __('আপনার মোবাইলে OTP পাঠানো হয়েছে।'));
        }

        \App\Models\LoginLog::record($user, $data['phone'], 'shopkeeper', true);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        // বাছাই না করলে ইউজারের আগের পছন্দের ভাষা, সেটাও না থাকলে English
        $locale = $locale ?: ($user->locale ?: 'en');
        $request->session()->put('locale', $locale);
        $user->forceFill(['last_login_at' => now(), 'locale' => $locale])->save();
        cookie()->queue(cookie()->forever('locale', $locale));

        return redirect()->intended(route('dashboard'));
    }

    /** v6.0: মোবাইল নম্বর → OTP (purpose login)। নম্বরে অ্যাকাউন্ট না থাকলে রেজিস্ট্রেশনে পাঠায়। */
    private function sendLoginOtp(Request $request, string $phone, OtpService $otp, ?string $locale)
    {
        $key = 'shop-otp-login:' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            throw ValidationException::withMessages(['phone' => __('অনেকবার চেষ্টা। :minutes মিনিট পর আবার চেষ্টা করুন।', ['minutes' => ceil(RateLimiter::availableIn($key) / 60)])]);
        }
        RateLimiter::hit($key, 15 * 60);

        $user = User::where('phone', $phone)->where('role', User::ROLE_SHOPKEEPER)->first();
        if (! $user) {
            \App\Models\LoginLog::record(null, $phone, 'shopkeeper', false);
            throw ValidationException::withMessages(['phone' => __('এই নম্বরে কোনো অ্যাকাউন্ট নেই। নিচে "রেজিস্ট্রেশন করুন" চাপুন।')]);
        }
        if ($user->status === 'blocked') {
            throw ValidationException::withMessages(['phone' => __('আপনার অ্যাকাউন্ট বন্ধ আছে। অফিসে যোগাযোগ করুন।')]);
        }
        if ($locale) {
            $request->session()->put('locale', $locale);
        }
        $purpose = $user->phone_verified_at ? 'login' : 'register';
        $request->session()->put(['otp_phone' => $user->phone, 'otp_purpose' => $purpose]);
        try {
            $otp->send($user->phone, $purpose, $user->id);
        } catch (BusinessException $e) {
            // ১ মিনিটের মধ্যে আগেই OTP গেছে → সেটাই ব্যবহার করবে (মেসেজসহ OTP পেজে)
            return redirect()->route('otp.show')->with('error', $e->getMessage());
        }

        return redirect()->route('otp.show')->with('success', __('আপনার মোবাইলে OTP পাঠানো হয়েছে।'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shopkeeper\RegisterRequest;
use App\Models\Division;
use App\Models\Setting;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\OtpService;
use App\Services\ShopLocator;
use App\Support\Buyer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * রেজিস্ট্রেশন (v6.0 সহজ): দোকানদার / সাধারণ কাস্টমার → নাম, মোবাইল, ঠিকানা (জেলা/উপজেলা) → OTP → লগইন।
 * অ্যাকাউন্ট সাথে সাথে চালু; ক্রেডিট/কিস্তির জন্য পরে NID জমা + অ্যাডমিন অনুমোদন (App\Services\KycService)।
 * OTP পেজ লগইনেও ব্যবহার হয় (session otp_purpose = register / login)।
 */
class RegisterController extends Controller
{
    public function show(Request $request)
    {
        // প্রথমে দেশ বাছাই (বাছাই করলে /locale/country/{id} ওই দেশের ভাষা সেট করে এখানে ফেরত আনে)
        $countryId = (int) $request->session()->get('country_id', 0);
        $customerOn = Setting::enabled('customer_enabled');
        $type = $customerOn && in_array($request->query('type', old('account_type')), ['shop', 'customer'], true) ? $request->query('type', old('account_type')) : 'shop';

        return view('auth.register', [
            'countries' => \App\Models\Country::where('is_active', true)->orderBy('id')->get(),
            'countryId' => $countryId,
            'divisions' => $countryId ? Division::where('country_id', $countryId)->orderBy('name')->get() : collect(),
            'customerOn' => $customerOn,
            'type' => $type,
        ]);
    }

    /**
     * v6.0 সহজ রেজিস্ট্রেশন → OTP।
     *   দোকানদার: উপজেলা/জেলায় আমাদের শপ না থাকলে অ্যাকাউন্ট খোলা যাবে না।
     *   সাধারণ কাস্টমার: কোনো শর্ত নেই — এলাকার শপ, না থাকলে জেলার, তাও না থাকলে প্রধান (ডিফল্ট) শপ থেকে সার্ভিস।
     */
    public function store(RegisterRequest $request, ShopLocator $locator, OtpService $otp)
    {
        $data = $request->validated();
        $isCustomer = $data['account_type'] === Buyer::CUSTOMER;
        $shops = $locator->forUpazila((int) $data['upazila_id']);
        $shopId = ! empty($data['shop_id']) && $shops->contains('id', (int) $data['shop_id']) ? (int) $data['shop_id'] : $shops->first()?->id;
        if (! empty($data['shop_id']) && ! $shops->contains('id', (int) $data['shop_id'])) {
            return back()->withInput()->withErrors(['shop_id' => __('এই শপ আপনার এলাকার জন্য নয়।')]);
        }
        if (! $shopId && ! $isCustomer) {
            return back()->withInput()->withErrors(['upazila_id' => __('দুঃখিত, আপনার এলাকায় এখনো আমাদের কোনো শপ নেই, তাই দোকানদার অ্যাকাউন্ট খোলা যাবে না। সাধারণ কাস্টমার হিসেবে রেজিস্ট্রেশন করতে পারেন।')]);
        }
        $shopId ??= \App\Models\Shop::where('status', 'active')->orderByDesc('is_default')->orderBy('id')->value('id');

        $user = DB::transaction(function () use ($data, $shopId, $isCustomer) {
            $user = User::create([
                'country_id' => $data['country_id'],
                'locale' => app()->getLocale(),
                'role' => User::ROLE_SHOPKEEPER,
                'account_type' => $data['account_type'],
                'name' => $data['name'],
                'phone' => $data['phone'],
                'password' => Str::random(40), // OTP দিয়ে লগইন; চাইলে পরে "পাসওয়ার্ড ভুলে গেছেন" দিয়ে পাসওয়ার্ড সেট করা যায়
                'status' => 'active',
                'district_id' => $data['district_id'],
                'upazila_id' => $data['upazila_id'],
            ]);
            $user->profile()->create([
                'business_name' => $isCustomer ? $data['name'] : ($data['business_name'] ?? null ?: $data['name']),
                'owner_name' => $data['name'],
                'address' => $data['address'],
                'division_id' => $data['division_id'],
                'district_id' => $data['district_id'],
                'upazila_id' => $data['upazila_id'],
                'shop_id' => $shopId,
                // অ্যাকাউন্ট সাথে সাথে চালু (মেইন ব্যালেন্স/অনলাইনে কেনা যাবে); ক্রেডিট/কিস্তি শুধু NID + অ্যাডমিন অনুমোদনের পর
                'verification_status' => 'approved',
                'verified_at' => now(),
                'terms_accepted_at' => now(),
                'terms_version' => Setting::get('terms_version'),
            ]);

            return $user;
        });

        ActivityLogService::log($isCustomer ? 'customer.registered' : 'shopkeeper.registered', $user);
        $request->session()->put(['otp_phone' => $user->phone, 'otp_purpose' => 'register']);
        try {
            $otp->send($user->phone, 'register', $user->id);
        } catch (\App\Exceptions\BusinessException $e) {
            // SMS যায়নি — OTP পেজে গিয়ে "আবার পাঠান" চাপতে পারবে
            return redirect()->route('otp.show')->with('error', $e->getMessage());
        }

        return redirect()->route('otp.show')->with('success', __('রেজিস্ট্রেশন হয়েছে। মোবাইলে পাঠানো OTP দিয়ে লগইন করুন।'));
    }

    // ---------- OTP যাচাই ----------

    public function otpForm(Request $request)
    {
        if (! $request->session()->has('otp_phone')) {
            return redirect()->route('login');
        }

        return view('auth.verify-otp', ['phone' => $request->session()->get('otp_phone'), 'purpose' => $request->session()->get('otp_purpose', 'register')]);
    }

    public function verifyOtp(Request $request, OtpService $otp, \App\Services\SmsService $sms)
    {
        $request->validate(['code' => ['required', 'digits:6']]);
        $phone = $request->session()->get('otp_phone');
        $purpose = $request->session()->get('otp_purpose') === 'login' ? 'login' : 'register';
        $user = User::where('phone', $phone)->where('role', User::ROLE_SHOPKEEPER)->first();
        if (! $user) {
            return redirect()->route('login');
        }
        if ($user->status === 'blocked') {
            return redirect()->route('login')->withErrors(['phone' => __('আপনার অ্যাকাউন্ট বন্ধ আছে। অফিসে যোগাযোগ করুন।')]);
        }

        $otp->verify($phone, $purpose, $request->input('code')); // ভুল হলে BusinessException → আগের পেজে লাল মেসেজ

        $firstTime = ! $user->phone_verified_at;
        $locale = $request->session()->get('locale') ?: ($user->locale ?: app()->getLocale());
        $user->forceFill(['phone_verified_at' => $user->phone_verified_at ?? now(), 'last_login_at' => now(), 'locale' => $locale])->save();
        $request->session()->forget(['otp_phone', 'otp_purpose']);
        \App\Models\LoginLog::record($user, $phone, 'shopkeeper', true);
        Auth::login($user, true);
        $request->session()->regenerate();
        $request->session()->put('locale', $locale);

        // v6.0: প্রথমবার মোবাইল যাচাই = নতুন অ্যাকাউন্ট → স্বাগতম SMS
        if ($firstTime && Setting::enabled('welcome_sms')) {
            $sms->send($user->phone, \App\Support\SmsText::get('welcome', ['name' => $user->name]), 'welcome', $user->id);
        }

        return redirect()->intended(route('dashboard'))->with('success', $firstTime
            ? ($user->profile?->isApproved() ? __('স্বাগতম! আপনার অ্যাকাউন্ট চালু হয়েছে। এখনই কেনাকাটা শুরু করুন।') : __('মোবাইল যাচাই হয়েছে। অ্যাডমিন আপনার ডকুমেন্ট দেখে অ্যাকাউন্ট অনুমোদন করবেন।'))
            : __('লগইন সফল।'));
    }

    public function resendOtp(Request $request, OtpService $otp)
    {
        $phone = $request->session()->get('otp_phone');
        abort_unless($phone, 404);
        $otp->send($phone, $request->session()->get('otp_purpose') === 'login' ? 'login' : 'register');

        return back()->with('success', __('নতুন OTP পাঠানো হয়েছে।'));
    }
}

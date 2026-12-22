<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\OtpCode;
use Illuminate\Support\Facades\Hash;

/**
 * মোবাইল OTP (PDF 6.1, 6.8)।
 *   send()   → ৬ ডিজিটের কোড বানিয়ে SMS পাঠায়। ডাটাবেসে কোড hash করে রাখে (আসল কোড কোথাও সেভ হয় না)।
 *   verify() → কোড মিলিয়ে দেখে। ৫ মিনিট মেয়াদ, সর্বোচ্চ ৫ বার ভুল, একবার ব্যবহার হলে আর চলবে না।
 * purpose: 'register' (রেজিস্ট্রেশন), 'login' (v6.0 OTP লগইন) বা 'reset' (পাসওয়ার্ড রিসেট)।
 */
class OtpService
{
    public const TTL_MINUTES = 5;
    public const MAX_ATTEMPTS = 5;
    public const RESEND_SECONDS = 60;

    public function __construct(private SmsService $sms)
    {
    }

    public function send(string $phone, string $purpose, ?int $userId = null): void
    {
        $last = OtpCode::where('phone', $phone)->where('purpose', $purpose)->latest('id')->first();
        if ($last && $last->created_at->diffInSeconds(now()) < self::RESEND_SECONDS) {
            throw new BusinessException(__('একটু অপেক্ষা করুন, ১ মিনিট পর আবার OTP চাইতে পারবেন।'));
        }

        // PDF v1.1 A5: নম্বর প্রতি ঘণ্টায় ৫টা / দিনে ১০টা, IP প্রতি ঘণ্টায় ২০টা — SMS বিল বাঁচাতে ও অপব্যবহার ঠেকাতে
        $perHour = OtpCode::where('phone', $phone)->where('created_at', '>=', now()->subHour())->count();
        $perDay = OtpCode::where('phone', $phone)->where('created_at', '>=', now()->subDay())->count();
        $perIp = OtpCode::where('ip', request()->ip())->where('created_at', '>=', now()->subHour())->count();
        if ($perHour >= 5 || $perDay >= 10 || $perIp >= 20) {
            throw new BusinessException(__('অনেকবার OTP চাওয়া হয়েছে। কিছুক্ষণ পর আবার চেষ্টা করুন।'));
        }

        // আগের অব্যবহৃত কোডগুলো বাতিল
        OtpCode::where('phone', $phone)->where('purpose', $purpose)->whereNull('used_at')->update(['used_at' => now()]);

        $code = (string) random_int(100000, 999999);
        OtpCode::create([
            'phone' => $phone,
            'purpose' => $purpose,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::TTL_MINUTES),
            'ip' => request()->ip(),
        ]);

        $company = \App\Models\Setting::get('company_name');
        // OTP সাথে সাথে পাঠানো হয় (queue worker ছাড়াই)। প্রোভাইডার ব্যর্থ হলে sms_logs এ 'failed' + কারণ থাকে।
        $sent = $this->sms->send($phone, \App\Support\SmsText::get('otp', ['code' => $code, 'company' => $company]), 'otp_' . $purpose, $userId, now: true);

        if ($this->sms->isFake()) {
            // SMS প্রোভাইডার সেট করা নেই: কোড কখনো স্ক্রিনে দেখানো হয় না (শুধু ফোনে যাবে)।
            // সুপার অ্যাডমিন টেস্টের জন্য "সেটআপ → SMS → টেস্টের সময় OTP স্ক্রিনে দেখাও" চালু করলে তবেই দেখায়।
            if (\App\Models\Setting::enabled('otp_show_on_screen')) {
                session()->flash('dev_otp', $code);
            } else {
                session()->flash('sms_warning', __('SMS সার্ভিস এখনো চালু হয়নি, তাই কোড ফোনে যায়নি। অনুগ্রহ করে সাপোর্টে যোগাযোগ করুন।'));
            }
        } elseif (! $sent) {
            throw new BusinessException(__('SMS পাঠানো যায়নি। কিছুক্ষণ পর আবার চেষ্টা করুন বা অফিসে যোগাযোগ করুন।'));
        }
    }

    public function verify(string $phone, string $purpose, string $code): void
    {
        $otp = OtpCode::where('phone', $phone)->where('purpose', $purpose)->whereNull('used_at')->latest('id')->first();

        if (! $otp || $otp->expires_at->isPast()) {
            throw new BusinessException(__('OTP এর মেয়াদ শেষ। আবার OTP পাঠান।'));
        }
        if ($otp->attempts >= self::MAX_ATTEMPTS) {
            throw new BusinessException(__('অনেকবার ভুল OTP দেওয়া হয়েছে। আবার OTP পাঠান।'));
        }
        if (! Hash::check(trim($code), $otp->code_hash)) {
            $otp->increment('attempts');
            throw new BusinessException(__('OTP সঠিক নয়।'));
        }

        $otp->update(['used_at' => now()]);
    }
}

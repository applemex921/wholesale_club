<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\OtpService;
use Illuminate\Http\Request;

/**
 * Forgot password (PDF 6.1): মোবাইল নম্বর দিলে OTP যায় → OTP + নতুন পাসওয়ার্ড দিয়ে রিসেট।
 * নম্বর ভুল হলেও একই মেসেজ দেখায়, যাতে কেউ বুঝতে না পারে কোন নম্বরে অ্যাকাউন্ট আছে।
 */
class PasswordResetController extends Controller
{
    public function requestForm()
    {
        return view('auth.forgot-password');
    }

    public function sendOtp(Request $request, OtpService $otp)
    {
        if (! \App\Models\Setting::enabled('otp_reset')) { // v6.1: সুপার অ্যাডমিন বন্ধ রেখেছেন
            return back()->with('error', __('অনলাইনে পাসওয়ার্ড রিসেট এখন বন্ধ। অফিসে যোগাযোগ করুন:') . ' ' . \App\Models\Setting::get('company_phone'));
        }
        $data = $request->validate(['phone' => ['required', 'regex:/^01[3-9][0-9]{8}$/']], ['phone.regex' => 'সঠিক মোবাইল নম্বর দিন।']);
        $user = User::where('phone', $data['phone'])->where('role', User::ROLE_SHOPKEEPER)->first();
        if ($user) {
            $otp->send($user->phone, 'reset', $user->id);
        }
        $request->session()->put('reset_phone', $data['phone']);

        return redirect()->route('password.reset')->with('success', __('এই নম্বরে অ্যাকাউন্ট থাকলে OTP পাঠানো হয়েছে।'));
    }

    public function resetForm(Request $request)
    {
        if (! $request->session()->has('reset_phone')) {
            return redirect()->route('password.request');
        }

        return view('auth.reset-password', ['phone' => $request->session()->get('reset_phone')]);
    }

    public function reset(Request $request, OtpService $otp)
    {
        $request->validate([
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $phone = $request->session()->get('reset_phone');
        $user = User::where('phone', $phone)->where('role', User::ROLE_SHOPKEEPER)->first();

        $otp->verify((string) $phone, 'reset', $request->input('code'));
        abort_unless($user, 404);

        // OTP দিয়ে রিসেট মানে নম্বরও যাচাই হয়ে গেল
        $user->forceFill(['password' => $request->input('password'), 'phone_verified_at' => $user->phone_verified_at ?? now()])->save();
        ActivityLogService::log('shopkeeper.password_reset', $user);
        $request->session()->forget('reset_phone');

        return redirect()->route('login')->with('success', __('পাসওয়ার্ড বদলানো হয়েছে। নতুন পাসওয়ার্ড দিয়ে লগইন করুন।'));
    }
}

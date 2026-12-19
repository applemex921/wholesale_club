<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * অ্যাডমিন ও শপ ম্যানেজারের লগইন (/admin/login)।
 * লগইন থ্রটলিং: ৫ বার ভুল হলে ১৫ মিনিট লক (PDF 6.1)।
 */
class AdminLoginController extends Controller
{
    public function show()
    {
        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string'],
        ]);

        $data['phone'] = \App\Support\Phone::normalize($data['phone']);
        $key = 'admin-login:' . Str::lower($data['phone']) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $minutes = ceil(RateLimiter::availableIn($key) / 60);
            throw ValidationException::withMessages(['phone' => __('অনেকবার ভুল চেষ্টা। :minutes মিনিট পর আবার চেষ্টা করুন।', ['minutes' => $minutes])]);
        }

        $credentials = [
            'phone' => $data['phone'],
            'password' => $data['password'],
            'status' => 'active',
            fn ($q) => $q->whereIn('role', User::STAFF_ROLES),
        ];

        if (! Auth::validate($credentials)) {
            RateLimiter::hit($key, 15 * 60); // ১৫ মিনিট
            \App\Models\LoginLog::record(User::where('phone', $data['phone'])->first(), $data['phone'], 'admin', false);
            throw ValidationException::withMessages(['phone' => __('মোবাইল নম্বর বা পাসওয়ার্ড ভুল।')]);
        }

        RateLimiter::clear($key);
        $user = User::where('phone', $data['phone'])->firstOrFail();

        // সুপার অ্যাডমিনের ২-ধাপ যাচাই (সেটিং admin_2fa = 1): পাসওয়ার্ডের পর ফোনে OTP
        if ($user->isAdmin() && \App\Models\Setting::enabled('admin_2fa')) {
            try {
                app(\App\Services\OtpService::class)->send($user->phone, 'admin_login', $user->id);
            } catch (\App\Exceptions\BusinessException $e) {
                // ১ মিনিটের মধ্যে আগের কোড গেছে — সেটাই চলবে
            }
            $request->session()->put(['2fa_user' => $user->id, '2fa_remember' => $request->boolean('remember')]);

            return redirect()->route('admin.2fa');
        }

        return $this->complete($request, $user, $request->boolean('remember'));
    }

    public function twoFactorForm(Request $request)
    {
        abort_unless($request->session()->has('2fa_user'), 404);

        return view('auth.admin-2fa', ['phone' => User::find($request->session()->get('2fa_user'))?->phone]);
    }

    public function twoFactor(Request $request)
    {
        $request->validate(['code' => ['required', 'digits:6']]);
        $user = User::findOrFail($request->session()->get('2fa_user'));
        try {
            app(\App\Services\OtpService::class)->verify($user->phone, 'admin_login', $request->code);
        } catch (\App\Exceptions\BusinessException $e) {
            throw ValidationException::withMessages(['code' => $e->getMessage()]);
        }
        $remember = (bool) $request->session()->pull('2fa_remember');
        $request->session()->forget('2fa_user');

        return $this->complete($request, $user, $remember);
    }

    private function complete(Request $request, User $user, bool $remember)
    {
        Auth::login($user, $remember);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        \App\Models\LoginLog::record($user, $user->phone, 'admin', true);

        return redirect()->intended(route($user->homeRoute()));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}

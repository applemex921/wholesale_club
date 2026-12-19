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
use App\Support\PrivateImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * দোকানদার রেজিস্ট্রেশন (PDF 6.1):
 *   ফর্ম → ইউজার + প্রোফাইল তৈরি (status=pending, verification=pending) → OTP পাঠানো
 *   → OTP যাচাই হলে phone_verified_at সেট ও লগইন → অ্যাডমিন/ম্যানেজার approve এর অপেক্ষা।
 */
class RegisterController extends Controller
{
    public function show(Request $request)
    {
        // প্রথমে দেশ বাছাই (বাছাই করলে /locale/country/{id} ওই দেশের ভাষা সেট করে এখানে ফেরত আনে)
        $countryId = (int) $request->session()->get('country_id', 0);

        return view('auth.register', [
            'countries' => \App\Models\Country::where('is_active', true)->orderBy('id')->get(),
            'countryId' => $countryId,
            'divisions' => $countryId ? Division::where('country_id', $countryId)->orderBy('name')->get() : collect(),
            'tradeLicenseRequired' => Setting::get('trade_license_required') === '1',
        ]);
    }

    public function store(RegisterRequest $request, ShopLocator $locator, OtpService $otp)
    {
        $data = $request->validated();
        if (! $locator->isAllowed((int) $data['upazila_id'], (int) $data['shop_id'])) {
            return back()->withInput()->withErrors(['shop_id' => __('এই শপ আপনার এলাকার জন্য নয়।')]);
        }

        $photo = PrivateImage::fromUpload($request->file('photo'), 'shopkeepers/photos');
        $nidPhoto = PrivateImage::fromUpload($request->file('nid_photo'), 'shopkeepers/nid');
        $shopPhoto = $request->hasFile('shop_photo') ? PrivateImage::fromUpload($request->file('shop_photo'), 'shopkeepers/shop') : null;

        try {
            $user = DB::transaction(function () use ($data, $photo, $nidPhoto, $shopPhoto) {
                $user = User::create([
                    'country_id' => $data['country_id'],
                    'locale' => app()->getLocale(),
                    'role' => User::ROLE_SHOPKEEPER,
                    'name' => $data['name'],
                    'phone' => $data['phone'],
                    'password' => $data['password'],
                    'status' => 'pending',
                ]);
                $user->profile()->create([
                    'business_name' => $data['business_name'],
                    'owner_name' => $data['name'],
                    'nid_no' => $data['nid_no'],
                    'trade_license_no' => $data['trade_license_no'] ?? null,
                    'address' => $data['address'],
                    'division_id' => $data['division_id'],
                    'district_id' => $data['district_id'],
                    'upazila_id' => $data['upazila_id'],
                    'shop_id' => $data['shop_id'],
                    'photo_path' => $photo,
                    'nid_photo_path' => $nidPhoto,
                    'verification_status' => 'pending',
                    'nid_hash' => \App\Models\ShopkeeperProfile::nidHash($data['nid_no']),
                    'alt_phone' => $data['alt_phone'] ?? null,
                    'guarantor_name' => $data['guarantor_name'] ?? null,
                    'guarantor_phone' => $data['guarantor_phone'] ?? null,
                    'guarantor_relation' => $data['guarantor_relation'] ?? null,
                    'reference_name' => $data['reference_name'] ?? null,
                    'reference_phone' => $data['reference_phone'] ?? null,
                    'shop_photo_path' => $shopPhoto,
                    'shop_lat' => $data['shop_lat'] ?? null,
                    'shop_lng' => $data['shop_lng'] ?? null,
                    'terms_accepted_at' => now(),
                    'terms_version' => \App\Models\Setting::get('terms_version'),
                ]);

                return $user;
            });
        } catch (\Throwable $e) {
            PrivateImage::delete($photo, $nidPhoto, $shopPhoto);
            throw $e;
        }

        ActivityLogService::log('shopkeeper.registered', $user);
        $user->forceFill(['locale' => app()->getLocale()])->save();
        $request->session()->put('otp_phone', $user->phone);
        try {
            $otp->send($user->phone, 'register', $user->id);
        } catch (\App\Exceptions\BusinessException $e) {
            // SMS যায়নি — OTP পেজে গিয়ে "আবার পাঠান" চাপতে পারবে
            return redirect()->route('otp.show')->with('error', $e->getMessage());
        }

        return redirect()->route('otp.show')->with('success', __('রেজিস্ট্রেশন হয়েছে। মোবাইলে পাঠানো OTP দিয়ে নম্বর যাচাই করুন।'));
    }

    // ---------- OTP যাচাই ----------

    public function otpForm(Request $request)
    {
        if (! $request->session()->has('otp_phone')) {
            return redirect()->route('login');
        }

        return view('auth.verify-otp', ['phone' => $request->session()->get('otp_phone')]);
    }

    public function verifyOtp(Request $request, OtpService $otp)
    {
        $request->validate(['code' => ['required', 'digits:6']]);
        $phone = $request->session()->get('otp_phone');
        $user = User::where('phone', $phone)->where('role', User::ROLE_SHOPKEEPER)->first();
        if (! $user) {
            return redirect()->route('login');
        }

        $otp->verify($phone, 'register', $request->input('code')); // ভুল হলে BusinessException → আগের পেজে লাল মেসেজ

        $user->forceFill(['phone_verified_at' => now(), 'last_login_at' => now()])->save();
        $request->session()->forget('otp_phone');
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', __('মোবাইল যাচাই হয়েছে। অ্যাডমিন আপনার ডকুমেন্ট দেখে অ্যাকাউন্ট অনুমোদন করবেন।'));
    }

    public function resendOtp(Request $request, OtpService $otp)
    {
        $phone = $request->session()->get('otp_phone');
        abort_unless($phone, 404);
        $otp->send($phone, 'register');

        return back()->with('success', __('নতুন OTP পাঠানো হয়েছে।'));
    }
}

<?php

namespace App\Http\Controllers\Shopkeeper;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

/**
 * প্রোফাইল দেখা ও পাসওয়ার্ড বদল।
 * NID/ঠিকানা/শপ দোকানদার নিজে বদলাতে পারে না, কারণ এগুলো ভেরিফাই করা তথ্য (অ্যাডমিন বদলাবে)।
 */
class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user()->load('profile.shop', 'profile.upazila.district', 'profile.division', 'creditAccount');

        return view('shopkeeper.profile', compact('user'));
    }

    public function password(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(6)],
        ], ['current_password.current_password' => 'বর্তমান পাসওয়ার্ড ভুল।']);

        $request->user()->update(['password' => $request->password]);
        ActivityLogService::log('shopkeeper.password_changed', $request->user());

        return back()->with('success', __('পাসওয়ার্ড বদলানো হয়েছে।'));
    }
}

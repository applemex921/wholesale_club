<?php

namespace App\Http\Requests\Shopkeeper;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * v6.0 সহজ রেজিস্ট্রেশন: ধরন (দোকানদার / সাধারণ কাস্টমার) + নাম + মোবাইল + ঠিকানা (বিভাগ/জেলা/উপজেলা)।
 * পাসওয়ার্ড/NID/ছবি লাগে না — মোবাইলে OTP দিয়ে লগইন। NID শুধু ক্রেডিট/কিস্তির সময় (ক্রেডিট পেজে)।
 */
class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $types = \App\Models\Setting::enabled('customer_enabled') ? 'shop,customer' : 'shop';

        return [
            'account_type' => ['required', 'in:' . $types],
            'country_id' => ['required', 'integer', 'exists:countries,id'],
            'name' => ['required', 'string', 'max:100'],
            'business_name' => ['nullable', 'string', 'max:150'],
            // v6.1: আগের ভার্সনের অসম্পূর্ণ রেজিস্ট্রেশন (OTP না বসানো, কখনো লগইন করেনি) নম্বর আটকায় না
            'phone' => ['required', 'regex:/^01[3-9][0-9]{8}$/', \Illuminate\Validation\Rule::unique('users', 'phone')->where(fn ($q) => $q->where(fn ($w) => $w->whereNotNull('phone_verified_at')->orWhereNotNull('last_login_at')->orWhere('role', '!=', 'shopkeeper')))],
            'address' => ['required', 'string', 'max:255'],
            'division_id' => ['required', Rule::exists('divisions', 'id')->where('country_id', (int) $this->input('country_id'))],
            'district_id' => ['required', Rule::exists('districts', 'id')->where('division_id', (int) $this->input('division_id'))],
            'upazila_id' => ['required', Rule::exists('upazilas', 'id')->where('district_id', (int) $this->input('district_id'))],
            'shop_id' => ['nullable', 'integer', 'exists:shops,id'],
            'terms' => ['accepted'],
            // v6.1: পাসওয়ার্ড বাছাই (পরে পাসওয়ার্ড বা OTP — দুইভাবেই লগইন)। সুপার অ্যাডমিন বন্ধ রাখলে শুধু OTP।
            'password' => \App\Models\Setting::enabled('register_password') ? ['required', 'string', 'min:6', 'max:100', 'confirmed'] : ['nullable', 'string', 'min:6', 'max:100', 'confirmed'],
        ];
    }

    /** বাংলা অঙ্ক / +880 নম্বর ঠিক করে নেওয়া; ধরন না দিলে দোকানদার */
    protected function prepareForValidation(): void
    {
        $this->merge(($this->filled('phone') ? ['phone' => \App\Support\Phone::normalize($this->input('phone'))] : [])
            + ['account_type' => $this->input('account_type', 'shop')]);
    }

    public function messages(): array
    {
        return [
            'phone.regex' => __('সঠিক মোবাইল নম্বর দিন (যেমন 01712345678)।'),
            'phone.unique' => __('এই মোবাইল নম্বরে আগেই অ্যাকাউন্ট আছে। লগইন করুন।'),
            'terms.accepted' => __('শর্তাবলীতে সম্মতি দিন।'),
            'account_type.in' => __('অ্যাকাউন্টের ধরন বাছাই করুন।'),
            'password.required' => __('একটা পাসওয়ার্ড দিন (কমপক্ষে ৬ অক্ষর)।'),
            'password.min' => __('পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে।'),
            'password.confirmed' => __('দুই ঘরের পাসওয়ার্ড মেলেনি।'),
        ];
    }
}

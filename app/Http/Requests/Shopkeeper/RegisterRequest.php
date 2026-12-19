<?php

namespace App\Http\Requests\Shopkeeper;

use App\Models\Setting;
use Illuminate\Foundation\Http\FormRequest;

/** দোকানদার রেজিস্ট্রেশন ফর্মের ভ্যালিডেশন (PDF 6.1)। */
class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $image = ['image', 'mimes:jpg,jpeg,png,webp', 'max:' . config('wholesale.max_image_kb')];

        return [
            'country_id' => ['required', 'integer', 'exists:countries,id'],
            'name' => ['required', 'string', 'max:100'],
            'business_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'regex:/^01[3-9][0-9]{8}$/', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'address' => ['required', 'string', 'max:255'],
            'division_id' => ['required', \Illuminate\Validation\Rule::exists('divisions', 'id')->where('country_id', (int) $this->input('country_id'))],
            'district_id' => ['required', 'exists:districts,id'],
            'upazila_id' => ['required', 'exists:upazilas,id'],
            'shop_id' => ['required', 'integer', 'exists:shops,id'],
            'nid_no' => ['required', 'regex:/^([0-9]{10}|[0-9]{13}|[0-9]{17})$/'],
            'trade_license_no' => [Setting::get('trade_license_required') === '1' ? 'required' : 'nullable', 'string', 'max:50'],
            'photo' => ['required', ...$image],
            'nid_photo' => ['required', ...$image],
            'terms' => ['accepted'],
            // PDF v1.1 B1: গ্যারান্টর/রেফারেন্স, দোকানের ছবি, লোকেশন
            'alt_phone' => ['nullable', 'regex:/^01[3-9][0-9]{8}$/'],
            'guarantor_name' => [Setting::enabled('require_guarantor') ? 'required' : 'nullable', 'string', 'max:100'],
            'guarantor_phone' => [Setting::enabled('require_guarantor') ? 'required' : 'nullable', 'regex:/^01[3-9][0-9]{8}$/', 'different:phone'],
            'guarantor_relation' => ['nullable', 'string', 'max:50'],
            'reference_name' => ['nullable', 'string', 'max:100'],
            'reference_phone' => ['nullable', 'regex:/^01[3-9][0-9]{8}$/'],
            'shop_photo' => ['nullable', ...$image],
            'shop_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'shop_lng' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }

    /** বাংলা অঙ্ক / +880 নম্বর ঠিক করে নেওয়া */
    protected function prepareForValidation(): void
    {
        $fix = fn ($k) => $this->filled($k) ? [$k => \App\Support\Phone::normalize($this->input($k))] : [];
        $nid = $this->filled('nid_no') ? ['nid_no' => preg_replace('/\D/', '', strtr($this->input('nid_no'), ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']))] : [];
        $this->merge($fix('phone') + $fix('alt_phone') + $fix('guarantor_phone') + $fix('reference_phone') + $nid);
    }

    /** একই NID দিয়ে দ্বিতীয় অ্যাকাউন্ট নয় (PDF v1.1 A4) */
    public function after(): array
    {
        return [function ($v) {
            if ($this->filled('nid_no') && \App\Models\ShopkeeperProfile::where('nid_hash', \App\Models\ShopkeeperProfile::nidHash($this->input('nid_no')))->exists()) {
                $v->errors()->add('nid_no', __('এই NID দিয়ে আগেই একটি অ্যাকাউন্ট খোলা হয়েছে। সমস্যা হলে অফিসে যোগাযোগ করুন।'));
            }
        }];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => __('সঠিক মোবাইল নম্বর দিন (যেমন 01712345678)।'),
            'phone.unique' => __('এই মোবাইল নম্বরে আগেই অ্যাকাউন্ট আছে।'),
            'nid_no.regex' => __('NID নম্বর ১০, ১৩ বা ১৭ ডিজিটের হতে হবে।'),
            'shop_id.required' => __('আপনার এলাকার শপ বেছে নিন।'),
            'photo.max' => __('ছবি ৩ MB এর বেশি হতে পারবে না।'),
            'nid_photo.max' => __('NID ছবি ৩ MB এর বেশি হতে পারবে না।'),
            'terms.accepted' => __('শর্তাবলীতে সম্মতি দিন।'),
            'guarantor_phone.different' => __('গ্যারান্টরের নম্বর আপনার নিজের নম্বর হতে পারবে না।'),
            'guarantor_phone.regex' => __('সঠিক মোবাইল নম্বর দিন (যেমন 01712345678)।'),
            'reference_phone.regex' => __('সঠিক মোবাইল নম্বর দিন (যেমন 01712345678)।'),
            'alt_phone.regex' => __('সঠিক মোবাইল নম্বর দিন (যেমন 01712345678)।'),
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => __('নাম'), 'business_name' => __('দোকানের নাম'), 'phone' => __('মোবাইল'), 'password' => __('পাসওয়ার্ড'),
            'address' => __('ঠিকানা'), 'division_id' => __('বিভাগ'), 'district_id' => __('জেলা'), 'upazila_id' => __('উপজেলা'),
            'nid_no' => __('NID নম্বর'), 'trade_license_no' => __('ট্রেড লাইসেন্স'), 'photo' => __('ছবি'), 'nid_photo' => __('NID ছবি'),
        ];
    }
}

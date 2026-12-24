<?php

namespace App\Http\Requests\Shopkeeper;

use App\Support\ManualProof;
use Illuminate\Foundation\Http\FormRequest;

/**
 * চেকআউট ফর্ম।
 *   items[product_id] = পরিমাণ (চেকআউট পেজেই +/- করা যায়)
 *   payment_type: wallet / gateway (online_gateway: bkash / nagad / card_{id} / sslcommerz / aamarpay / shurjopay / paystation) / manual (বিকাশ/নগদ/রকেট/ব্যাংকে পাঠিয়ে TrxID) / credit
 *   ক্রেডিট: দৈনিক কিস্তি, ছবি (ক্যামেরা বা ফাইল), সিগনেচার, শর্তে সম্মতি বাধ্যতামূলক
 *   coupon_code: ঐচ্ছিক
 */
class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isShopkeeper() ?? false;
    }

    public function rules(): array
    {
        $rules = [
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*' => ['required', 'integer', 'min:0', 'max:100000'],
            'payment_type' => ['required', 'in:wallet,gateway,credit,manual,reward'],
            'online_gateway' => ['nullable', 'string', 'max:30'],
            'coupon_code' => ['nullable', 'string', 'max:30'],
            'client_key' => ['nullable', 'string', 'max:64'],
            'customer_name' => ['required', 'string', 'max:120'],
            'business_name' => [$this->user()?->isCustomer() ? 'nullable' : 'required', 'string', 'max:150'], // v6.0: কাস্টমারের দোকান নেই
            'address' => ['required', 'string', 'max:255'],
            // v6.1 পূর্ণ ডেলিভারি ঠিকানা (না দিলে প্রোফাইলের জেলা/উপজেলা)
            'district_id' => ['nullable', 'integer', 'exists:districts,id'],
            'upazila_id' => ['nullable', 'integer', 'exists:upazilas,id'],
            'house_no' => ['nullable', 'string', 'max:120'],
            'address_note' => ['nullable', 'string', 'max:255'],
            'contact_phone' => ['required', 'regex:/^01[3-9][0-9]{8}$/'],
            'alt_phone' => ['nullable', 'regex:/^01[3-9][0-9]{8}$/'],
            'note' => ['nullable', 'string', 'max:500'],
            'daily_amount' => [\App\Services\InstallmentService::tenorMode() ? 'nullable' : 'required_if:payment_type,credit', 'nullable', 'numeric', 'min:1'],
            'tenor_days' => ['nullable', 'integer', 'min:1', 'max:365'], // v5.0: মেয়াদ না দিলে OrderService "লোনের মেয়াদ বেছে নিন" দেখাবে
            'photo_data' => ['nullable', 'string'],
            'photo_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . config('wholesale.max_image_kb')],
            'signature_data' => ['required_if:payment_type,credit', 'nullable', 'string'],
            'terms' => ['required_if:payment_type,credit'],
        ];
        if ($this->input('payment_type') === 'manual') {
            $rules += ManualProof::rules();
        }

        return $rules;
    }

    public function after(): array
    {
        return [function ($validator) {
            if ($this->input('payment_type') === 'credit' && ! $this->filled('photo_data') && ! $this->hasFile('photo_file')) {
                $validator->errors()->add('photo_data', __('ক্রেডিট অর্ডারে আপনার ছবি তোলা বাধ্যতামূলক।'));
            }
            if ($this->filled('upazila_id') && $this->filled('district_id')
                && (int) \App\Models\Upazila::whereKey($this->input('upazila_id'))->value('district_id') !== (int) $this->input('district_id')) {
                $validator->errors()->add('upazila_id', __('উপজেলাটি বাছাই করা জেলার মধ্যে নেই।'));
            }
            if (! array_filter((array) $this->input('items', []))) {
                $validator->errors()->add('items', __('কমপক্ষে একটি প্রোডাক্ট রাখুন।'));
            }
        }];
    }

    public function messages(): array
    {
        return ManualProof::messages() + [
            'daily_amount.required_if' => __('দৈনিক কিস্তির পরিমাণ বেছে নিন।'),
            'signature_data.required_if' => __('স্ক্রিনে সিগনেচার দিন।'),
            'terms.required_if' => __('শর্তাবলীতে সম্মতি দিন।'),
            'contact_phone.regex' => __('সঠিক মোবাইল নম্বর দিন।'),
            'alt_phone.regex' => __('সঠিক মোবাইল নম্বর দিন।'),
        ];
    }
}

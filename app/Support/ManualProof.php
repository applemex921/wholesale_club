<?php

namespace App\Support;

use App\Exceptions\BusinessException;
use App\Models\PaymentMethod;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * বিকাশ/নগদ/রকেট/ব্যাংক এ টাকা পাঠানোর পর দোকানদারের ফর্ম (চেকআউট, ওয়ালেট টপআপ, কিস্তি — তিন জায়গায় একই):
 *   payment_method_id, trx_id, sender_number, proof (ছবি বা PDF, ≤ ৫ MB, private storage এ)
 */
class ManualProof
{
    public static function rules(string $prefix = ''): array
    {
        return [
            $prefix . 'payment_method_id' => ['required', 'integer', 'exists:payment_methods,id'],
            $prefix . 'trx_id' => ['required', 'string', 'min:4', 'max:40', 'regex:/^[A-Za-z0-9\-]+$/'],
            $prefix . 'sender_number' => ['nullable', 'string', 'max:40'],
            $prefix . 'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ];
    }

    public static function messages(): array
    {
        return [
            'trx_id.required' => __('ট্রানজ্যাকশন আইডি (TrxID) দিন।'),
            'trx_id.regex' => __('TrxID তে শুধু ইংরেজি অক্ষর ও সংখ্যা থাকবে।'),
            'payment_method_id.required' => __('কোন অ্যাকাউন্টে টাকা পাঠিয়েছেন তা বাছাই করুন।'),
            'proof.mimes' => __('প্রুফ হিসেবে ছবি (JPG/PNG/WEBP) বা PDF দিন।'),
        ];
    }

    /** @return array{0: PaymentMethod, 1: string, 2: ?string, 3: ?string} */
    public static function fromRequest(Request $request): array
    {
        $method = PaymentMethod::where('is_active', true)->find($request->integer('payment_method_id'));
        if (! $method) {
            throw new BusinessException(__('এই পেমেন্ট মেথড বর্তমানে বন্ধ আছে।'));
        }
        $path = null;
        if ($request->hasFile('proof')) {
            $file = $request->file('proof');
            $path = $file->storeAs('payment-proofs', Str::uuid() . '.' . $file->extension(), 'local');
        }

        return [$method, (string) $request->input('trx_id'), $request->input('sender_number'), $path];
    }
}

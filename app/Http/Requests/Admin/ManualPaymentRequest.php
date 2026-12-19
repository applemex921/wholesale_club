<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** শপে হাতে ক্যাশ নিলে কিস্তি এন্ট্রি (রিসিপ্ট নং বাধ্যতামূলক) */
class ManualPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('collect', $this->route('plan'));
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:1'],
            'receipt_no' => ['nullable', 'string', 'max:60'], // v1.1: রিসিপ্ট নম্বর এখন অটো (RC-YYYYMM-000001)
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}

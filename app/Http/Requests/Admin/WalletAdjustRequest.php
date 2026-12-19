<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** অ্যাডমিন ম্যানুয়ালি ওয়ালেটে জমা/কর্তন (কারণ বাধ্যতামূলক) */
class WalletAdjustRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isSuperAdmin();
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'in:credit,debit'],
            'amount' => ['required', 'numeric', 'min:1', 'max:10000000'],
            'note' => ['required', 'string', 'max:255'],
        ];
    }
}

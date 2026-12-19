<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ManagerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        $id = $this->route('manager')?->id;

        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^01[3-9]\d{8}$/', Rule::unique('users', 'phone')->ignore($id)],
            'email' => ['nullable', 'email', Rule::unique('users', 'email')->ignore($id)],
            'password' => [$id ? 'nullable' : 'required', Password::min(8)],
            'status' => ['required', 'in:active,blocked'],
        ];
    }

    public function messages(): array
    {
        return ['phone.regex' => __('সঠিক ১১ ডিজিটের মোবাইল নম্বর দিন (01XXXXXXXXX)।')];
    }
}

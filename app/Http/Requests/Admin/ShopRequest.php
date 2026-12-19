<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ShopRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        $id = $this->route('shop')?->id;

        return [
            'name' => ['required', 'string', 'max:150'],
            'division_id' => ['required', 'exists:divisions,id'],
            'district_id' => ['required', 'exists:districts,id'],
            'upazila_id' => ['required', 'exists:upazilas,id'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'manager_user_id' => [
                'nullable',
                Rule::exists('users', 'id')->where('role', 'shop_manager'),
                Rule::unique('shops', 'manager_user_id')->ignore($id)->whereNull('deleted_at'),
            ],
            'is_default' => ['nullable', 'boolean'],
            'status' => ['required', 'in:active,inactive'],
        ];
    }

    public function messages(): array
    {
        return ['manager_user_id.unique' => __('এই ম্যানেজার ইতিমধ্যে অন্য শপে আছে।')];
    }
}

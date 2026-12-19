<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** ক্যাটাগরি তৈরি/এডিট ফর্মের ভ্যালিডেশন */
class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        $id = $this->route('category')?->id;

        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140', 'alpha_dash', Rule::unique('categories', 'slug')->ignore($id)],
            'parent_id' => ['nullable', 'exists:categories,id', Rule::notIn([$id])],
            'status' => ['required', 'in:active,inactive'],
            'icon' => ['nullable', Rule::in(\App\Models\Category::ICONS)],
            'color' => ['nullable', Rule::in(\App\Models\Category::COLORS)],
        ];
    }
}

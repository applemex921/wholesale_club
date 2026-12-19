{{-- ক্যাটাগরি তৈরি/এডিট ফর্ম (একই ফাইল দুই কাজে: $category->exists হলে এডিট) --}}
@extends('layouts.admin')
@section('title', $category->exists ? __('ক্যাটাগরি এডিট') : __('নতুন ক্যাটাগরি'))
@section('content')
<form method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" class="card max-w-xl space-y-3">
    @csrf @if ($category->exists) @method('PUT') @endif
    <div><label class="label">{{ __('নাম *') }}</label><input name="name" value="{{ old('name', $category->name) }}" class="input" required></div>
    <div><label class="label">{{ __('Slug (খালি রাখলে অটো)') }}</label><input name="slug" value="{{ old('slug', $category->slug) }}" class="input"></div>
    <div><label class="label">{{ __('প্যারেন্ট ক্যাটাগরি') }}</label>
        <select name="parent_id" class="input"><option value="">{{ __('— নেই —') }}</option>
            @foreach ($parents as $p)<option value="{{ $p->id }}" @selected(old('parent_id', $category->parent_id) == $p->id)>{{ $p->name }}</option>@endforeach
        </select></div>
    <div><label class="label">{{ __('স্ট্যাটাস') }}</label>
        <select name="status" class="input">
            <option value="active" @selected(old('status', $category->status) === 'active')>{{ __('সক্রিয়') }}</option>
            <option value="inactive" @selected(old('status', $category->status) === 'inactive')>{{ __('নিষ্ক্রিয়') }}</option>
        </select></div>
    {{-- আইকন ও রং: দোকানদারের ড্যাশবোর্ড/ক্যাটাগরি পেজে টাইলে দেখায়। খালি রাখলে নাম দেখে অটো বাছাই হয়। তালিকা: app/Models/Category.php --}}
    <div x-data="{ icon: @js(old('icon', $category->icon)), color: @js(old('color', $category->color)) }" class="space-y-3">
        <div><label class="label">{{ __('আইকন') }}</label>
            <input type="hidden" name="icon" :value="icon">
            <div class="flex flex-wrap gap-2">
                <button type="button" @click="icon = null" class="btn-sm btn" :class="!icon && 'ring-2 ring-brand-500'">{{ __('অটো') }}</button>
                @foreach (\App\Models\Category::ICONS as $ic)
                    <button type="button" @click="icon = '{{ $ic }}'" title="{{ $ic }}" class="btn-icon" :class="icon === '{{ $ic }}' && 'ring-2 ring-brand-500'"><x-icon :name="$ic" class="size-5" /></button>
                @endforeach
            </div></div>
        <div><label class="label">{{ __('রং') }}</label>
            <input type="hidden" name="color" :value="color">
            <div class="flex flex-wrap gap-2">
                <button type="button" @click="color = null" class="btn-sm btn" :class="!color && 'ring-2 ring-brand-500'">{{ __('অটো') }}</button>
                @foreach (\App\Models\Category::COLORS as $c)
                    <button type="button" @click="color = '{{ $c }}'" class="icon-tile tile-{{ $c }} size-9" :class="color === '{{ $c }}' && 'ring-2 ring-offset-2 ring-brand-500'"><x-icon name="layers" class="size-4" /></button>
                @endforeach
            </div></div>
    </div>
    <div class="flex gap-2"><button class="btn-primary">{{ __('সেভ') }}</button><a href="{{ route('admin.categories.index') }}" class="btn">{{ __('বাতিল') }}</a></div>
</form>
@endsection

{{-- কুপন তৈরি/এডিট। নতুন করার সময় "একসাথে অনেক কোড" দিয়ে র‍্যান্ডম কোড বানানো যায়। --}}
@extends('layouts.admin')
@section('title', $coupon->exists ? __('কুপন এডিট') : __('নতুন কুপন'))
@section('content')
<form method="POST" action="{{ $coupon->exists ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}" class="card max-w-3xl grid sm:grid-cols-2 gap-4"
      x-data="{ mode: '{{ old('bulk_count', 1) > 1 ? 'bulk' : 'single' }}', type: '{{ old('type', $coupon->type) }}' }">
    @csrf @if ($coupon->exists) @method('PUT') @endif
    @unless ($coupon->exists)
        <div class="sm:col-span-2 seg w-fit">
            <button type="button" :class="mode === 'single' && 'on'" @click="mode = 'single'">{{ __('একটি কোড') }}</button>
            <button type="button" :class="mode === 'bulk' && 'on'" @click="mode = 'bulk'">{{ __('একসাথে অনেক কোড') }}</button>
        </div>
    @endunless
    <div x-show="mode === 'single'"><label class="label">{{ __('কুপন কোড *') }}</label>
        <input name="code" value="{{ old('code', $coupon->code) }}" class="input font-mono uppercase" maxlength="30" placeholder="WELCOME100" :disabled="mode !== 'single'" :required="mode === 'single'">
        @error('code')<div class="err">{{ $message }}</div>@enderror</div>
    <template x-if="mode === 'bulk'"><div class="grid grid-cols-2 gap-3 sm:col-span-2">
        <div><label class="label">{{ __('কয়টি কোড? (১–৫০০)') }}</label><input type="number" name="bulk_count" value="{{ old('bulk_count', 20) }}" min="2" max="500" class="input" required></div>
        <div><label class="label">{{ __('শুরুতে লেখা (ঐচ্ছিক)') }}</label><input name="prefix" value="{{ old('prefix') }}" maxlength="10" class="input font-mono uppercase" placeholder="EID"></div>
    </div></template>
    <div><label class="label">{{ __('বর্ণনা') }}</label><input name="description" value="{{ old('description', $coupon->description) }}" class="input" maxlength="200" placeholder="{{ __('যেমন: নতুন দোকানদারের জন্য') }}"></div>
    <div><label class="label">{{ __('ছাড়ের ধরন') }}</label>
        <select name="type" x-model="type" class="input"><option value="fixed">{{ __('নির্দিষ্ট টাকা (৳)') }}</option><option value="percent">{{ __('শতাংশ (%)') }}</option></select></div>
    <div><label class="label"><span x-text="type === 'percent' ? {{ Js::from(__('কত % ছাড় *')) }} : {{ Js::from(__('কত টাকা ছাড় *')) }}"></span></label><input type="number" step="0.01" name="value" value="{{ old('value', $coupon->value) }}" class="input" required min="1">@error('value')<div class="err">{{ $message }}</div>@enderror</div>
    <div x-show="type === 'percent'"><label class="label">{{ __('সর্বোচ্চ ছাড় (৳, ঐচ্ছিক)') }}</label><input type="number" step="0.01" name="max_discount" value="{{ old('max_discount', $coupon->max_discount) }}" class="input" min="0"></div>
    <div><label class="label">{{ __('সর্বনিম্ন অর্ডার (৳)') }}</label><input type="number" step="0.01" name="min_order" value="{{ old('min_order', $coupon->min_order) }}" class="input" min="0"></div>
    <div><label class="label">{{ __('কতবার ব্যবহার করা যাবে') }}</label><input type="number" name="usage_limit" value="{{ old('usage_limit', $coupon->usage_limit ?? 1) }}" min="1" class="input" required><div class="text-xs text-slate-500 mt-1">{{ __('১ = শুধু একবার (একজনই ব্যবহার করতে পারবে)') }}</div></div>
    <div><label class="label">{{ __('শুরু (ঐচ্ছিক)') }}</label><input type="datetime-local" name="starts_at" value="{{ old('starts_at', $coupon->starts_at?->format('Y-m-d\TH:i')) }}" class="input"></div>
    <div><label class="label">{{ __('মেয়াদ শেষ (ঐচ্ছিক)') }}</label><input type="datetime-local" name="expires_at" value="{{ old('expires_at', $coupon->expires_at?->format('Y-m-d\TH:i')) }}" class="input">@error('expires_at')<div class="err">{{ $message }}</div>@enderror</div>
    <div class="sm:col-span-2">@include('partials.area-picker', ['model' => $coupon])</div>
    <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" name="is_active" value="1" class="check" @checked(old('is_active', $coupon->is_active))> {{ __('চালু') }}</label>
    @if ($coupon->exists && $coupon->used_count)<div class="sm:col-span-2 alert alert-info">{{ __('এই কোড :count বার ব্যবহার হয়েছে।', ['count' => $coupon->used_count]) }}</div>@endif
    <div class="sm:col-span-2 flex gap-2"><button class="btn-primary">{{ __('সেভ') }}</button><a href="{{ route('admin.coupons.index') }}" class="btn">{{ __('বাতিল') }}</a></div>
</form>
@endsection

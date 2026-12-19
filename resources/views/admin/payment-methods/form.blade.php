{{-- পেমেন্ট অ্যাকাউন্ট তৈরি/এডিট (বিকাশ/নগদ/রকেট নম্বর বা ব্যাংক/কার্ড)। লোগো ও ছবি (যেমন QR কোড) দেওয়া যায়। --}}
@extends('layouts.admin')
@section('title', $method->exists ? __('পেমেন্ট অ্যাকাউন্ট এডিট') : __('নতুন পেমেন্ট অ্যাকাউন্ট'))
@section('content')
<form method="POST" action="{{ $method->exists ? route('admin.payment-methods.update', $method) : route('admin.payment-methods.store') }}" enctype="multipart/form-data"
      class="card max-w-3xl grid sm:grid-cols-2 gap-4" x-data="{ kind: '{{ old('kind', $method->kind) }}' }">
    @csrf @if ($method->exists) @method('PUT') @endif
    <div class="sm:col-span-2 seg w-fit">
        <button type="button" :class="kind === 'mobile' && 'on'" @click="kind = 'mobile'">{{ __('মোবাইল ব্যাংকিং') }}</button>
        <button type="button" :class="kind === 'bank' && 'on'" @click="kind = 'bank'">{{ __('ব্যাংক / কার্ড') }}</button>
    </div>
    <input type="hidden" name="kind" :value="kind">
    <div><label class="label">{{ __('প্রোভাইডার *') }}</label>
        <select name="provider" class="input">@foreach (\App\Models\PaymentMethod::PROVIDERS as $k => [$l, $c])<option value="{{ $k }}" @selected(old('provider', $method->provider) === $k)>{{ __($l) }}</option>@endforeach</select></div>
    <div><label class="label">{{ __('দেখানোর নাম *') }}</label> <input name="name" value="{{ old('name', $method->name) }}" class="input" required maxlength="100" :list="kind === 'bank' ? 'bd-banks' : 'bd-mfs'" :placeholder="kind === 'bank' ? 'Dutch-Bangla Bank' : {{ Js::from(__('বিকাশ পার্সোনাল')) }}">@error('name')<div class="err">{{ $message }}</div>@enderror</div>
    <div><label class="label"><span x-text="kind === 'bank' ? {{ Js::from(__('অ্যাকাউন্ট / কার্ড নম্বর *')) }} : {{ Js::from(__('মোবাইল নম্বর *')) }}"></span></label><input name="account_number" value="{{ old('account_number', $method->account_number) }}" class="input font-mono" required maxlength="60">@error('account_number')<div class="err">{{ $message }}</div>@enderror</div>
    <div><label class="label">{{ __('অ্যাকাউন্টের নাম') }}</label><input name="account_name" value="{{ old('account_name', $method->account_name) }}" class="input" maxlength="150"></div>
    <div x-show="kind === 'mobile'"><label class="label">{{ __('অ্যাকাউন্টের ধরন') }}</label>
        <select name="account_type" class="input"><option value="">—</option>@foreach (['personal' => __('পার্সোনাল (Send Money)'), 'agent' => __('এজেন্ট (Cash In)'), 'merchant' => __('মার্চেন্ট (Payment)')] as $k => $v)<option value="{{ $k }}" @selected(old('account_type', $method->account_type) === $k)>{{ $v }}</option>@endforeach</select></div>
    <div x-show="kind === 'bank'"><label class="label">{{ __('ব্যাংকের নাম') }}</label><input name="bank_name" value="{{ old('bank_name', $method->bank_name) }}" class="input" maxlength="120" list="bd-banks" placeholder="{{ __('টাইপ করুন বা তালিকা থেকে বাছুন') }}"></div>
    <div x-show="kind === 'bank'"><label class="label">{{ __('শাখা') }}</label><input name="branch" value="{{ old('branch', $method->branch) }}" class="input" maxlength="120"></div>
    <div x-show="kind === 'bank'"><label class="label">{{ __('রাউটিং নম্বর') }}</label><input name="routing_no" value="{{ old('routing_no', $method->routing_no) }}" class="input" maxlength="30"></div>
    <div class="sm:col-span-2"><label class="label">{{ __('নির্দেশনা (দোকানদার দেখবে)') }}</label><textarea name="instructions" rows="3" class="input" maxlength="2000" placeholder="{{ __('যেমন: *247# ডায়াল করে Send Money করুন, রেফারেন্সে আপনার মোবাইল নম্বর লিখুন।') }}">{{ old('instructions', $method->instructions) }}</textarea></div>
    <div x-data="filePreview()"><label class="label">{{ __('লোগো (ঐচ্ছিক)') }}</label><input type="file" name="logo" accept="image/*,.svg" class="input" @change="pick">
        <img :src="url || @js($method->logo_path ? $method->logoUrl() : null)" x-show="url || {{ $method->logo_path ? 'true' : 'false' }}" class="mt-2 h-12 rounded" alt="">
        @if ($method->logo_path)<label class="flex items-center gap-2 text-xs mt-1"><input type="checkbox" name="remove_logo" value="1" class="check"> {{ __('লোগো মুছুন') }}</label>@endif</div>
    <div x-data="filePreview()"><label class="label">{{ __('ছবি — যেমন QR কোড (ঐচ্ছিক)') }}</label><input type="file" name="image" accept="image/*" class="input" @change="pick">
        <img :src="url || @js($method->imageUrl())" x-show="url || {{ $method->image_path ? 'true' : 'false' }}" class="mt-2 h-24 rounded" alt="">
        @if ($method->image_path)<label class="flex items-center gap-2 text-xs mt-1"><input type="checkbox" name="remove_image" value="1" class="check"> {{ __('ছবি মুছুন') }}</label>@endif</div>
    <div><label class="label">{{ __('সিরিয়াল') }}</label><input type="number" name="sort" value="{{ old('sort', $method->sort) }}" class="input" min="0"></div>
    <div class="space-y-2 pt-6">
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="require_proof" value="1" class="check" @checked(old('require_proof', $method->require_proof))> {{ __('স্ক্রিনশট/রসিদ বাধ্যতামূলক') }}</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" class="check" @checked(old('is_active', $method->is_active))> {{ __('চালু') }}</label>
    </div>
    <div class="sm:col-span-2 flex gap-2"><button class="btn-primary">{{ __('সেভ') }}</button><a href="{{ route('admin.payment-methods.index') }}" class="btn">{{ __('বাতিল') }}</a></div>
    <datalist id="bd-banks">@foreach (\App\Support\BdBanks::BANKS as $b)<option value="{{ $b }}">@endforeach</datalist>
    <datalist id="bd-mfs">@foreach (\App\Support\BdBanks::MFS as $b)<option value="{{ $b }}">@endforeach</datalist>
</form>
@endsection

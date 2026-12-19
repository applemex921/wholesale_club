{{-- v5.0 সাপ্লায়ার তৈরি/এডিট — লগইন (মোবাইল + পাসওয়ার্ড) ও এলাকা --}}
@extends('layouts.admin')
@section('title', $supplier->exists ? __('সাপ্লায়ার এডিট') : __('নতুন সাপ্লায়ার'))
@section('content')
<form method="POST" action="{{ $supplier->exists ? route('admin.suppliers.update', $supplier) : route('admin.suppliers.store') }}" class="card max-w-3xl grid sm:grid-cols-2 gap-4">
    @csrf @if ($supplier->exists) @method('PUT') @endif
    <div class="sm:col-span-2"><label class="label">{{ __('ব্যবসা / দোকানের নাম *') }}</label><input name="business_name" value="{{ old('business_name', $supplier->business_name) }}" class="input" required maxlength="150">@error('business_name')<div class="err">{{ $message }}</div>@enderror</div>
    <div><label class="label">{{ __('মালিক / যোগাযোগের নাম *') }}</label><input name="name" value="{{ old('name', $supplier->user?->name) }}" class="input" required maxlength="120"></div>
    <div><label class="label">{{ __('মোবাইল (লগইন) *') }}</label><input name="phone" value="{{ old('phone', $supplier->user?->phone) }}" class="input" required placeholder="01XXXXXXXXX" inputmode="numeric">@error('phone')<div class="err">{{ $message }}</div>@enderror</div>
    <div><label class="label">{{ $supplier->exists ? __('নতুন পাসওয়ার্ড (ঐচ্ছিক)') : __('পাসওয়ার্ড *') }}</label><input type="password" name="password" class="input" @required(! $supplier->exists) minlength="8" autocomplete="new-password">@error('password')<div class="err">{{ $message }}</div>@enderror</div>
    <div><label class="label">{{ __('স্ট্যাটাস') }}</label><select name="status" class="input"><option value="active" @selected(old('status', $supplier->status) === 'active')>{{ __('সক্রিয়') }}</option><option value="blocked" @selected(old('status', $supplier->status) === 'blocked')>{{ __('বন্ধ') }}</option></select></div>
    <div class="sm:col-span-2">@include('partials.district-thana', ['district' => $supplier->district_id, 'upazila' => $supplier->upazila_id])</div>
    <div><label class="label">{{ __('আমাদের কোন শপ (ঐচ্ছিক)') }}</label><select name="shop_id" class="input"><option value="">—</option>@foreach ($shops as $sh)<option value="{{ $sh->id }}" @selected((int) old('shop_id', $supplier->shop_id) === $sh->id)>{{ $sh->name }}</option>@endforeach</select></div>
    <div><label class="label">{{ __('ঠিকানা') }}</label><input name="address" value="{{ old('address', $supplier->address) }}" class="input" maxlength="300"></div>
    <div class="sm:col-span-2 flex gap-2"><button class="btn-primary">{{ __('সেভ') }}</button><a href="{{ route('admin.suppliers.index') }}" class="btn">{{ __('বাতিল') }}</a></div>
    <p class="sm:col-span-2 text-xs text-slate-500">{{ __('সাপ্লায়ার /admin/login থেকে এই মোবাইল ও পাসওয়ার্ড দিয়ে নিজের প্যানেলে ঢুকবে: সাপ্লাই অর্ডার, ব্যাংক/বিকাশ/নগদ অ্যাকাউন্ট, পেমেন্ট ও উইথড্র।') }}</p>
</form>
@endsection

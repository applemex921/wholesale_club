{{-- শপ ম্যানেজার তৈরি/এডিট। এডিটে পাসওয়ার্ড খালি রাখলে আগেরটাই থাকে --}}
@extends('layouts.admin')
@section('title', $manager->exists ? __('ম্যানেজার এডিট') : __('নতুন শপ ম্যানেজার'))
@section('content')
<form method="POST" action="{{ $manager->exists ? route('admin.managers.update', $manager) : route('admin.managers.store') }}" class="card max-w-xl space-y-3">
    @csrf @if ($manager->exists) @method('PUT') @endif
    <div><label class="label">{{ __('নাম *') }}</label><input name="name" value="{{ old('name', $manager->name) }}" class="input" required></div>
    <div><label class="label">{{ __('মোবাইল (লগইন আইডি) *') }}</label><input name="phone" value="{{ old('phone', $manager->phone) }}" class="input" placeholder="01XXXXXXXXX" required></div>
    <div><label class="label">{{ __('ইমেইল') }}</label><input type="email" name="email" value="{{ old('email', $manager->email) }}" class="input"></div>
    <div><label class="label">{{ __('পাসওয়ার্ড') }} {{ $manager->exists ? __('(বদলাতে চাইলে)') : '*' }}</label><input type="password" name="password" class="input" {{ $manager->exists ? '' : 'required' }}></div>
    <div><label class="label">{{ __('স্ট্যাটাস') }}</label>
        <select name="status" class="input"><option value="active" @selected(old('status', $manager->status) === 'active')>{{ __('সক্রিয়') }}</option><option value="blocked" @selected(old('status', $manager->status) === 'blocked')>{{ __('ব্লকড') }}</option></select></div>
    <div class="flex gap-2"><button class="btn-primary">{{ __('সেভ') }}</button><a href="{{ route('admin.managers.index') }}" class="btn">{{ __('বাতিল') }}</a></div>
</form>
@endsection

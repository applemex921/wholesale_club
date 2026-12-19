{{-- অ্যাডমিন ইউজার তৈরি/এডিট --}}
@extends('layouts.admin')
@section('title', $admin->exists ? __('অ্যাডমিন এডিট') : __('নতুন অ্যাডমিন'))
@section('content')
<form method="POST" action="{{ $admin->exists ? route('admin.admins.update', $admin) : route('admin.admins.store') }}" class="card grid sm:grid-cols-2 gap-4 max-w-2xl">
    @csrf @if ($admin->exists) @method('PUT') @endif
    @if ($errors->any())<div class="sm:col-span-2 alert alert-error"><div>@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>@endif
    <div><label class="label">{{ __('নাম') }}</label><input name="name" value="{{ old('name', $admin->name) }}" class="input" required></div>
    <div><label class="label">{{ __('মোবাইল (লগইন)') }}</label><input name="phone" value="{{ old('phone', $admin->phone) }}" class="input" required placeholder="01XXXXXXXXX"></div>
    <div><label class="label">{{ __('ইমেইল') }}</label><input type="email" name="email" value="{{ old('email', $admin->email) }}" class="input"></div>
    <div><label class="label">{{ __('পাসওয়ার্ড') }}</label><input type="password" name="password" class="input" @unless ($admin->exists) required @endunless minlength="8" autocomplete="new-password" placeholder="{{ $admin->exists ? __('বদলাতে চাইলে লিখুন') : '' }}"></div>
    <div><label class="label">{{ __('অবস্থা') }}</label><select name="status" class="input"><option value="active" @selected(old('status', $admin->status) === 'active')>{{ __('সক্রিয়') }}</option><option value="blocked" @selected(old('status', $admin->status) === 'blocked')>{{ __('বন্ধ') }}</option></select></div>
    <div class="sm:col-span-2 flex gap-2"><button class="btn-primary">{{ __('সেভ') }}</button><a href="{{ route('admin.admins.index') }}" class="btn">{{ __('বাতিল') }}</a></div>
</form>
@endsection

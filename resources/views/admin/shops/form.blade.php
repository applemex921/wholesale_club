{{-- শপ তৈরি/এডিট। বিভাগ → জেলা → উপজেলা dependent dropdown (resources/js/app.js এর locationPicker) --}}
@extends('layouts.admin')
@section('title', $shop->exists ? __('শপ এডিট') : __('নতুন শপ'))
@section('content')
<form method="POST" action="{{ $shop->exists ? route('admin.shops.update', $shop) : route('admin.shops.store') }}" class="card max-w-2xl grid sm:grid-cols-2 gap-3"
      x-data="locationPicker({ division: '{{ old('division_id', $shop->upazila?->district?->division_id) }}', district: '{{ old('district_id', $shop->upazila?->district_id) }}', upazila: '{{ old('upazila_id', $shop->upazila_id) }}' })">
    @csrf @if ($shop->exists) @method('PUT') @endif
    <div class="sm:col-span-2"><label class="label">{{ __('শপের নাম *') }}</label><input name="name" value="{{ old('name', $shop->name) }}" class="input" required></div>
    <div><label class="label">{{ __('বিভাগ *') }}</label>
        <select name="division_id" x-model="division" @change="loadDistricts()" class="input" required><option value="">{{ __('— বাছাই —') }}</option>
            @foreach ($divisions as $d)<option value="{{ $d->id }}">{{ $d->name_bn }} ({{ $d->name }})</option>@endforeach</select></div>
    <div><label class="label">{{ __('জেলা *') }}</label>
        <select name="district_id" x-model="district" @change="loadUpazilas()" class="input" required><option value="">{{ __('— বাছাই —') }}</option>
            <template x-for="d in districts" :key="d.id"><option :value="d.id" x-text="d.name_bn + ' (' + d.name + ')'" :selected="d.id == district"></option></template></select></div>
    <div><label class="label">{{ __('উপজেলা / থানা *') }}</label>
        <select name="upazila_id" x-model="upazila" class="input" required><option value="">{{ __('— বাছাই —') }}</option>
            <template x-for="u in upazilas" :key="u.id"><option :value="u.id" x-text="u.name_bn + ' (' + u.name + ')'" :selected="u.id == upazila"></option></template></select></div>
    <div><label class="label">{{ __('ফোন') }}</label><input name="phone" value="{{ old('phone', $shop->phone) }}" class="input"></div>
    <div class="sm:col-span-2"><label class="label">{{ __('ঠিকানা') }}</label><input name="address" value="{{ old('address', $shop->address) }}" class="input"></div>
    <div><label class="label">{{ __('শপ ম্যানেজার') }}</label>
        <select name="manager_user_id" class="input"><option value="">{{ __('— নেই —') }}</option>
            @foreach ($managers as $m)<option value="{{ $m->id }}" @selected(old('manager_user_id', $shop->manager_user_id) == $m->id)>{{ $m->name }} ({{ $m->phone }})</option>@endforeach</select></div>
    <div><label class="label">{{ __('স্ট্যাটাস') }}</label>
        <select name="status" class="input"><option value="active" @selected(old('status', $shop->status) === 'active')>{{ __('সক্রিয়') }}</option><option value="inactive" @selected(old('status', $shop->status) === 'inactive')>{{ __('নিষ্ক্রিয়') }}</option></select></div>
    <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" name="is_default" value="1" @checked(old('is_default', $shop->is_default))> {{ __('এই উপজেলার ডিফল্ট শপ (একই উপজেলায় ২টা শপ থাকলে নতুন দোকানদার এখানে যাবে)') }}</label>
    <div class="sm:col-span-2 flex gap-2"><button class="btn-primary">{{ __('সেভ') }}</button><a href="{{ route('admin.shops.index') }}" class="btn">{{ __('বাতিল') }}</a></div>
</form>
@endsection

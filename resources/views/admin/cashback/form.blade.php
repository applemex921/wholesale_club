{{-- ক্যাশব্যাক অফার তৈরি/এডিট --}}
@extends('layouts.admin')
@section('title', $offer->exists ? __('ক্যাশব্যাক অফার এডিট') : __('নতুন ক্যাশব্যাক অফার'))
@section('content')
@php $selected = old('product_ids', $offer->exists ? $offer->products->pluck('id')->all() : []); @endphp
<form method="POST" action="{{ $offer->exists ? route('admin.cashback.update', $offer) : route('admin.cashback.store') }}" class="grid xl:grid-cols-[1fr_360px] gap-5 items-start"
      x-data="{ type: {{ Js::from(old('type', $offer->type)) }}, value: {{ (float) old('value', $offer->value ?? 0) }}, specific: {{ Js::from((bool) old('specific_products', ! $offer->all_products)) }}, scope: {{ Js::from(old('payment_scope', $offer->payment_scope)) }} }">
    @csrf @if ($offer->exists) @method('PUT') @endif
    <div class="card grid sm:grid-cols-2 gap-4">
        @if ($errors->any())<div class="sm:col-span-2 alert alert-error"><x-icon name="circle-alert" class="w-5 h-5" /><div>@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>@endif
        <div><label class="label">{{ __('অফারের নাম *') }}</label><input name="name" value="{{ old('name', $offer->name) }}" class="input" required maxlength="150" placeholder="{{ __('মেইন ব্যালেন্সে কিনলে ৫% ক্যাশব্যাক') }}"></div>
        <div><label class="label">{{ __('ক্যাম্পেইন') }}</label><input name="campaign" value="{{ old('campaign', $offer->campaign) }}" class="input" maxlength="100" placeholder="{{ __('যেমন: ঈদ অফার ২০২৬') }}"></div>
        <div><label class="label">{{ __('ধরন') }}</label><select name="type" x-model="type" class="input"><option value="percent">{{ __('শতাংশ (%)') }}</option><option value="fixed">{{ __('ফিক্সড টাকা (৳)') }}</option></select></div>
        <div><label class="label" x-text="type === 'percent' ? {{ Js::from(__('ক্যাশব্যাক %')) }} : {{ Js::from(__('ক্যাশব্যাক (৳)')) }}"></label><input type="number" step="0.01" min="0.01" name="value" x-model.number="value" class="input" required></div>
        <div x-show="type === 'percent'"><label class="label">{{ __('সর্বোচ্চ ক্যাশব্যাক (৳)') }}</label><input type="number" step="0.01" min="0" name="max_cashback" value="{{ old('max_cashback', $offer->max_cashback) }}" class="input" placeholder="{{ __('সীমা নেই') }}"></div>
        <div><label class="label">{{ __('সর্বনিম্ন কেনা (৳)') }}</label><input type="number" step="0.01" min="0" name="min_purchase" value="{{ old('min_purchase', $offer->min_purchase) }}" class="input"></div>
        <div class="sm:col-span-2"><label class="label">{{ __('কোন কেনাকাটায় খাটবে') }}</label>
            <div class="grid sm:grid-cols-4 gap-2">
                @foreach (['wallet' => __('শুধু মেইন ব্যালেন্স'), 'cash' => __('মেইন ব্যালেন্স + অনলাইন'), 'credit' => __('শুধু ক্রেডিট'), 'all' => __('সব')] as $k => $l)
                    <label class="rounded-xl border-2 p-2.5 text-sm font-semibold text-center cursor-pointer" :class="scope === '{{ $k }}' ? 'border-brand-500 bg-brand-50 dark:bg-brand-500/10' : 'border-slate-200 dark:border-white/10'"><input type="radio" name="payment_scope" value="{{ $k }}" x-model="scope" class="hidden"> {{ $l }}</label>
                @endforeach
            </div>
            <p class="text-xs text-slate-500 mt-1" x-show="scope === 'credit' || scope === 'all'">{{ __('ক্রেডিট কেনার ক্যাশব্যাক তখনই পাবে যখন সেটিংসে “ক্রেডিট কেনায়ও ক্যাশব্যাক” চালু থাকে, আর জমা হবে সব কিস্তি শোধ হলে।') }}</p>
        </div>
        <div><label class="label">{{ __('শুরু') }}</label><input type="datetime-local" name="starts_at" value="{{ old('starts_at', $offer->starts_at?->format('Y-m-d\TH:i')) }}" class="input"></div>
        <div><label class="label">{{ __('শেষ (মেয়াদ)') }}</label><input type="datetime-local" name="ends_at" value="{{ old('ends_at', $offer->ends_at?->format('Y-m-d\TH:i')) }}" class="input"></div>
        <div><label class="label">{{ __('একজন কতবার পাবে') }}</label><input type="number" min="1" name="per_user_limit" value="{{ old('per_user_limit', $offer->per_user_limit) }}" class="input" placeholder="{{ __('সীমা নেই') }}"></div>
        <div><label class="label">{{ __('ক্যাম্পেইনের মোট বাজেট (৳)') }}</label><input type="number" step="0.01" min="0" name="budget" value="{{ old('budget', $offer->budget) }}" class="input" placeholder="{{ __('সীমা নেই') }}"></div>
        <div class="sm:col-span-2 space-y-2">
            <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="specific_products" value="1" class="check" x-model="specific"> {{ __('শুধু নির্দিষ্ট প্রোডাক্টে (প্রোডাক্টভিত্তিক ক্যাশব্যাক)') }}</label>
            <div x-show="specific" class="max-h-64 overflow-y-auto rounded-xl border border-slate-200 dark:border-white/10 p-2 grid sm:grid-cols-2 gap-1">
                @foreach ($products as $pr)
                    <label class="flex items-center gap-2 text-sm p-1.5 rounded-lg hover:bg-slate-50 dark:hover:bg-white/5"><input type="checkbox" name="product_ids[]" value="{{ $pr->id }}" class="check" @checked(in_array($pr->id, $selected))> {{ $pr->name }} <span class="text-xs text-slate-400">{{ $pr->sku }}</span></label>
                @endforeach
            </div>
        </div>
        @include('partials.area-picker', ['model' => $offer])
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" class="check" @checked(old('is_active', $offer->is_active))> {{ __('চালু') }}</label>
    </div>
    <div class="space-y-4 xl:sticky xl:top-24">
        <div class="rounded-3xl p-5 bg-linear-to-br from-violet-600 to-fuchsia-600 text-white">
            <div class="text-sm text-white/80">{{ __('উদাহরণ: ৳১০,০০০ কেনায়') }}</div>
            <div class="text-3xl font-extrabold mt-1">৳<span x-text="(type === 'percent' ? 10000 * value / 100 : value).toLocaleString('en-US')"></span></div>
            <div class="text-xs text-white/80 mt-1">{{ __('ক্যাশব্যাক ডেলিভারির পর ওয়ালেটে (মেইন ব্যালেন্স) জমা হবে') }}</div>
        </div>
        <div class="flex gap-2"><button class="btn-primary flex-1">{{ __('সেভ') }}</button><a href="{{ route('admin.cashback.index') }}" class="btn">{{ __('বাতিল') }}</a></div>
    </div>
</form>
@endsection

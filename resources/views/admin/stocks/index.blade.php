{{-- শপ-ভিত্তিক স্টক তালিকা + স্টক ইন / অ্যাডজাস্ট ফর্ম --}}
@extends('layouts.admin')
@section('title', __('স্টক'))
@section('content')
<div class="grid lg:grid-cols-2 gap-4">
    <form method="POST" action="{{ route('admin.stocks.in') }}" class="card grid grid-cols-2 gap-2">@csrf
        <h3 class="col-span-2 card-title flex items-center gap-2"><x-icon name="circle-plus" class="w-5 h-5 text-emerald-500" /> {{ __('স্টক ইন (নতুন মাল)') }}</h3>
        <select name="shop_id" class="input" required>@foreach ($shops as $s)<option value="{{ $s->id }}" @selected($shopId == $s->id)>{{ $s->name }}</option>@endforeach</select>
        <select name="product_id" class="input" required><option value="">{{ __('প্রোডাক্ট') }}</option>@foreach ($products as $p)<option value="{{ $p->id }}">{{ $p->name }} ({{ $p->sku }})</option>@endforeach</select>
        <input type="number" name="qty" min="1" class="input" placeholder="{{ __('পরিমাণ') }}" required>
        <input type="number" name="unit_cost" step="0.01" min="0" class="input" placeholder="{{ __('কেনা দাম (প্রতি ইউনিট ৳)') }}">
        <input name="supplier" class="input" placeholder="{{ __('কার কাছ থেকে কেনা (সাপ্লায়ার)') }}">
        <input name="invoice_no" class="input" placeholder="{{ __('চালান / মেমো নং') }}">
        <input name="note" class="input" placeholder="{{ __('নোট') }}">
        <button class="btn-primary col-span-2">{{ __('স্টক যোগ') }}</button>
        @feature('mg.purchases')<a href="{{ route('admin.purchases.index', ['shop_id' => $shopId]) }}" class="col-span-2 text-center text-xs text-brand-600 hover:underline">{{ __('ক্রয় হিসাব দেখুন →') }}</a>@endfeature
    </form>
    <form method="POST" action="{{ route('admin.stocks.adjust') }}" class="card grid grid-cols-2 gap-2">@csrf
        <h3 class="col-span-2 card-title flex items-center gap-2"><x-icon name="sliders-horizontal" class="w-5 h-5 text-amber-500" /> {{ __('স্টক অ্যাডজাস্ট (গণনা করে ঠিক করা)') }}</h3>
        <select name="shop_id" class="input" required>@foreach ($shops as $s)<option value="{{ $s->id }}" @selected($shopId == $s->id)>{{ $s->name }}</option>@endforeach</select>
        <select name="product_id" class="input" required><option value="">{{ __('প্রোডাক্ট') }}</option>@foreach ($products as $p)<option value="{{ $p->id }}">{{ $p->name }} ({{ $p->sku }})</option>@endforeach</select>
        <input type="number" name="delta" class="input" placeholder="{{ __('+৫ বা −৩') }}" required>
        <input name="note" class="input" placeholder="{{ __('কারণ (বাধ্যতামূলক)') }}" required>
        <button class="btn col-span-2">{{ __('অ্যাডজাস্ট') }}</button>
    </form>
</div>

<form class="card flex flex-wrap gap-2">
    @if (auth()->user()->isAdmin())
        <select name="shop_id" class="input w-48"><option value="">{{ __('সব শপ') }}</option>@foreach ($shops as $s)<option value="{{ $s->id }}" @selected($shopId == $s->id)>{{ $s->name }}</option>@endforeach</select>
    @endif
    <input name="q" value="{{ request('q') }}" class="input w-48" placeholder="{{ __('প্রোডাক্ট / SKU') }}">
    <label class="flex items-center gap-1 text-sm"><input type="checkbox" name="low" value="1" @checked(request('low'))> {{ __('কম স্টক (≤১০)') }}</label>
    <button class="btn-primary"><x-icon name="funnel" class="w-4 h-4" /> {{ __('ফিল্টার') }}</button>
    <a href="{{ route('admin.stocks.movements', ['shop_id' => $shopId]) }}" class="btn ml-auto">{{ __('স্টক মুভমেন্ট লগ →') }}</a>
</form>

<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>{{ __('শপ') }}</th><th>{{ __('প্রোডাক্ট') }}</th><th>SKU</th><th>{{ __('ক্যাটাগরি') }}</th><th>{{ __('স্টক') }}</th><th>{{ __('রিজার্ভ') }}</th><th>{{ __('উপলব্ধ') }}</th><th>{{ __('আপডেট') }}</th></tr></thead>
        <tbody>
        @forelse ($stocks as $st)
            <tr>
                <td>{{ $st->shop->name }}</td><td>{{ $st->product->name }}</td><td class="text-xs">{{ $st->product->sku }}</td>
                <td>{{ $st->product->category?->name }}</td>
                <td>{{ $st->quantity }} {{ $st->product->unit }}</td>
                <td class="text-amber-600">{{ $st->reserved_qty }}</td>
                <td class="font-semibold {{ $st->isLow() ? 'text-red-600' : 'text-emerald-600' }}">{{ $st->available() }} @if ($st->isLow())<span class="badge bg-rose-50 text-rose-600 dark:bg-rose-500/10">{{ __('কম স্টক') }}</span>@endif</td>
                <td class="text-xs text-slate-500">{{ $st->updated_at->diffForHumans() }}</td>
            </tr>
        @empty <tr><td colspan="8" class="text-center text-slate-500">{{ __('কোনো স্টক নেই') }}</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $stocks->links() }}</div>
</div>
@endsection

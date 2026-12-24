{{-- v6.1 পাবলিক প্রোডাক্ট তালিকা (/shop) — গুগলে র‍্যাংকের জন্য। চালু/বন্ধ: সুপার অ্যাডমিন → SEO ও ট্র্যাকিং --}}
@extends('layouts.public')
@section('title', __('সব প্রোডাক্ট'))
@section('content')
<div class="flex flex-wrap items-end justify-between gap-3">
    <div><h1 class="page-title">{{ trim((string) \App\Models\Setting::get('seo_shop_title')) ?: __('পাইকারি দামে সব প্রোডাক্ট') }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ __('কিনতে লগইন বা রেজিস্ট্রেশন করুন — মেইন ব্যালেন্স, অনলাইন বা কিস্তিতে।') }}</p></div>
    <form class="flex gap-2 w-full sm:w-auto">
        <input name="q" value="{{ request('q') }}" class="input sm:w-64" placeholder="{{ __('প্রোডাক্ট খুঁজুন...') }}">
        <select name="category" class="input w-40"><option value="">{{ __('সব ক্যাটাগরি') }}</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach</select>
        <button class="btn-primary"><x-icon name="search" class="w-4 h-4" /></button>
    </form>
</div>
<div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-4">
    @forelse ($products as $p)
        <a href="{{ route('public.product', [$p->id, \App\Http\Controllers\SeoController::slug($p->name)]) }}" class="card p-3! flex flex-col group hover:-translate-y-1 hover:shadow-xl transition">
            <x-product-gallery :urls="$p->imageUrls()" :alt="$p->name" :size="$p->imgSize()" :fit="$p->img_fit" class="mb-3" />
            <div class="text-[11px] font-semibold uppercase tracking-wide text-brand-600/80">{{ $p->category?->name }}</div>
            <h2 class="font-bold text-sm leading-snug text-slate-900 dark:text-white line-clamp-2 min-h-[2.5em]">{{ $p->name }}</h2>
            @if ($prices)<div class="mt-1 text-brand-600 dark:text-brand-300 font-extrabold"><x-money :amount="$p->salePrice('customer')" /> <span class="text-xs text-slate-500 font-normal">/ {{ $p->unit }}</span></div>@endif
            <span class="mt-2 btn btn-sm justify-center">{{ __('বিস্তারিত') }}</span>
        </a>
    @empty
        <div class="col-span-full card text-center py-14 text-slate-500">{{ __('কোনো প্রোডাক্ট পাওয়া যায়নি।') }}</div>
    @endforelse
</div>
{{ $products->links() }}
@endsection

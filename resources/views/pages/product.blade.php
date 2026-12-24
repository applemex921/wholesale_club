{{-- v6.1 পাবলিক প্রোডাক্ট পেজ — গুগলের Product রিচ রেজাল্ট (JSON-LD), শেয়ারের ছবি = প্রোডাক্টের প্রথম ছবি --}}
@extends('layouts.public')
@section('title', $product->name)
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags((string) $product->description) ?: $product->name . ' — ' . \App\Support\Brand::name(), 160, ''))
@section('meta_image', $product->imageUrl() ? url($product->imageUrl()) : '')
@section('og_type', 'product')
@php
    $price = (string) $product->salePrice('customer');
    $ld = array_filter([
        '@context' => 'https://schema.org', '@type' => 'Product', 'name' => $product->name, 'sku' => $product->sku,
        'description' => strip_tags((string) $product->description) ?: null, 'image' => array_map(fn ($u) => url($u), $product->imageUrls()) ?: null,
        'category' => $product->category?->name, 'brand' => ['@type' => 'Brand', 'name' => \App\Support\Brand::name()],
        'offers' => $prices ? ['@type' => 'Offer', 'priceCurrency' => 'BDT', 'price' => $price, 'availability' => 'https://schema.org/InStock', 'url' => url()->current()] : null,
    ]);
@endphp
@push('jsonld')<script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>@endpush
@push('px')<script>if(window.fbq)fbq('track','ViewContent',{content_ids:[@json((string) $product->id)],content_type:'product',value:{{ (float) $price }},currency:'BDT'});</script>@endpush
@section('content')
<nav class="text-sm text-slate-500"><a href="{{ route('home') }}" class="hover:underline">{{ __('হোম') }}</a> › <a href="{{ route('public.shop') }}" class="hover:underline">{{ __('শপ') }}</a> › <span>{{ $product->name }}</span></nav>
<div class="grid md:grid-cols-2 gap-6 items-start">
    <x-product-gallery :urls="$product->imageUrls()" :alt="$product->name" :size="$product->imgSize()" :fit="$product->img_fit" rounded="rounded-3xl" class="card p-0!" />
    <div class="space-y-4">
        <div class="text-xs font-semibold uppercase tracking-wide text-brand-600">{{ $product->category?->name }}</div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white">{{ $product->name }}</h1>
        @if ($prices)
            <div class="flex items-baseline gap-2"><span class="text-3xl font-extrabold text-brand-600 dark:text-brand-300"><x-money :amount="$price" /></span><span class="text-slate-500">/ {{ $product->unit }}</span>
                @if ($product->originalPrice('customer'))<s class="text-slate-400"><x-money :amount="$product->originalPrice('customer')" /></s>@endif</div>
            <p class="text-xs text-slate-500">{{ __('দোকানদারের পাইকারি দাম লগইন করলে দেখবেন।') }}</p>
        @endif
        @if ($product->description)<div class="card whitespace-pre-line text-slate-700 dark:text-slate-300">{{ $product->description }}</div>@endif
        <div class="flex flex-wrap gap-2">
            <a href="{{ auth()->check() ? route('catalog', ['q' => $product->name]) : route('login') }}" class="btn-primary py-3!"><x-icon name="shopping-cart" class="w-4 h-4" /> {{ __('কিনতে লগইন করুন') }}</a>
            <a href="{{ route('register') }}" class="btn py-3!">{{ __('নতুন অ্যাকাউন্ট') }}</a>
        </div>
    </div>
</div>
@if ($related->isNotEmpty())
    <h2 class="text-lg font-extrabold">{{ __('একই ধরনের প্রোডাক্ট') }}</h2>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        @foreach ($related as $p)
            <a href="{{ route('public.product', [$p->id, \App\Http\Controllers\SeoController::slug($p->name)]) }}" class="card p-3!"><x-product-gallery :urls="$p->imageUrls()" :alt="$p->name" :size="$p->imgSize()" :fit="$p->img_fit" class="mb-2" /><div class="text-sm font-bold line-clamp-2">{{ $p->name }}</div></a>
        @endforeach
    </div>
@endif
@endsection

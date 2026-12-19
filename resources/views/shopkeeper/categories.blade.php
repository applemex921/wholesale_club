{{-- দোকানদার → ক্যাটাগরি: প্রতিটা ক্যাটাগরির আইকন + শপে কতটা প্রোডাক্ট আছে। কন্ট্রোলার: Shopkeeper/AccountController@categories --}}
@extends('layouts.shop')
@section('title', __('ক্যাটাগরি'))
@section('subtitle', __('ক্যাটাগরি বেছে প্রোডাক্ট দেখুন'))
@section('content')
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-4">
    @forelse ($categories as $c)
        <a href="{{ route('catalog', ['category' => $c->id]) }}" class="card text-center hover:-translate-y-1 hover:shadow-xl hover:border-brand-200 transition">
            <span class="icon-tile tile-{{ $c->colorName() }} w-16! h-16! rounded-2xl! mx-auto"><x-icon :name="$c->iconName()" class="w-8! h-8!" /></span>
            <div class="mt-4 font-bold text-slate-900 dark:text-white truncate">{{ $c->name }}</div>
            <div class="mt-1 text-xs text-slate-500">{{ __(':count টি প্রোডাক্ট', ['count' => $c->products_count]) }}</div>
        </a>
    @empty
        <div class="col-span-full card text-center text-slate-500 py-12">{{ __('কোনো ক্যাটাগরি নেই') }}</div>
    @endforelse
</div>
@endsection

{{-- v6.1 সুপার অ্যাডমিন: প্রোডাক্টের ছবি কত বড়/কোন আকারে দেখাবে, অটো স্লাইড (কন্ট্রোলার: Admin/SiteController@display) --}}
@extends('layouts.admin')
@section('title', __('প্রোডাক্টের ছবির সাইজ'))
@section('subtitle', __('ক্যাটালগ, ফোনের হোম আর পাবলিক শপে প্রোডাক্টের ছবি কেমন দেখাবে'))
@section('content')
<form method="POST" action="{{ route('admin.display.update') }}" class="grid lg:grid-cols-[1fr_340px] gap-5 items-start"
      x-data="{ ratio: {{ Js::from($v['product_img_ratio']) }}, fit: {{ Js::from($v['product_img_fit']) }}, size: {{ Js::from($v['product_card_size']) }} }">
    @csrf @method('PUT')
    <div class="space-y-5">
        <div class="card space-y-4">
            <div class="card-title">{{ __('ছবির আকার') }}</div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                @foreach (['square' => ['চারকোনা ১:১', 'aspect-square'], 'portrait' => ['লম্বা ৪:৫', 'aspect-[4/5]'], 'landscape' => ['চওড়া ৪:৩', 'aspect-[4/3]'], 'wide' => ['বেশি চওড়া ১৬:৯', 'aspect-video']] as $k => [$l, $a])
                    <label class="cursor-pointer"><input type="radio" name="product_img_ratio" value="{{ $k }}" x-model="ratio" class="peer sr-only">
                        <span class="block rounded-2xl border-2 border-slate-200 dark:border-white/10 p-3 text-center text-sm font-semibold peer-checked:border-brand-500 peer-checked:bg-brand-50 dark:peer-checked:bg-brand-500/15">
                            <span class="block mx-auto w-16 {{ $a }} rounded-lg bg-linear-to-br from-brand-200 to-violet-300 mb-2"></span>{{ __($l) }}</span></label>
                @endforeach
            </div>
            <div class="grid sm:grid-cols-2 gap-3">
                <label class="cursor-pointer"><input type="radio" name="product_img_fit" value="cover" x-model="fit" class="peer sr-only"><span class="block rounded-2xl border-2 border-slate-200 dark:border-white/10 p-3 text-sm peer-checked:border-brand-500 peer-checked:bg-brand-50 dark:peer-checked:bg-brand-500/15"><b>{{ __('পুরো ঘর ভরে') }}</b><span class="block text-xs text-slate-500">{{ __('ছবির কিনারা একটু কেটে যেতে পারে') }}</span></span></label>
                <label class="cursor-pointer"><input type="radio" name="product_img_fit" value="contain" x-model="fit" class="peer sr-only"><span class="block rounded-2xl border-2 border-slate-200 dark:border-white/10 p-3 text-sm peer-checked:border-brand-500 peer-checked:bg-brand-50 dark:peer-checked:bg-brand-500/15"><b>{{ __('পুরো ছবি দেখাবে') }}</b><span class="block text-xs text-slate-500">{{ __('কিছু কাটবে না, পাশে ফাঁকা থাকতে পারে') }}</span></span></label>
            </div>
        </div>
        <div class="card space-y-4">
            <div class="card-title">{{ __('প্রোডাক্ট কার্ডের সাইজ') }}</div>
            <div class="grid grid-cols-3 gap-3">
                @foreach (['small' => ['ছোট', 'ফোনে ২টা, বড় স্ক্রিনে ৬টা'], 'medium' => ['মাঝারি', 'ফোনে ২টা, বড় স্ক্রিনে ৫টা'], 'large' => ['বড়', 'ফোনে ১–২টা, বড় স্ক্রিনে ৪টা']] as $k => [$l, $d])
                    <label class="cursor-pointer"><input type="radio" name="product_card_size" value="{{ $k }}" x-model="size" class="peer sr-only"><span class="block rounded-2xl border-2 border-slate-200 dark:border-white/10 p-3 text-center text-sm peer-checked:border-brand-500 peer-checked:bg-brand-50 dark:peer-checked:bg-brand-500/15"><b>{{ __($l) }}</b><span class="block text-[11px] text-slate-500">{{ __($d) }}</span></span></label>
                @endforeach
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div><label class="label">{{ __('আপলোডের সময় ছবি সর্বোচ্চ কত px') }}</label><input type="number" min="600" max="2000" step="100" name="product_img_max" value="{{ $v['product_img_max'] }}" class="input"><div class="text-xs text-slate-500 mt-1">{{ __('বড় দিলে ছবি বেশি পরিষ্কার, কিন্তু পেজ একটু ধীরে খোলে। ১০০০–১৪০০ ভালো।') }}</div></div>
                <div><label class="label">{{ __('অটো স্লাইড — কত সেকেন্ড পরপর') }}</label><input type="number" step="0.1" min="0.6" max="6" name="product_img_speed" value="{{ $v['product_img_speed'] }}" class="input"></div>
            </div>
            <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="product_img_autoplay" value="1" class="toggle" @checked($v['product_img_autoplay'] === '1')> {{ __('মাউস / আঙুল রাখলে ছবিগুলো অটো স্লাইড হবে (ফোনে কার্ড স্ক্রিনে এলে নিজে নিজে)') }}</label>
        </div>
    </div>
    <div class="card space-y-3 lg:sticky lg:top-24">
        <div class="card-title">{{ __('এমন দেখাবে') }}</div>
        <div class="card p-3!">
            <div class="rounded-2xl overflow-hidden bg-slate-100 dark:bg-white/5" :class="{ square: 'aspect-square', portrait: 'aspect-[4/5]', landscape: 'aspect-[4/3]', wide: 'aspect-video' }[ratio]">
                <img src="{{ asset('images/3d/shopping_bags.webp') }}" alt="" class="w-full h-full" :class="fit === 'contain' ? 'object-contain p-1' : 'object-cover'">
            </div>
            <div class="mt-2 text-sm font-bold">{{ __('নমুনা প্রোডাক্ট') }}</div>
        </div>
        <button class="btn-primary w-full">{{ __('সেভ করুন') }}</button>
    </div>
</form>
@endsection

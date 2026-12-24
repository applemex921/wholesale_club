{{--
| v6.1 প্রোডাক্টের ছবি (ক্যাটালগ, ফোনের হোম, পাবলিক শপ পেজ — সব জায়গায় একই নিয়ম)
|   • মাউস রাখলে / আঙুল দিয়ে চেপে ধরলে ছবিগুলো অটো স্লাইড হয়, সরালে প্রথম ছবিতে ফেরে
|   • ফোনে কার্ড স্ক্রিনের মাঝখানে এলে নিজে নিজে স্লাইড হয়; আঙুলে সোয়াইপ করেও বদলানো যায়
|   • ছবির আকার (চারকোনা/লম্বা/চওড়া) আর "পুরো ঘর ভরবে / পুরো ছবি দেখাবে" — অ্যাডমিন → ব্যবসার নিয়ম → প্রোডাক্টের ছবি
| ব্যবহার: <x-product-gallery :urls="$p->imageUrls()" :alt="$p->name"> ...ব্যাজ... </x-product-gallery>
--}}
@props(['urls' => [], 'alt' => '', 'rounded' => 'rounded-2xl', 'icon' => null, 'size' => null, 'fit' => null])
@php
    $S = \App\Models\Setting::class;
    $ratio = ['square' => 'aspect-square', 'portrait' => 'aspect-[4/5]', 'landscape' => 'aspect-[4/3]', 'wide' => 'aspect-video'][$S::get('product_img_ratio', 'square')] ?? 'aspect-square';
    $fit = ($fit ?? $S::get('product_img_fit', 'cover')) === 'contain' ? 'object-contain p-1' : 'object-cover';
    // v6.1: প্রোডাক্টের নিজস্ব মাপ (W × H) দেওয়া থাকলে সেই আকারে
    $sizeStyle = '';
    if (is_array($size) && count($size) === 2 && $size[0] > 0 && $size[1] > 0) {
        $ratio = '';
        $sizeStyle = 'aspect-ratio: ' . (int) $size[0] . ' / ' . (int) $size[1] . ';';
    }
    $auto = $S::enabled('product_img_autoplay');
    $speed = max(0.6, min(6, (float) $S::get('product_img_speed', 1.2)));
    $urls = array_values($urls);
@endphp
<div @if ($sizeStyle) style="{{ $sizeStyle }}" @endif {{ $attributes->merge(['class' => "relative $ratio $rounded overflow-hidden bg-linear-to-br from-slate-50 to-brand-50/60 dark:from-white/[.03] dark:to-brand-500/10 select-none"]) }}
     x-data="productGallery({{ count($urls) }}, {{ $auto ? 'true' : 'false' }}, {{ $speed }})"
     @mouseenter="enter" @mouseleave="leave" @touchstart.passive="ts" @touchend="te" @touchcancel="te">
    @if (count($urls))
        <div class="flex h-full transition-transform duration-500 ease-out" :style="`transform: translateX(-${i * 100}%)`">
            @foreach ($urls as $k => $u)
                <img src="{{ $u }}" alt="{{ $alt }}" class="w-full h-full shrink-0 {{ $fit }}" loading="lazy" draggable="false">
            @endforeach
        </div>
    @else
        <div class="h-full grid place-items-center text-slate-300">{{ $icon ?? '' }}@unless ($icon)<x-icon name="package" class="w-10 h-10" />@endunless</div>
    @endif
    {{ $slot }}
    @if (count($urls) > 1)
        <div class="absolute bottom-2 inset-x-0 flex justify-center gap-1.5">
            @foreach ($urls as $k => $u)
                <button type="button" @click.stop.prevent="go({{ $k }})" class="h-1.5 rounded-full transition-all duration-300" :class="i === {{ $k }} ? 'w-5 bg-white' : 'w-1.5 bg-white/60'" aria-label="{{ __('ছবি') }} {{ $k + 1 }}"></button>
            @endforeach
        </div>
        <span class="absolute bottom-2 right-2 inline-flex items-center gap-1 rounded-full bg-black/45 px-1.5 py-0.5 text-[10px] font-bold text-white pointer-events-none"><x-icon name="images" class="w-3 h-3" /> {{ count($urls) }}</span>
    @endif
</div>

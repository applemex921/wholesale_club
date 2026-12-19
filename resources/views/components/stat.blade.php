{{--
| স্ট্যাট কার্ড (ড্যাশবোর্ডের ছোট কার্ডগুলো)।
| <x-stat label="আজকের অর্ডার" icon="clipboard-list" color="blue" :href="route(...)">
|     12        ← মান (slot)
|     <x-slot:hint>...</x-slot:hint>   ← নিচের ছোট লেখা/লিংক (ঐচ্ছিক)
| </x-stat>
| i3d="clipboard" দিলে Lucide আইকনের বদলে 3D আইকন টাইল দেখায়।
| color: blue / green / amber / violet / cyan / orange / red / indigo
--}}
@props(['label', 'icon' => 'circle-dot', 'color' => 'blue', 'href' => null, 'i3d' => null])
<div {{ $attributes->merge(['class' => "stat-card glow-{$color} group"]) }}>
    @if ($i3d)
        {{-- 3D আইকন: বাঁয়ে টাইল, পাশে লেবেল (ড্যাশবোর্ডের ডিজাইন) --}}
        <div class="relative z-10 flex items-center gap-3">
            <span class="i3d-tile"><x-i3d :name="$i3d" /></span>
            <div class="stat-label">{{ $label }}</div>
        </div>
    @else
    <div class="relative z-10 flex items-start justify-between gap-3">
        <div class="stat-label">{{ $label }}</div>
        <span class="icon-tile tile-{{ $color }}"><x-icon :name="$icon" /></span>
    </div>
    @endif
    <div class="relative z-10 stat-value">{{ $slot }}</div>
    @isset($hint)
        <div class="relative z-10 stat-hint">{{ $hint }}</div>
    @elseif ($href)
        <a href="{{ $href }}" class="relative z-10 mt-2 inline-flex items-center gap-1 text-xs font-semibold text-brand-600 dark:text-brand-300 hover:gap-1.5 transition-all">{{ __('বিস্তারিত') }} <x-icon name="arrow-right" class="w-3.5 h-3.5" /></a>
    @endisset
</div>

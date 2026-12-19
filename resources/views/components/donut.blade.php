{{--
| গোল চার্ট (হিরো ব্যানারের ক্রেডিট %)। ব্যবহার: <x-donut :pct="52" label="বাকি আছে" />
| light = true → সাদা ব্যাকগ্রাউন্ডের কার্ডে ব্যবহারের রং
--}}
@props(['pct' => 0, 'label' => '', 'size' => 132, 'light' => false])
@php
    $pct = max(0, min(100, (int) $pct));
    $r = 52; $c = 2 * M_PI * $r; $dash = $c * $pct / 100;
    $gid = 'dg' . uniqid();
@endphp
<div {{ $attributes->merge(['class' => 'relative shrink-0']) }} style="width: {{ $size }}px; height: {{ $size }}px">
    <svg viewBox="0 0 120 120" class="w-full h-full -rotate-90">
        <defs>
            <linearGradient id="{{ $gid }}" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0%" stop-color="{{ $light ? '#6366f1' : '#fde68a' }}" />
                <stop offset="100%" stop-color="{{ $light ? '#c026d3' : '#f472b6' }}" />
            </linearGradient>
        </defs>
        <circle cx="60" cy="60" r="{{ $r }}" fill="none" stroke="{{ $light ? 'rgb(148 163 184 / .2)' : 'rgb(255 255 255 / .18)' }}" stroke-width="12" />
        <circle cx="60" cy="60" r="{{ $r }}" fill="none" stroke="url(#{{ $gid }})" stroke-width="12" stroke-linecap="round"
                stroke-dasharray="{{ $dash }} {{ $c }}" />
    </svg>
    <div class="absolute inset-0 grid place-items-center text-center">
        <div>
            <div class="text-2xl font-extrabold leading-none {{ $light ? 'text-slate-900 dark:text-white' : 'text-white' }}">{{ $pct }}%</div>
            @if ($label)<div class="mt-1 text-[11px] {{ $light ? 'text-slate-500' : 'text-white/75' }}">{{ $label }}</div>@endif
        </div>
    </div>
</div>

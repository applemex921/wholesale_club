{{--
| প্রফেশনাল লাইন আইকন (Lucide)। ব্যবহার: <x-icon name="truck" class="w-5 h-5" />
| সব আইকনের তালিকা: resources/icons/lucide.php (নতুন আইকন সেখানে যোগ করুন)।
--}}
@props(['name', 'stroke' => 2])
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $stroke }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes->merge(['class' => 'w-5 h-5 shrink-0']) }}>{!! \App\Support\Icon::svg($name) !!}</svg>

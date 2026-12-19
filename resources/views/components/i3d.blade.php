{{--
| 3D আইকন (Microsoft Fluent Emoji 3D, MIT লাইসেন্স) — public/images/3d/*.webp
| ব্যবহার: <x-i3d name="shopping_cart" class="w-10 h-10" />
| নতুন আইকন: github.com/microsoft/fluentui-emoji থেকে PNG নামিয়ে 128px webp করে ওই ফোল্ডারে রাখুন।
--}}
@props(['name'])
<img src="{{ asset('images/3d/' . $name . '.webp') }}" alt="" width="64" height="64" loading="lazy" decoding="async" draggable="false" {{ $attributes->merge(['class' => 'w-8 h-8 shrink-0 select-none']) }}>

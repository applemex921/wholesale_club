{{-- সাইডবারের লোগো + নাম। লোগো বদলাতে: সুপার অ্যাডমিন → সেটআপ → লোগো ও নাম --}}
<a href="{{ $href }}" class="flex items-center gap-3 min-w-0">
    <img src="{{ \App\Support\Brand::logo() }}" alt="{{ \App\Support\Brand::name() }}" class="w-12 h-12 object-contain drop-shadow-lg" width="48" height="48">
    <span class="min-w-0">
        <span class="block text-white font-extrabold text-[17px] leading-tight truncate">{{ \App\Support\Brand::name() }}</span>
        <span class="block text-xs text-slate-400 truncate">{{ $subtitle }}</span>
    </span>
</a>

{{--
| হেডারের ঘণ্টা (🔔) + ড্রপডাউন। কোন নোটিফিকেশন দেখাবে তা ঠিক হয়:
| app/View/Composers/PanelComposer.php ($notifications)
--}}
<div x-data="{ open: false }" class="relative">
    <button type="button" @click="open = !open" class="btn-icon relative" title="{{ __('নোটিফিকেশন') }}">
        <x-icon name="bell" class="w-[18px] h-[18px]" />
        @if (count($notifications))
            <span class="absolute top-2 right-2.5 w-2 h-2 rounded-full bg-rose-500 ring-2 ring-white dark:ring-slate-800"></span>
        @endif
    </button>
    <div x-show="open" x-cloak x-transition.origin.top.right @click.outside="open = false"
         class="absolute right-0 mt-2 w-80 max-w-[calc(100vw-2rem)] card p-0! overflow-hidden z-50">
        <div class="flex items-center justify-between px-4 py-3 border-b border-slate-100 dark:border-white/10">
            <div class="font-bold text-slate-900 dark:text-white">{{ __('নোটিফিকেশন') }}</div>
            @if (count($notifications))<span class="count-badge bg-rose-500 text-white">{{ count($notifications) }}</span>@endif
        </div>
        <div class="max-h-96 overflow-y-auto divide-y divide-slate-100 dark:divide-white/5">
            @forelse ($notifications as [$icon, $color, $title, $sub, $url])
                <a href="{{ $url }}" class="flex gap-3 px-4 py-3 hover:bg-slate-50 dark:hover:bg-white/5">
                    <span class="icon-tile tile-{{ $color }} w-9! h-9! rounded-lg!"><x-icon :name="$icon" class="w-4! h-4!" /></span>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $title }}</span>
                        <span class="block text-xs text-slate-500 dark:text-slate-400 truncate">{{ $sub }}</span>
                    </span>
                </a>
            @empty
                <div class="px-4 py-10 text-center text-sm text-slate-500">
                    <x-icon name="bell-ring" class="w-8 h-8 mx-auto mb-2 opacity-40" />
                    {{ __('নতুন কোনো নোটিফিকেশন নেই') }}
                </div>
            @endforelse
        </div>
    </div>
</div>

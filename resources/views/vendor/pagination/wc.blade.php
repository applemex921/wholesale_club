{{-- পেজিনেশন (পেজ নম্বর বাটন)। ডিজাইন বদলাতে এই ফাইল। AppServiceProvider এ ডিফল্ট করা আছে। --}}
@if ($paginator->hasPages())
    <nav role="navigation" class="flex flex-wrap items-center justify-between gap-3 pt-2">
        <div class="text-xs text-slate-500">
            @if (method_exists($paginator, 'total'))
                {{ __('মোট :total টির মধ্যে :from–:to', ['total' => $paginator->total(), 'from' => $paginator->firstItem(), 'to' => $paginator->lastItem()]) }}
            @endif
        </div>
        <div class="flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="btn-icon w-9! h-9! opacity-40"><x-icon name="chevron-left" class="w-4 h-4" /></span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn-icon w-9! h-9!"><x-icon name="chevron-left" class="w-4 h-4" /></a>
            @endif

            @isset($elements)
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="px-2 text-slate-400">…</span>
                    @endif
                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span class="w-9 h-9 grid place-items-center rounded-xl text-sm font-bold text-white bg-linear-to-r from-brand-600 to-violet-600 shadow">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="w-9 h-9 grid place-items-center rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">{{ $page }}</a>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            @endisset

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn-icon w-9! h-9!"><x-icon name="chevron-right" class="w-4 h-4" /></a>
            @else
                <span class="btn-icon w-9! h-9! opacity-40"><x-icon name="chevron-right" class="w-4 h-4" /></span>
            @endif
        </div>
    </nav>
@endif

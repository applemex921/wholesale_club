{{-- প্রোডাক্ট ক্যাটালগ: শুধু নিজের শপে স্টক আছে এমন প্রোডাক্ট। সার্চ + ক্যাটাগরি ফিল্টার + পেজিনেশন --}}
@extends('layouts.shop')
@section('title', __('প্রোডাক্ট'))
@section('content')
<form class="card flex flex-col sm:flex-row gap-2">
    <div class="relative flex-1">
        <x-icon name="search" class="w-[18px] h-[18px] absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
        <input name="q" value="{{ request('q') }}" class="input pl-11!" placeholder="{{ __('প্রোডাক্টের নাম বা SKU দিয়ে খুঁজুন') }}">
    </div>
    <select name="category" class="input sm:w-56">
        <option value="">{{ __('সব ক্যাটাগরি') }}</option>
        @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach
    </select>
    <button class="btn-primary"><x-icon name="funnel" class="w-4 h-4" /> {{ __('খুঁজুন') }}</button>
</form>
@if ($categories->count())
<div class="flex gap-2 overflow-x-auto pb-1 scroll-thin">
    <a href="{{ route('catalog', array_filter(['q' => request('q')])) }}" class="shrink-0 inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-semibold border {{ ! request('category') ? 'bg-linear-to-r from-brand-600 to-violet-600 text-white border-transparent' : 'bg-white dark:bg-slate-800 border-slate-200 dark:border-white/10' }}"><x-icon name="boxes" class="w-4 h-4" /> {{ __('সব') }}</a>
    @foreach ($categories as $c)
        <a href="{{ route('catalog', array_filter(['category' => $c->id, 'q' => request('q')])) }}" class="shrink-0 inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-semibold border {{ request('category') == $c->id ? 'bg-linear-to-r from-brand-600 to-violet-600 text-white border-transparent' : 'bg-white dark:bg-slate-800 border-slate-200 dark:border-white/10' }}"><x-icon :name="$c->iconName()" class="w-4 h-4" /> {{ $c->name }}</a>
    @endforeach
</div>
@endif

@if ($byDistrict)
<div class="flex flex-wrap items-center gap-2 text-sm">
    <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-200 px-3 py-1 font-semibold"><x-icon name="map-pin" class="w-4 h-4" /> {{ $district ? __(':d জেলার প্রোডাক্ট', ['d' => $district->label]) : __('আপনার জেলা সেট করা নেই') }}</span>
    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-200 px-3 py-1 font-semibold"><x-icon name="globe" class="w-4 h-4" /> {{ __('+ সারা বাংলাদেশের প্রোডাক্ট') }}</span>
</div>
@endif

@unless ($hasShop)
    <div class="card text-center text-slate-600">{{ __('আপনার এলাকার কোনো শপ নির্ধারিত নেই। অফিসে যোগাযোগ করুন।') }}</div>
@endunless

<div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5 gap-4">
    @forelse ($products as $p)
        @php $stock = (int) $p->stocks->first()?->available(); @endphp
        @php $urls = $p->imageUrls(); $off = $p->discountBadge(); $orig = $p->originalPrice(); @endphp
        <div class="card p-3! flex flex-col group relative hover:shadow-[0_18px_40px_-18px_rgba(79,70,229,.45)] hover:-translate-y-1 transition duration-300">
            <div class="relative aspect-square rounded-2xl mb-3 overflow-hidden bg-linear-to-br from-slate-50 to-brand-50/60 dark:from-white/[.03] dark:to-brand-500/10 select-none"
                 x-data="productGallery({{ count($urls) }})" @mouseenter="enter" @mouseleave="leave" @mousemove="move" @touchstart.passive="ts" @touchend="te">
                @if (count($urls))
                    <div class="flex h-full transition-transform duration-500 ease-out" :style="`transform: translateX(-${i * 100}%)`">
                        @foreach ($urls as $k => $u)
                            <img src="{{ $u }}" alt="{{ $p->name }}" class="w-full h-full shrink-0 object-cover group-hover:scale-[1.04] transition duration-500" loading="lazy" draggable="false">
                        @endforeach
                    </div>
                @else
                    <div class="h-full grid place-items-center"><span class="icon-tile tile-{{ $p->category?->colorName() ?? 'indigo' }} w-16! h-16! rounded-2xl!"><x-icon :name="$p->category?->iconName() ?? 'package'" class="w-8! h-8!" /></span></div>
                @endif
                <div class="pointer-events-none absolute inset-x-0 bottom-0 h-14 bg-linear-to-t from-black/35 to-transparent opacity-0 group-hover:opacity-100 transition"></div>
                <div class="absolute top-2 inset-x-2 flex flex-wrap items-start justify-between gap-1 pointer-events-none">
                    <span class="badge backdrop-blur {{ $stock > 10 ? 'bg-emerald-500/90' : 'bg-amber-500/90' }} text-white">{{ __('স্টক:') }} {{ $stock }}</span>
                    @if ($off)<span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-extrabold text-white bg-linear-to-r from-rose-500 to-orange-500 shadow-lg shadow-rose-500/30"><x-icon name="tag" class="w-3 h-3" /> -{{ $off }}%</span>@endif
                </div>
                @if (count($urls) > 1)
                    <div class="absolute bottom-2 inset-x-0 flex justify-center gap-1.5">
                        @foreach ($urls as $k => $u)
                            <button type="button" @click.stop="go({{ $k }})" class="h-1.5 rounded-full transition-all duration-300" :class="i === {{ $k }} ? 'w-5 bg-white' : 'w-1.5 bg-white/60'" aria-label="{{ __('ছবি') }} {{ $k + 1 }}"></button>
                        @endforeach
                    </div>
                    <span class="absolute bottom-2 right-2 inline-flex items-center gap-1 rounded-full bg-black/45 px-1.5 py-0.5 text-[10px] font-bold text-white"><x-icon name="images" class="w-3 h-3" /> {{ count($urls) }}</span>
                @endif
            </div>
            <div class="text-[11px] font-semibold uppercase tracking-wide text-brand-600/80 dark:text-brand-300/80">{{ $p->category?->name }}</div>
            <div class="font-bold text-sm leading-snug text-slate-900 dark:text-white line-clamp-2 min-h-[2.5em]">{{ $p->name }}</div>
            @php $moq = max(1, (int) $p->min_order_qty); @endphp
            <div class="mt-1 mb-3 flex items-baseline flex-wrap gap-x-1.5">
                <span class="text-brand-600 dark:text-brand-300 font-extrabold text-lg"><x-money :amount="$p->salePrice()" /></span>
                <span class="text-xs text-slate-500">/ {{ $p->unit }}</span>
                @if ($orig)<s class="text-xs text-slate-400"><x-money :amount="$orig" /></s>@endif
                @if ($off)<span class="w-full text-[11px] font-semibold text-emerald-600">{{ __('সাশ্রয়:') }} <x-money :amount="\App\Support\Money::sub($orig, $p->salePrice())" /></span>@endif
            </div>
            @if ($moq > 1)<div class="-mt-2 mb-2 text-[11px] text-amber-600">{{ __('সর্বনিম্ন অর্ডার: :qty', ['qty' => $moq]) }}</div>@endif
            <div class="mt-auto space-y-1.5" x-data="{ q: {{ $moq }} }">
                <div class="flex gap-1">
                    <div class="inline-flex items-center rounded-xl border border-slate-200 dark:border-white/10 overflow-hidden shrink-0">
                        <button type="button" class="w-7 h-9 grid place-items-center hover:bg-slate-50 dark:hover:bg-white/5" @click="q = Math.max({{ $moq }}, q - {{ max(1, (int) $p->qty_step) }})"><x-icon name="minus" class="w-3.5 h-3.5" /></button>
                        <input type="number" x-model.number="q" min="{{ $moq }}" max="{{ $stock }}" class="w-9 h-9 text-center text-sm font-bold bg-transparent outline-none [appearance:textfield]" aria-label="{{ __('পরিমাণ') }}">
                        <button type="button" class="w-7 h-9 grid place-items-center hover:bg-slate-50 dark:hover:bg-white/5" @click="q = Math.min({{ $stock }}, q + {{ max(1, (int) $p->qty_step) }})"><x-icon name="plus" class="w-3.5 h-3.5" /></button>
                    </div>
                    <form method="POST" action="{{ route('cart.add') }}" class="flex-1 flex">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $p->id }}"><input type="hidden" name="qty" :value="q">
                        <button class="btn flex-1 px-2! py-2! text-brand-700! dark:text-brand-200! border-brand-200!" title="{{ __('কার্টে যোগ করুন') }}"><x-icon name="shopping-cart" class="w-4 h-4" /> <span class="hidden sm:inline">{{ __('কার্টে') }}</span></button>
                    </form>
                </div>
                @feature('sk.buy_now')
                    <form method="POST" action="{{ route('checkout.buy-now') }}">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $p->id }}"><input type="hidden" name="qty" :value="q">
                        <button class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl py-2 text-sm font-bold text-white bg-linear-to-r from-orange-500 via-pink-500 to-fuchsia-600 shadow-[0_8px_20px_-8px_rgba(236,72,153,.7)] hover:brightness-110 transition"><x-icon name="zap" class="w-4 h-4" /> {{ __('এখনই কিনুন') }}</button>
                    </form>
                @endfeature
            </div>
        </div>
    @empty
        <div class="col-span-full card text-center py-14">
            <x-icon name="package-open" class="w-12 h-12 mx-auto text-slate-300" />
            @if (! request('q') && ! request('category') && $byDistrict)
                <div class="mt-3 inline-flex items-center gap-2 rounded-full bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-200 px-4 py-1.5 font-bold">{{ __('Unavailable — পাওয়া যাচ্ছে না') }}</div>
                <div class="mt-2 text-slate-500">{{ $district ? __(':d জেলায় এখন কোনো প্রোডাক্ট নেই। শীঘ্রই আসছে।', ['d' => $district->label]) : __('আপনার জেলায় এখন কোনো প্রোডাক্ট নেই।') }}</div>
            @else
                <div class="mt-3 text-slate-500">{{ __('কোনো প্রোডাক্ট পাওয়া যায়নি।') }}</div>
            @endif
        </div>
    @endforelse
</div>
{{ $products->links() }}
@endsection

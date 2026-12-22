{{-- প্রোডাক্ট তালিকা (সার্চ, ক্যাটাগরি ফিল্টার, পেজিনেশন) --}}
@extends('layouts.admin')
@section('title', __('প্রোডাক্ট'))
@section('content')
<div class="flex flex-wrap gap-2 justify-between">
    <form class="flex flex-wrap gap-2">
        <input name="q" value="{{ request('q') }}" class="input w-48" placeholder="{{ __('নাম / SKU') }}">
        <select name="category_id" class="input w-44"><option value="">{{ __('সব ক্যাটাগরি') }}</option>
            @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category_id') == $c->id)>{{ $c->name }}</option>@endforeach</select>
        <select name="audience" class="input w-44"><option value="">{{ __('সব ক্রেতা') }}</option>@foreach (\App\Models\Product::audienceLabels() as $k => $lbl)@continue($k === 'all')<option value="{{ $k }}" @selected(request('audience') === $k)>{{ $lbl }}</option>@endforeach<option value="all" @selected(request('audience') === 'all')>{{ __('সবার জন্য') }}</option></select>
        <select name="status" class="input w-36"><option value="">{{ __('সব স্ট্যাটাস') }}</option><option value="active" @selected(request('status')==='active')>{{ __('সক্রিয়') }}</option><option value="inactive" @selected(request('status')==='inactive')>{{ __('নিষ্ক্রিয়') }}</option></select>
        @if (auth()->user()->isShopManager() || auth()->user()->isZonalManager())<label class="flex items-center gap-1 text-sm"><input type="checkbox" name="mine" value="1" class="check" @checked(request('mine'))> {{ __('শুধু আমার যোগ করা') }}</label>
        @else<select name="added_by" class="input w-44"><option value="">{{ __('সবার যোগ করা') }}</option><option value="managers" @selected(request('added_by') === 'managers')>{{ __('শপ ম্যানেজারের যোগ করা') }}</option></select>@endif
        @if (auth()->user()->isAdmin())
            <select name="district_id" class="input w-40"><option value="">{{ __('সব জেলা') }}</option>@foreach (\App\Models\District::orderBy('name')->get() as $d)<option value="{{ $d->id }}" @selected(request('district_id') == $d->id)>{{ $d->label }}</option>@endforeach</select>
        @endif
        <button class="btn-primary"><x-icon name="search" class="w-4 h-4" /> {{ __('খুঁজুন') }}</button>
    </form>
    @if (auth()->user()->isAdmin() || auth()->user()->isZonalManager() || \App\Support\Features::on('mg.product_add'))<a href="{{ route('admin.products.create') }}" class="btn-primary">{{ __('+ নতুন প্রোডাক্ট') }}</a>@endif
</div>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>{{ __('ছবি') }}</th><th>{{ __('নাম') }}</th><th>SKU</th><th>{{ __('ক্যাটাগরি') }}</th><th>{{ __('দাম (ছাড়সহ)') }}</th><th>{{ __('ইউনিট') }}</th><th>{{ __('স্ট্যাটাস') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($products as $p)
            <tr>
                <td><div class="relative w-12 h-12">@if ($p->imageUrl())<img src="{{ $p->imageUrl() }}" class="w-12 h-12 object-cover rounded-lg">@else<div class="w-12 h-12 bg-slate-100 dark:bg-white/5 rounded-lg"></div>@endif
                    @if ($p->images_count > 1)<span class="absolute -bottom-1 -right-1 rounded-full bg-slate-900/80 text-white text-[10px] font-bold px-1.5">{{ $p->images_count }}</span>@endif</div></td>
                <td>{{ $p->name }}@if ($p->shop_id)<div class="text-[11px] text-violet-600">{{ __('যোগ করেছে') }}: {{ $p->creator?->name }} · {{ $p->ownerShop?->name }}</div>@endif @if ($p->cost_price !== null)<div class="text-[11px] text-slate-500">{{ __('শেষ কেনা দাম') }}: <x-money :amount="$p->cost_price" /></div>@endif
                    <div class="text-[11px] {{ $p->isNationwide() ? 'text-emerald-600' : 'text-brand-600' }}"><x-icon name="map-pin" class="w-3 h-3 inline" /> {{ $p->areaLabel(2) }}@if ($p->supplier) · <x-icon name="store" class="w-3 h-3 inline" /> {{ $p->supplier->business_name }}@endif</div></td><td class="text-xs">{{ $p->sku }}</td><td>{{ $p->category?->name }}</td>
                <td class="whitespace-nowrap"><span class="font-bold"><x-money :amount="$p->salePrice('shop')" /></span>
                    @if ($p->audience === 'shop')<div><span class="badge bg-amber-100 text-amber-700">{{ __('শুধু দোকানদার') }}</span></div>@elseif ($p->audience === 'customer')<div><span class="badge bg-sky-100 text-sky-700">{{ __('শুধু সাধারণ কাস্টমার') }}</span></div>@endif
                    @if ($p->audience !== 'shop' && $p->customer_price !== null)<div class="text-[11px] text-sky-600">{{ __('কাস্টমার') }}: <x-money :amount="$p->salePrice('customer')" /></div>@endif
                    @if ((float) $p->discount_percent > 0)<div class="text-xs"><s class="text-slate-400"><x-money :amount="$p->basePrice('shop')" /></s> <span class="badge bg-rose-500 text-white">-{{ $p->discountBadge() }}%</span></div>@endif</td><td>{{ $p->unit }}</td><td><x-status :value="$p->status" /></td>
                <td class="whitespace-nowrap">
                    @if (! auth()->user()->isAdmin() && (int) $p->created_by === auth()->id() && \App\Support\Features::on('mg.product_add'))
                        <a href="{{ route('admin.products.edit', $p) }}" class="btn btn-sm">{{ __('এডিট') }}</a>
                    @endif
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.products.edit', $p) }}" class="btn btn-sm">{{ __('এডিট') }}</a>
                        <form method="POST" action="{{ route('admin.products.destroy', $p) }}" class="inline">@csrf @method('DELETE')
                            <button class="btn btn-sm text-red-600" onclick="return confirm({{ Js::from(__('ডিলিট করবেন?')) }})">{{ __('ডিলিট') }}</button></form>
                    @endif
                </td>
            </tr>
        @empty <tr><td colspan="8" class="text-center text-slate-500">{{ __('কোনো প্রোডাক্ট নেই') }}</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $products->links() }}</div>
</div>
@endsection

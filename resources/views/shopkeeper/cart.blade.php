{{-- কার্ট: পরিমাণ বদলানো, মুছে ফেলা, চেকআউটে যাওয়া --}}
@extends('layouts.shop')
@section('title', __('কার্ট'))
@section('content')
@if ($lines->isEmpty())
    <div class="card text-center space-y-4 py-14!">
        <span class="icon-tile tile-violet w-16! h-16! rounded-2xl! mx-auto"><x-icon name="shopping-cart" class="w-8! h-8!" /></span>
        <div class="text-slate-600">{{ __('কার্ট খালি।') }}</div>
        <a href="{{ route('catalog') }}" class="btn-primary"><x-icon name="shopping-bag" class="w-4 h-4" /> {{ __('প্রোডাক্ট দেখুন') }}</a>
    </div>
@else
    <div class="card overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>{{ __('প্রোডাক্ট') }}</th><th>{{ __('দাম') }}</th><th>{{ __('পরিমাণ') }}</th><th>{{ __('মোট') }}</th><th></th></tr></thead>
            <tbody>
            @foreach ($lines as $l)
                <tr class="{{ $l->ok ? '' : 'bg-red-50' }}">
                    <td class="font-semibold">{{ $l->product->name }}
                        @unless ($l->ok)<div class="err">{{ __('স্টকে আছে মাত্র') }} {{ $l->stock }}{{ __('। পরিমাণ কমান।') }}</div>@endunless
                    </td>
                    <td><x-money :amount="$l->product->salePrice()" />@if ($l->product->originalPrice())<div><s class="text-xs text-slate-400"><x-money :amount="$l->product->originalPrice()" /></s></div>@endif</td>
                    <td>
                        <form method="POST" action="{{ route('cart.update', $l->product->id) }}" class="flex gap-1">
                            @csrf @method('PATCH')
                            <input type="number" name="qty" value="{{ $l->qty }}" min="0" max="{{ $l->stock }}" class="input w-20 px-2">
                            <button class="btn-icon w-9! h-9!" title="{{ __('আপডেট') }}"><x-icon name="refresh-cw" class="w-4 h-4" /></button>
                        </form>
                    </td>
                    <td><x-money :amount="$l->line_total" /></td>
                    <td>
                        <form method="POST" action="{{ route('cart.remove', $l->product->id) }}">
                            @csrf @method('DELETE')
                            <button class="btn-icon w-9! h-9! hover:text-rose-600!" title="{{ __('মুছুন') }}"><x-icon name="trash-2" class="w-4 h-4" /></button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @php $minCash = (float) \App\Services\OrderService::minOrder('wallet'); $minCredit = (float) \App\Services\OrderService::minOrder('credit'); @endphp
    @if (($minCash > 0 && (float) $total < $minCash) || ($minCredit > 0 && (float) $total < $minCredit))
        <div class="alert alert-info"><x-icon name="info" class="w-5 h-5 shrink-0" /><div>
            @if ($minCash > 0){{ __('মেইন ব্যালেন্স / অনলাইনে সর্বনিম্ন অর্ডার') }} <b>৳{{ number_format($minCash, 0) }}</b>@endif
            @if ($minCash > 0 && $minCredit > 0) · @endif
            @if ($minCredit > 0){{ __('ক্রেডিটে সর্বনিম্ন অর্ডার') }} <b>৳{{ number_format($minCredit, 0) }}</b>@endif
        </div></div>
    @endif
    <div class="card flex flex-col sm:flex-row items-center justify-between gap-3">
        <div class="text-lg">{{ __('মোট:') }} <b class="text-2xl font-extrabold text-brand-600 dark:text-brand-300"><x-money :amount="$total" /></b></div>
        <div class="flex gap-2">
            <a href="{{ route('catalog') }}" class="btn">{{ __('আরও কিনুন') }}</a>
            <a href="{{ route('checkout.show') }}" class="btn-primary px-6!">{{ __('চেকআউট →') }}</a>
        </div>
    </div>
@endif
@endsection

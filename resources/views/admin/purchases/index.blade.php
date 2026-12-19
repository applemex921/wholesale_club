{{-- ক্রয় হিসাব: কোন প্রোডাক্ট কবে কত দিয়ে কেনা হলো। কন্ট্রোলার: Admin/PurchaseController --}}
@extends('layouts.admin')
@section('title', __('ক্রয় হিসাব'))
@section('subtitle', __('কোন প্রোডাক্ট কবে, কত পিস, কত দাম দিয়ে, কার কাছ থেকে কেনা হলো'))
@section('content')
@php $tk = fn ($v) => '৳' . number_format((float) $v, 2); @endphp
<div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
    <x-stat :label="__('মোট ক্রয় খরচ')" i3d="money_bag" color="violet">{{ $tk($totals['cost']) }}<x-slot:hint>{{ $label }}</x-slot:hint></x-stat>
    <x-stat :label="__('মোট কেনা পরিমাণ')" i3d="package" color="blue">{{ number_format($totals['qty']) }}<x-slot:hint>{{ __(':n বার ক্রয়', ['n' => $totals['entries']]) }}</x-slot:hint></x-stat>
    <x-stat :label="__('প্রোডাক্ট')" i3d="shopping_bags" color="green">{{ $byProduct->count() }}<x-slot:hint>{{ __('আলাদা প্রোডাক্ট কেনা হয়েছে') }}</x-slot:hint></x-stat>
    <x-stat :label="__('দাম ছাড়া এন্ট্রি')" i3d="warning" color="amber">{{ $totals['no_cost'] }}<x-slot:hint>{{ __('কেনা দাম লেখা হয়নি') }}</x-slot:hint></x-stat>
</div>

<div class="grid xl:grid-cols-[380px_1fr] gap-5 items-start">
    @feature('mg.stock_edit')
    <form method="POST" action="{{ route('admin.purchases.store') }}" class="card space-y-2" x-data="{ qty: '', cost: '' }">@csrf
        <div class="card-title flex items-center gap-2"><x-icon name="circle-plus" class="w-5 h-5 text-emerald-500" /> {{ __('নতুন ক্রয় (স্টকে যোগ হবে)') }}</div>
        <div><label class="label">{{ __('শপ') }}</label><select name="shop_id" class="input" required>@foreach ($shops as $s)<option value="{{ $s->id }}" @selected($shopId == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('প্রোডাক্ট') }}</label><select name="product_id" class="input" required><option value="">{{ __('বাছাই করুন') }}</option>@foreach ($products as $p)<option value="{{ $p->id }}" @selected(old('product_id') == $p->id)>{{ $p->name }} ({{ $p->sku }})@if ($p->cost_price) · {{ __('শেষ কেনা') }} ৳{{ $p->cost_price }}@endif</option>@endforeach</select>
            @feature('mg.product_add')<a href="{{ route('admin.products.create') }}" class="text-xs text-brand-600 hover:underline">{{ __('+ নতুন প্রোডাক্ট যোগ করুন') }}</a>@endfeature</div>
        <div class="grid grid-cols-2 gap-2">
            <div><label class="label">{{ __('পরিমাণ') }}</label><input type="number" name="qty" min="1" x-model="qty" class="input" required></div>
            <div><label class="label">{{ __('কেনা দাম (প্রতি ইউনিট ৳)') }}</label><input type="number" name="unit_cost" step="0.01" min="0" x-model="cost" class="input" required></div>
        </div>
        <div class="text-sm rounded-xl bg-slate-50 dark:bg-white/5 p-2">{{ __('মোট') }}: <b x-text="'৳' + ((parseFloat(qty) || 0) * (parseFloat(cost) || 0)).toLocaleString('en-IN', { minimumFractionDigits: 2 })"></b></div>
        <div><label class="label">{{ __('কার কাছ থেকে কেনা (সাপ্লায়ার)') }}</label><input name="supplier" class="input" maxlength="150"></div>
        <div class="grid grid-cols-2 gap-2">
            <div><label class="label">{{ __('চালান / মেমো নং') }}</label><input name="invoice_no" class="input" maxlength="80"></div>
            <div><label class="label">{{ __('নোট') }}</label><input name="note" class="input" maxlength="200"></div>
        </div>
        <button class="btn-primary w-full">{{ __('ক্রয় সেভ করুন') }}</button>
    </form>
    @endfeature

    <div class="space-y-5 min-w-0">
        <form class="card flex flex-wrap items-end gap-2">
            @if (auth()->user()->isAdmin())
                <div><label class="label">{{ __('শপ') }}</label><select name="shop_id" class="input w-44"><option value="">{{ __('সব শপ') }}</option>@foreach ($shops as $s)<option value="{{ $s->id }}" @selected($shopId == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
            @endif
            <div><label class="label">{{ __('মাস') }}</label><input type="month" name="month" value="{{ request('month', $from->format('Y-m')) }}" class="input"></div>
            <div><label class="label">{{ __('শুরু') }}</label><input type="date" name="from" value="{{ request('from') }}" class="input"></div>
            <div><label class="label">{{ __('শেষ') }}</label><input type="date" name="to" value="{{ request('to') }}" class="input"></div>
            <div><label class="label">{{ __('সাপ্লায়ার') }}</label><input name="supplier" value="{{ request('supplier') }}" class="input w-36"></div>
            <button class="btn-primary"><x-icon name="funnel" class="w-4 h-4" /> {{ __('দেখুন') }}</button>
            <a href="{{ route('admin.purchases.print', request()->query()) }}" target="_blank" class="btn ms-auto"><x-icon name="printer" class="w-4 h-4" /> {{ __('প্রিন্ট / PDF') }}</a>
        </form>

        <div class="card">
            <div class="card-title mb-3">{{ __('প্রোডাক্ট অনুযায়ী ক্রয়') }}</div>
            <div class="overflow-x-auto"><table class="tbl">
                <thead><tr><th>{{ __('প্রোডাক্ট') }}</th><th class="text-right">{{ __('পরিমাণ') }}</th><th class="text-right">{{ __('কেনা দাম (কম–বেশি)') }}</th><th class="text-right">{{ __('মোট খরচ') }}</th></tr></thead>
                <tbody>
                @forelse ($byProduct as $p)
                    <tr><td>{{ $p->name }}<div class="text-xs text-slate-500">{{ $p->sku }}</div></td><td class="text-right">{{ number_format($p->qty) }} {{ $p->unit }}</td>
                        <td class="text-right text-xs">@if ($p->min_cost !== null){{ $tk($p->min_cost) }}@if ((float) $p->max_cost !== (float) $p->min_cost) – {{ $tk($p->max_cost) }}@endif @else — @endif</td>
                        <td class="text-right font-bold">{{ $tk($p->cost) }}</td></tr>
                @empty <tr><td colspan="4" class="text-center py-6 text-slate-500">{{ __('এই সময়ে কোনো ক্রয় নেই') }}</td></tr> @endforelse
                </tbody></table></div>
        </div>

        <div class="card">
            <div class="card-title mb-3">{{ __('সব ক্রয়ের রসিদ') }}</div>
            <div class="overflow-x-auto"><table class="tbl">
                <thead><tr><th>{{ __('তারিখ') }}</th>@if (auth()->user()->isAdmin())<th>{{ __('শপ') }}</th>@endif<th>{{ __('প্রোডাক্ট') }}</th><th class="text-right">{{ __('পরিমাণ') }}</th><th class="text-right">{{ __('দাম') }}</th><th class="text-right">{{ __('মোট') }}</th><th>{{ __('সাপ্লায়ার / চালান') }}</th><th>{{ __('কে') }}</th></tr></thead>
                <tbody>
                @forelse ($rows as $m)
                    <tr><td class="text-xs">{{ $m->created_at->format('d/m/Y') }}<div class="text-slate-500">{{ $m->created_at->format('h:i A') }}</div></td>
                        @if (auth()->user()->isAdmin())<td class="text-xs">{{ $m->shopStock?->shop?->name }}</td>@endif
                        <td>{{ $m->shopStock?->product?->name }}<div class="text-xs text-slate-500">{{ $m->note }}</div></td>
                        <td class="text-right">{{ number_format($m->qty) }} {{ $m->shopStock?->product?->unit }}</td>
                        <td class="text-right">{{ $m->unit_cost !== null ? $tk($m->unit_cost) : '—' }}</td>
                        <td class="text-right font-semibold">{{ $m->unit_cost !== null ? $tk($m->unit_cost * $m->qty) : '—' }}</td>
                        <td class="text-xs">{{ $m->supplier ?? '—' }}@if ($m->invoice_no)<div class="text-slate-500">#{{ $m->invoice_no }}</div>@endif</td>
                        <td class="text-xs">{{ $m->creator?->name }}</td></tr>
                @empty <tr><td colspan="8" class="text-center py-6 text-slate-500">{{ __('এই সময়ে কোনো ক্রয় নেই') }}</td></tr> @endforelse
                </tbody></table></div>
            <div class="mt-3">{{ $rows->links() }}</div>
        </div>
    </div>
</div>
@endsection

{{-- ক্যাশব্যাক অফার ও দোকানদারভিত্তিক ক্যাশব্যাক হিস্টরি। কন্ট্রোলার: Admin/CashbackController --}}
@extends('layouts.admin')
@section('title', __('ক্যাশব্যাক অফার'))
@section('subtitle', __('মেইন ব্যালেন্সে কেনায় ক্যাশব্যাক — শতাংশ/ফিক্সড, প্রোডাক্টভিত্তিক, ক্যাম্পেইন, মেয়াদসহ'))
@section('actions')<a href="{{ route('admin.cashback.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4" /> {{ __('নতুন অফার') }}</a>@endsection
@section('content')
<div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
    <x-stat :label="__('চালু অফার')" i3d="wrapped_gift" color="violet">{{ $stats['running'] }}</x-stat>
    <x-stat :label="__('মোট ক্যাশব্যাক দেওয়া')" i3d="money_with_wings" color="green"><x-money :amount="$stats['credited']" /></x-stat>
    <x-stat :label="__('জমা হওয়ার অপেক্ষায়')" i3d="hourglass_not_done" color="amber"><x-money :amount="$stats['pending']" /></x-stat>
    <x-stat :label="__('ক্যাশব্যাক পাওয়া দোকানদার')" i3d="busts_in_silhouette" color="blue">{{ $stats['users'] }}</x-stat>
</div>

<div class="grid md:grid-cols-2 xl:grid-cols-3 gap-4">
    @forelse ($offers as $o)
        @php $live = $o->is_active && (! $o->starts_at || $o->starts_at->lte(now())) && (! $o->ends_at || $o->ends_at->gte(now())); @endphp
        <div class="card space-y-3 relative overflow-hidden">
            <div class="absolute inset-x-0 top-0 h-1 {{ $live ? 'bg-linear-to-r from-violet-500 to-fuchsia-500' : 'bg-slate-200 dark:bg-white/10' }}"></div>
            <div class="flex items-start gap-3">
                <div class="rounded-2xl px-3 py-2 bg-linear-to-br from-violet-500 to-fuchsia-500 text-white text-xl font-extrabold">{{ $o->label() }}</div>
                <div class="flex-1 min-w-0"><div class="font-bold">{{ $o->name }}</div>@if ($o->campaign)<div class="text-xs text-violet-600 dark:text-violet-300 font-semibold">{{ $o->campaign }}</div>@endif<div class="text-xs text-slate-500">{{ $o->scopeLabel() }}</div><div class="text-xs text-brand-600 dark:text-brand-300"><x-icon name="map-pin" class="w-3 h-3 inline" /> {{ $o->areaLabel() }}</div></div>
                <span class="badge {{ $live ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">{{ $live ? __('চালু') : (! $o->is_active ? __('বন্ধ') : ($o->ends_at && $o->ends_at->lt(now()) ? __('মেয়াদ শেষ') : __('শীঘ্রই'))) }}</span>
            </div>
            <div class="grid grid-cols-2 gap-2 text-xs">
                <div>{{ __('সর্বনিম্ন কেনা') }}<br><b><x-money :amount="$o->min_purchase" /></b></div>
                <div>{{ __('সর্বোচ্চ ক্যাশব্যাক') }}<br><b>@if ($o->max_cashback)<x-money :amount="$o->max_cashback" />@else{{ __('সীমা নেই') }}@endif</b></div>
                <div>{{ __('মেয়াদ') }}<br><b>{{ $o->starts_at?->format('d/m') ?? '—' }} → {{ $o->ends_at?->format('d/m/Y') ?? __('চলবে') }}</b></div>
                <div>{{ __('প্রোডাক্ট') }}<br><b>{{ $o->all_products ? __('সব প্রোডাক্ট') : __(':n টি প্রোডাক্ট', ['n' => $o->products()->count()]) }}</b></div>
                <div>{{ __('ব্যবহার') }}<br><b>{{ $o->used_count }}@if ($o->per_user_limit) · {{ __('জনপ্রতি :n বার', ['n' => $o->per_user_limit]) }}@endif</b></div>
                <div>{{ __('দেওয়া / বাজেট') }}<br><b><x-money :amount="$o->given ?? 0" />@if ($o->budget) / <x-money :amount="$o->budget" />@endif</b></div>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('admin.cashback.edit', $o) }}" class="btn btn-sm flex-1">{{ __('এডিট') }}</a>
                <form method="POST" action="{{ route('admin.cashback.toggle', $o) }}">@csrf<button class="btn btn-sm">{{ $o->is_active ? __('বন্ধ করুন') : __('চালু করুন') }}</button></form>
                <form method="POST" action="{{ route('admin.cashback.destroy', $o) }}">@csrf @method('DELETE')<button class="btn btn-sm text-rose-600" onclick="return confirm({{ Js::from(__('ডিলিট?')) }})"><x-icon name="trash-2" class="w-3.5 h-3.5" /></button></form>
            </div>
        </div>
    @empty
        <div class="card md:col-span-2 xl:col-span-3 text-center py-10 text-slate-500"><x-i3d name="wrapped_gift" class="w-14 h-14 mx-auto mb-2" />{{ __('এখনো কোনো ক্যাশব্যাক অফার নেই') }}</div>
    @endforelse
</div>

<div class="card space-y-4">
    <div class="flex flex-wrap items-center gap-3"><div class="card-title flex-1">{{ __('দোকানদারভিত্তিক ক্যাশব্যাক হিস্টরি') }}</div>
        <form class="flex gap-2"><input name="q" value="{{ request('q') }}" class="input w-48" placeholder="{{ __('মোবাইল বা নাম') }}">
            <select name="status" class="input w-36"><option value="">{{ __('সব') }}</option>@foreach (['pending', 'credited', 'cancelled'] as $st)<option value="{{ $st }}" @selected(request('status') === $st)>{{ __('status.' . $st) }}</option>@endforeach</select>
            <button class="btn-primary"><x-icon name="search" class="w-4 h-4" /></button></form></div>
    <div class="overflow-x-auto"><table class="tbl">
        <thead><tr><th>{{ __('তারিখ') }}</th><th>{{ __('দোকানদার') }}</th><th>{{ __('অর্ডার') }}</th><th>{{ __('অফার') }}</th><th class="text-right">{{ __('কেনা') }}</th><th class="text-right">{{ __('ক্যাশব্যাক') }}</th><th>{{ __('অবস্থা') }}</th></tr></thead>
        <tbody>
        @forelse ($awards as $a)
            <tr><td class="text-xs">{{ $a->created_at->format('d/m/Y') }}</td><td>{{ $a->user->name }}<div class="text-xs text-slate-500">{{ $a->user->phone }}</div></td>
                <td><a href="{{ route('admin.orders.show', $a->order) }}" class="text-brand-600 dark:text-brand-300">{{ $a->order->order_no }}</a> <x-status :value="$a->order->payment_type" :dot="false" /></td>
                <td class="text-xs">{{ $a->offer->name }}</td><td class="text-right"><x-money :amount="$a->purchase_amount" /></td><td class="text-right font-bold text-violet-600"><x-money :amount="$a->amount" /></td>
                <td><x-status :value="$a->status" />@if ($a->credited_at)<div class="text-[11px] text-slate-500">{{ $a->credited_at->format('d/m/Y') }}</div>@endif</td></tr>
        @empty <tr><td colspan="7" class="text-center py-8 text-slate-500">{{ __('এখনো কোনো ক্যাশব্যাক নেই') }}</td></tr> @endforelse
        </tbody></table></div>
    {{ $awards->links() }}
</div>
@endsection

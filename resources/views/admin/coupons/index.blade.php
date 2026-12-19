{{-- কুপন কোড (সুপার অ্যাডমিন)। প্রতিটা কোড ডিফল্টে মাত্র ১ বার ব্যবহারযোগ্য। --}}
@extends('layouts.admin')
@section('title', __('কুপন কোড'))
@section('subtitle', __('আনলিমিটেড কুপন বানান — প্রতিটা কোড শুধু একবার ব্যবহার করা যায়'))
@section('actions')<a href="{{ route('admin.coupons.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4" /> {{ __('নতুন কুপন') }}</a>@endsection
@section('content')
<div class="grid sm:grid-cols-3 gap-4">
    <div class="stat-card glow-violet flex items-center gap-4"><x-i3d name="admission_tickets" class="w-12 h-12" /><div><div class="stat-label">{{ __('মোট কুপন') }}</div><div class="text-2xl font-extrabold">{{ $stats['total'] }}</div></div></div>
    <div class="stat-card glow-green flex items-center gap-4"><x-i3d name="check_mark_button" class="w-12 h-12" /><div><div class="stat-label">{{ __('ব্যবহার হয়েছে') }}</div><div class="text-2xl font-extrabold">{{ $stats['used'] }}</div></div></div>
    <div class="stat-card glow-amber flex items-center gap-4"><x-i3d name="money_with_wings" class="w-12 h-12" /><div><div class="stat-label">{{ __('মোট ছাড় দেওয়া') }}</div><div class="text-2xl font-extrabold"><x-money :amount="$stats['discount']" /></div></div></div>
</div>
<div class="card space-y-4">
    <form class="flex flex-wrap gap-2">
        <input name="q" value="{{ request('q') }}" class="input sm:w-64 font-mono uppercase" placeholder="{{ __('কোড খুঁজুন') }}">
        <select name="state" class="input sm:w-44"><option value="">{{ __('সব') }}</option><option value="unused" @selected(request('state') === 'unused')>{{ __('ব্যবহার হয়নি') }}</option><option value="used" @selected(request('state') === 'used')>{{ __('ব্যবহার হয়েছে') }}</option></select>
        <button class="btn-primary"><x-icon name="search" class="w-4 h-4" /> {{ __('খুঁজুন') }}</button>
    </form>
    <div class="overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>{{ __('কোড') }}</th><th>{{ __('ছাড়') }}</th><th>{{ __('সর্বনিম্ন অর্ডার') }}</th><th>{{ __('ব্যবহার') }}</th><th>{{ __('মেয়াদ') }}</th><th>{{ __('অবস্থা') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($coupons as $c)
            @php $st = $c->state(); @endphp
            <tr>
                <td><span class="font-mono font-bold text-brand-700 dark:text-brand-300">{{ $c->code }}</span>@if ($c->description)<div class="text-xs text-slate-500">{{ $c->description }}</div>@endif<div class="text-xs text-brand-600 dark:text-brand-300"><x-icon name="map-pin" class="w-3 h-3 inline" /> {{ $c->areaLabel() }}</div></td>
                <td class="whitespace-nowrap">@if ($c->type === 'percent'){{ rtrim(rtrim($c->value, '0'), '.') }}%@if ($c->max_discount) <span class="text-xs text-slate-500">({{ __('সর্বোচ্চ') }} <x-money :amount="$c->max_discount" />)</span>@endif @else<x-money :amount="$c->value" />@endif</td>
                <td><x-money :amount="$c->min_order" /></td>
                <td>{{ $c->used_count }} / {{ $c->usage_limit }}</td>
                <td class="text-xs whitespace-nowrap">{{ $c->expires_at?->format('d/m/Y H:i') ?? __('নেই') }}</td>
                <td>@php $cls = ['active' => 'bg-emerald-100 text-emerald-700', 'used' => 'bg-slate-200 text-slate-600', 'expired' => 'bg-rose-100 text-rose-700', 'scheduled' => 'bg-amber-100 text-amber-700', 'inactive' => 'bg-slate-100 text-slate-500'][$st]; @endphp
                    <span class="badge badge-dot {{ $cls }}">{{ ['active' => __('চালু'), 'used' => __('ব্যবহৃত'), 'expired' => __('মেয়াদ শেষ'), 'scheduled' => __('শীঘ্রই'), 'inactive' => __('বন্ধ')][$st] }}</span></td>
                <td class="whitespace-nowrap">
                    <button type="button" class="btn btn-sm" x-data="{ c: false }" @click="navigator.clipboard?.writeText('{{ $c->code }}'); c = true; setTimeout(() => c = false, 1200)"><x-icon name="copy" class="w-3.5 h-3.5" /><span x-show="c">✓</span></button>
                    <a href="{{ route('admin.coupons.edit', $c) }}" class="btn btn-sm">{{ __('এডিট') }}</a>
                    <form method="POST" action="{{ route('admin.coupons.destroy', $c) }}" class="inline">@csrf @method('DELETE')<button class="btn btn-sm text-rose-600" onclick="return confirm({{ Js::from(__('ডিলিট?')) }})"><x-icon name="trash-2" class="w-3.5 h-3.5" /></button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center py-10 text-slate-500"><x-i3d name="admission_tickets" class="w-14 h-14 mx-auto mb-2" />{{ __('কোনো কুপন নেই') }}</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    {{ $coupons->links() }}
</div>
@endsection

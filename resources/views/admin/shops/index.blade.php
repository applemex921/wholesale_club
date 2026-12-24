{{-- শপ তালিকা (শুধু অ্যাডমিন) --}}
@extends('layouts.admin')
@section('title', __('শপ'))
@section('content')
<div class="flex justify-between gap-2">
    <form class="flex gap-2"><input name="q" value="{{ request('q') }}" class="input" placeholder="{{ __('শপের নাম') }}"><button class="btn-primary"><x-icon name="search" class="w-4 h-4" /> {{ __('খুঁজুন') }}</button></form>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.shop-reports.index') }}" class="btn"><x-icon name="chart-column" class="w-4 h-4" /> {{ __('শপ রিপোর্ট') }}</a>
        <form method="POST" action="{{ route('admin.shops.districts') }}">@csrf<button class="btn" onclick="return confirm({{ Js::from(__('যে জেলাগুলোতে কোনো শপ নেই, সেগুলোর জেলা সদরে একটা করে শপ তৈরি হবে। নিশ্চিত?')) }})"><x-icon name="map-pin" class="w-4 h-4" /> {{ __('৬৪ জেলায় শপ তৈরি') }}</button></form>
        <a href="{{ route('admin.shops.create') }}" class="btn-primary">{{ __('+ নতুন শপ') }}</a>
    </div>
</div>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>{{ __('নাম') }}</th><th>{{ __('উপজেলা / জেলা') }}</th><th>{{ __('ফোন') }}</th><th>{{ __('ম্যানেজার') }}</th><th>{{ __('দোকানদার') }}</th><th>{{ __('স্ট্যাটাস') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($shops as $s)
            <tr>
                <td>{{ $s->name }} @if ($s->is_default)<span class="text-xs text-brand-600 dark:text-brand-300">{{ __('(ডিফল্ট)') }}</span>@endif</td>
                <td>{{ $s->upazila?->label ?? "—" }}, {{ $s->upazila?->district?->label }}</td><td>{{ $s->phone }}</td>
                <td>{{ $s->manager?->name ?? '—' }}</td><td>{{ $s->shopkeepers_count }}</td><td><x-status :value="$s->status" /></td>
                <td class="whitespace-nowrap"><a href="{{ route('admin.shop-reports.show', $s) }}" class="btn btn-sm">{{ __('রিপোর্ট') }}</a> <a href="{{ route('admin.shops.edit', $s) }}" class="btn btn-sm">{{ __('এডিট') }}</a>
                    <form method="POST" action="{{ route('admin.shops.destroy', $s) }}" class="inline">@csrf @method('DELETE')<button class="btn btn-sm text-red-600" onclick="return confirm({{ Js::from(__('ডিলিট?')) }})">{{ __('ডিলিট') }}</button></form></td>
            </tr>
        @empty <tr><td colspan="7" class="text-center text-slate-500">{{ __('কোনো শপ নেই') }}</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $shops->links() }}</div>
</div>
@endsection

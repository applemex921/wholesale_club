{{--
| সাপোর্ট টিকেট তালিকা (অ্যাডমিন: সব শপের, ম্যানেজার: নিজের শপের)।
| কন্ট্রোলার: app/Http/Controllers/Admin/SupportController.php
--}}
@extends('layouts.admin')
@section('title', __('সাপোর্ট টিকেট'))
@section('subtitle', auth()->user()->isAdmin() ? __('সব শপের দোকানদারদের মেসেজ') : __('আপনার শপের দোকানদারদের মেসেজ'))
@section('content')
<div class="flex flex-wrap items-center gap-2">
    @foreach (['' => [__('সব'), $counts['all']], 'open' => [__('status.open'), $counts['open']], 'answered' => [__('status.answered'), $counts['answered']], 'closed' => [__('status.closed'), $counts['closed']]] as $key => [$label, $c])
        <a href="{{ route('admin.support.index', array_filter(['status' => $key, 'q' => request('q')])) }}"
           class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold border {{ request('status', '') === $key ? 'bg-linear-to-r from-brand-600 to-violet-600 text-white border-transparent shadow' : 'bg-white dark:bg-slate-800 border-slate-200 dark:border-white/10 text-slate-600 dark:text-slate-300' }}">
            {{ $label }} <span class="count-badge {{ request('status', '') === $key ? 'bg-white/20' : 'bg-slate-100 dark:bg-white/10' }}">{{ $c }}</span>
        </a>
    @endforeach
    <form class="ml-auto relative">
        <input type="hidden" name="status" value="{{ request('status') }}">
        <x-icon name="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
        <input name="q" value="{{ request('q') }}" class="input pl-9! w-64" placeholder="{{ __('নাম, মোবাইল বা টিকেট নং') }}">
    </form>
</div>

<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>{{ __('টিকেট') }}</th><th>{{ __('দোকানদার') }}</th><th>{{ __('শপ') }}</th><th>{{ __('ধরন') }}</th><th>{{ __('শেষ আপডেট') }}</th><th>{{ __('স্ট্যাটাস') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($tickets as $t)
            <tr class="{{ $t->staff_unread ? 'bg-brand-50/40 dark:bg-brand-500/[.04]' : '' }}">
                <td>
                    <div class="flex items-center gap-2">
                        @if ($t->staff_unread)<span class="w-2 h-2 rounded-full bg-rose-500"></span>@endif
                        <a href="{{ route('admin.support.show', $t) }}" class="font-semibold text-slate-900 dark:text-white hover:text-brand-600">{{ \Illuminate\Support\Str::limit($t->subject, 50) }}</a>
                    </div>
                    <div class="text-xs text-slate-500">{{ $t->ticket_no }} @if ($t->priority === 'urgent')· <span class="text-rose-600 font-semibold">{{ __('জরুরি') }}</span>@endif</div>
                </td>
                <td><div class="font-medium">{{ $t->user?->name }}</div><div class="text-xs text-slate-500">{{ $t->user?->phone }}</div></td>
                <td class="text-slate-500">{{ $t->shop?->name ?? '—' }}</td>
                <td>{{ $t->categoryLabel() }}</td>
                <td class="text-xs text-slate-500 whitespace-nowrap">{{ $t->last_reply_at?->diffForHumans() }}</td>
                <td><x-status :value="$t->status" /></td>
                <td><a href="{{ route('admin.support.show', $t) }}" class="btn btn-sm"><x-icon name="reply" class="w-4 h-4" /> {{ __('উত্তর') }}</a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-slate-500 py-10">{{ __('কোনো টিকেট নেই') }}</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $tickets->links() }}</div>
</div>
@endsection

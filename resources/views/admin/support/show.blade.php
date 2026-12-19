{{-- সাপোর্ট টিকেটের চ্যাট (স্টাফ)। ডান পাশে দোকানদারের তথ্য + স্ট্যাটাস বদল। --}}
@extends('layouts.admin')
@section('title', $ticket->subject)
@section('subtitle', $ticket->ticket_no . ' · ' . $ticket->categoryLabel())
@section('actions')
    <x-status :value="$ticket->status" />
    @if ($ticket->priority === 'urgent')<x-status value="urgent" />@endif
    <a href="{{ route('admin.support.index') }}" class="btn btn-sm"><x-icon name="arrow-left" class="w-4 h-4" /> {{ __('সব টিকেট') }}</a>
@endsection
@section('content')
<div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
    <div class="xl:col-span-2">
        @include('partials.chat', ['replyRoute' => route('admin.support.reply', $ticket), 'me' => auth()->user()])
    </div>
    <div class="space-y-5">
        <div class="card">
            <div class="flex items-center gap-3">
                <span class="w-12 h-12 rounded-full bg-linear-to-br from-emerald-400 to-teal-600 grid place-items-center text-white text-lg font-bold">{{ mb_substr($ticket->user?->name ?? '?', 0, 1) }}</span>
                <div class="min-w-0">
                    <div class="font-bold text-slate-900 dark:text-white truncate">{{ $ticket->user?->name }}</div>
                    <div class="text-xs text-slate-500">{{ $ticket->user?->profile?->business_name }}</div>
                </div>
            </div>
            <div class="mt-4 space-y-2 text-sm">
                <a href="tel:{{ $ticket->user?->phone }}" class="flex items-center gap-2 text-slate-600 dark:text-slate-300 hover:text-brand-600"><x-icon name="phone" class="w-4 h-4 text-slate-400" /> {{ $ticket->user?->phone }}</a>
                <div class="flex items-center gap-2 text-slate-600 dark:text-slate-300"><x-icon name="store" class="w-4 h-4 text-slate-400" /> {{ $ticket->shop?->name ?? '—' }}</div>
            </div>
            @if ($ticket->user && \App\Support\Features::on('mg.shopkeepers'))
                <a href="{{ route('admin.shopkeepers.show', $ticket->user) }}" class="btn w-full mt-4">{{ __('দোকানদারের প্রোফাইল') }}</a>
            @endif
        </div>
        <form method="POST" action="{{ route('admin.support.status', $ticket) }}" class="card space-y-3">
            @csrf
            <div class="card-title">{{ __('স্ট্যাটাস বদলান') }}</div>
            <select name="status" class="input">
                @foreach (['open', 'answered', 'closed'] as $s)<option value="{{ $s }}" @selected($ticket->status === $s)>{{ __('status.' . $s) }}</option>@endforeach
            </select>
            <button class="btn-primary w-full">{{ __('সেভ করুন') }}</button>
        </form>
    </div>
</div>
@endsection

{{--
| দোকানদার → সহায়তা: আমার টিকেট + সাধারণ প্রশ্ন (FAQ)।
| কন্ট্রোলার: app/Http/Controllers/Shopkeeper/SupportController.php
| FAQ প্রশ্ন/উত্তর বদলাতে: নিচের $faq অ্যারে।
--}}
@extends('layouts.shop')
@section('title', __('সহায়তা'))
@section('subtitle', __('আপনার প্রশ্ন বা সমস্যা জানান — আপনার শপ ম্যানেজার ও অ্যাডমিন উত্তর দেবেন'))
@section('actions')
    <a href="{{ route('support.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4" /> {{ __('নতুন টিকেট') }}</a>
@endsection
@section('content')
<div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
    <div class="card xl:col-span-2">
        <div class="flex items-center justify-between mb-4">
            <div class="card-title">{{ __('আমার টিকেট') }}</div>
            <span class="card-sub">{{ __('মোট :count টি', ['count' => $tickets->total()]) }}</span>
        </div>
        <div class="divide-y divide-slate-100 dark:divide-white/[.06]">
            @forelse ($tickets as $t)
                <a href="{{ route('support.show', $t) }}" class="flex items-center gap-4 py-4 hover:bg-slate-50/60 dark:hover:bg-white/[.02] -mx-2 px-2 rounded-xl">
                    <span class="icon-tile {{ $t->status === 'closed' ? 'tile-teal' : ($t->user_unread ? 'tile-pink' : 'tile-indigo') }}"><x-icon name="{{ $t->user_unread ? 'message-square-text' : 'messages-square' }}" /></span>
                    <span class="flex-1 min-w-0">
                        <span class="flex items-center gap-2">
                            <span class="font-semibold text-slate-900 dark:text-white truncate">{{ $t->subject }}</span>
                            @if ($t->user_unread)<span class="count-badge bg-rose-500 text-white">{{ __('নতুন উত্তর') }}</span>@endif
                        </span>
                        <span class="block text-xs text-slate-500 mt-0.5">{{ $t->ticket_no }} · {{ $t->categoryLabel() }} · {{ $t->last_reply_at?->diffForHumans() }}</span>
                    </span>
                    <x-status :value="$t->status" />
                </a>
            @empty
                <div class="py-12 text-center">
                    <span class="icon-tile tile-indigo w-14! h-14! mx-auto"><x-icon name="life-buoy" class="w-7! h-7!" /></span>
                    <div class="mt-3 font-semibold text-slate-700 dark:text-slate-200">{{ __('এখনো কোনো টিকেট নেই') }}</div>
                    <div class="text-sm text-slate-500">{{ __('কোনো সমস্যা হলে নতুন টিকেট খুলুন।') }}</div>
                </div>
            @endforelse
        </div>
        <div class="mt-3">{{ $tickets->links() }}</div>
    </div>

    <div class="space-y-5">
        <div class="relative overflow-hidden rounded-2xl p-6 text-white bg-linear-to-br from-brand-600 via-violet-600 to-fuchsia-600">
            <div class="absolute -right-10 -top-10 w-40 h-40 rounded-full bg-white/10"></div>
            <x-icon name="headset" class="w-8 h-8" />
            <div class="mt-3 text-lg font-extrabold">{{ __('সরাসরি কথা বলুন') }}</div>
            @php $shop = auth()->user()->profile?->shop; @endphp
            <p class="mt-1 text-sm text-white/80">{{ $shop?->name ?? __('আপনার শপ') }}{{ $shop?->manager ? ' · ' . $shop->manager->name : '' }}</p>
            @if ($shop?->phone)
                <a href="tel:{{ $shop->phone }}" class="mt-4 btn-light py-2.5!"><x-icon name="phone" class="w-4 h-4" /> {{ $shop->phone }}</a>
            @endif
        </div>
    </div>
</div>

@php
    $faq = [
        [__('ক্রেডিটে (বাকিতে) কিভাবে কিনব?'), __('অ্যাকাউন্ট অনুমোদন হলে আপনার ক্রেডিট লিমিট চালু হয়। চেকআউটে "ক্রেডিট" বেছে দৈনিক কিস্তির পরিমাণ দিন, ছবি তুলুন ও সাইন করুন।')],
        [__('কিস্তি কিভাবে পরিশোধ করব?'), __('মেনু থেকে "কিস্তি" খুলে "পরিশোধ করুন" চাপুন। অনলাইনে (বিকাশ/নগদ/কার্ড) দিতে পারবেন, অথবা শপে গিয়ে নগদ দিতে পারবেন।')],
        [__('কিস্তি বকেয়া থাকলে কী হবে?'), __('নির্দিষ্ট দিনের বেশি বকেয়া থাকলে নতুন ক্রেডিট অর্ডার বন্ধ থাকবে। বকেয়া শোধ করলেই আবার চালু হবে।')],
        [__('ওয়ালেটে টাকা কিভাবে যোগ করব?'), __('"ওয়ালেট" পেজে টাকার পরিমাণ লিখে "টপআপ" চাপুন। পেমেন্ট সফল হলে টাকা সাথে সাথে যোগ হবে।')],
        [__('অর্ডার কবে ডেলিভারি হবে?'), __('শপ ম্যানেজার অর্ডার কনফার্ম করার পর ডেলিভারি হয়। অর্ডারের স্ট্যাটাস "অর্ডার" পেজে দেখতে পারবেন।')],
        [__('পাসওয়ার্ড ভুলে গেলে?'), __('লগইন পেজে "পাসওয়ার্ড ভুলে গেছেন?" চাপুন। মোবাইলে OTP যাবে, সেটা দিয়ে নতুন পাসওয়ার্ড দিন।')],
    ];
@endphp
<div id="faq" class="card">
    <div class="flex items-center gap-3 mb-4">
        <span class="icon-tile tile-amber"><x-icon name="lightbulb" /></span>
        <div>
            <div class="card-title">{{ __('সাধারণ প্রশ্ন') }}</div>
            <div class="card-sub">{{ __('বেশিরভাগ প্রশ্নের উত্তর এখানে পাবেন') }}</div>
        </div>
    </div>
    <div class="grid md:grid-cols-2 gap-3">
        @foreach ($faq as [$q, $a])
            <details class="group rounded-xl border border-slate-200/80 dark:border-white/[.07] p-4 open:bg-brand-50/40 dark:open:bg-brand-500/5">
                <summary class="flex items-center justify-between gap-3 cursor-pointer list-none font-semibold text-slate-800 dark:text-slate-100">
                    {{ $q }} <x-icon name="chevron-down" class="w-4 h-4 text-slate-400 group-open:rotate-180 transition" />
                </summary>
                <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">{{ $a }}</p>
            </details>
        @endforeach
    </div>
</div>
@endsection

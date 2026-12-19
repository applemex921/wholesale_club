{{-- বিকাশ/নগদ/রকেট নম্বর ও ব্যাংক/কার্ড অ্যাকাউন্ট (সুপার অ্যাডমিন)। দোকানদার এগুলোতে টাকা পাঠিয়ে TrxID দেয়। --}}
@extends('layouts.admin')
@section('title', __('পেমেন্ট অ্যাকাউন্ট'))
@section('subtitle', __('বিকাশ / নগদ / রকেট নম্বর এবং যত খুশি ব্যাংক / কার্ড অ্যাকাউন্ট'))
@section('actions')
    <a href="{{ route('admin.payment-methods.create', ['kind' => 'mobile']) }}" class="btn-primary"><x-icon name="smartphone" class="w-4 h-4" /> {{ __('মোবাইল ব্যাংকিং যোগ') }}</a>
    <a href="{{ route('admin.payment-methods.create', ['kind' => 'bank']) }}" class="btn"><x-icon name="landmark" class="w-4 h-4" /> {{ __('ব্যাংক / কার্ড যোগ') }}</a>
@endsection
@section('content')
<div class="alert alert-info"><x-icon name="info" class="w-5 h-5 shrink-0" /><div>{{ __('দোকানদার চেকআউট, ওয়ালেট টপআপ ও কিস্তি পেজে এই অ্যাকাউন্টগুলো দেখবে। টাকা পাঠিয়ে TrxID ও স্ক্রিনশট দিলে') }} <a href="{{ route('admin.payment-requests.index') }}" class="link-more">{{ __('পেমেন্ট যাচাই') }}</a> {{ __('পেজে আসবে।') }} {{ __('সরাসরি বিকাশ API বা SSLCommerz এর key দিতে') }} <a href="{{ route('admin.integrations.edit', 'payments') }}" class="link-more">{{ __('সেটআপ → পেমেন্ট গেটওয়ে') }}</a>।</div></div>
@foreach (['mobile' => __('মোবাইল ব্যাংকিং'), 'bank' => __('ব্যাংক / কার্ড')] as $kind => $label)
    <div>
        <h2 class="card-title mb-3 flex items-center gap-2"><x-i3d :name="$kind === 'bank' ? 'bank' : 'mobile_phone'" class="w-7 h-7" /> {{ $label }}</h2>
        <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-4">
            @forelse ($methods->where('kind', $kind) as $m)
                <div class="card flex flex-col gap-3 {{ $m->is_active ? '' : 'opacity-60' }}">
                    <div class="flex items-center gap-3">
                        <span class="w-14 h-14 rounded-2xl grid place-items-center overflow-hidden shrink-0" style="background: {{ $m->color() }}18">
                            @if ($m->logoUrl())<img src="{{ $m->logoUrl() }}" alt="" class="w-11 h-11 object-contain">@else<x-i3d :name="$kind === 'bank' ? 'bank' : 'mobile_phone'" class="w-9 h-9" />@endif
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="font-bold text-slate-900 dark:text-white truncate">{{ $m->name }}</div>
                            <div class="text-xs text-slate-500">{{ __($m->providerLabel()) }}@if ($m->bank_name) · {{ $m->bank_name }}@endif</div>
                        </div>
                        <span class="badge badge-dot {{ $m->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">{{ $m->is_active ? __('চালু') : __('বন্ধ') }}</span>
                    </div>
                    <div class="font-mono font-extrabold text-lg" style="color: {{ $m->color() }}">{{ $m->account_number }}</div>
                    @if ($m->account_name)<div class="text-sm text-slate-600 dark:text-slate-300 -mt-2">{{ $m->account_name }}</div>@endif
                    <div class="flex flex-wrap gap-1.5 text-xs">
                        @if ($m->require_proof)<span class="badge bg-amber-100 text-amber-700">{{ __('প্রুফ বাধ্যতামূলক') }}</span>@endif
                        @if ($m->pending_count)<a href="{{ route('admin.payment-requests.index', ['method_id' => $m->id]) }}" class="badge bg-rose-100 text-rose-700">{{ __(':count টি যাচাই বাকি', ['count' => $m->pending_count]) }}</a>@endif
                    </div>
                    <div class="flex gap-2 mt-auto">
                        <a href="{{ route('admin.payment-methods.edit', $m) }}" class="btn btn-sm"><x-icon name="pencil" class="w-3.5 h-3.5" /> {{ __('এডিট') }}</a>
                        <form method="POST" action="{{ route('admin.payment-methods.destroy', $m) }}" class="ml-auto">@csrf @method('DELETE')<button class="btn btn-sm text-rose-600" onclick="return confirm({{ Js::from(__('ডিলিট?')) }})"><x-icon name="trash-2" class="w-3.5 h-3.5" /></button></form>
                    </div>
                </div>
            @empty
                <div class="card text-center text-slate-500 sm:col-span-2 xl:col-span-3 py-8">{{ __('কোনো অ্যাকাউন্ট যোগ করা হয়নি।') }}</div>
            @endforelse
        </div>
    </div>
@endforeach
@endsection

{{-- পাবলিক ভাউচার ভেরিফিকেশন পেজ (/verify/{voucher_no})। ব্যক্তিগত তথ্য দেখায় না। --}}
@section('title', __('ভাউচার যাচাই —') . ' ' . $voucherNo)
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen flex items-center justify-center p-4">
<div class="card max-w-md w-full text-center space-y-3">
    <div class="text-xl font-bold">{{ \App\Models\Setting::get('company_name') }}</div>
    @if ($voucher)
        <span class="icon-tile tile-green w-16! h-16! rounded-2xl! mx-auto"><x-icon name="badge-check" class="w-8! h-8!" /></span>
        <div class="text-lg font-semibold text-brand-600 dark:text-brand-300">{{ __('এই ভাউচারটি সঠিক') }}</div>
        <div class="text-sm text-left space-y-1 bg-slate-50 rounded p-3">
            <div class="flex justify-between"><span>{{ __('ভাউচার নং') }}</span><b>{{ $voucher->voucher_no }}</b></div>
            <div class="flex justify-between"><span>{{ __('দোকানদার') }}</span><span>{{ $maskedName }}</span></div>
            <div class="flex justify-between"><span>{{ __('ধরন') }}</span><span>{{ $voucher->kindLabel() }}{{ $voucher->order->payment_type === 'credit' ? ' · ' . __('ক্রেডিট') : '' }}</span></div>
            <div class="flex justify-between"><span>{{ __('মোট পরিশোধযোগ্য') }}</span><span>{{ __('৳') }} {{ number_format((float) $voucher->order->payable(), 2) }}</span></div>
            <div class="flex justify-between"><span>{{ __('কেনার তারিখ') }}</span><span>{{ ($voucher->order->placed_at ?? $voucher->generated_at)->format('d/m/Y') }}</span></div>
            <div class="flex justify-between"><span>{{ __('ডেলিভারি স্ট্যাটাস') }}</span><span>{{ $voucher->order->deliveryStatus() }}</span></div>
            @if (! $voucher->is_current)<div class="text-amber-700"><x-icon name="triangle-alert" class="w-4 h-4 inline" /> {{ __('এটা পুরনো ভার্সন; নতুন ভার্সন ইস্যু করা হয়েছে।') }}</div>@endif
            @if ($voucher->voided_at)<div class="text-rose-600 font-semibold"><x-icon name="circle-x" class="w-4 h-4 inline" /> {{ __('এই ভাউচারটি বাতিল (void) করা হয়েছে।') }} {{ $voucher->void_reason }}</div>@endif
        </div>
    @else
        <span class="icon-tile tile-red w-16! h-16! rounded-2xl! mx-auto"><x-icon name="circle-x" class="w-8! h-8!" /></span>
        <div class="text-lg font-semibold text-red-700">{{ __('এই নম্বরে কোনো ভাউচার পাওয়া যায়নি') }}</div>
    @endif
    <p class="text-xs text-slate-500">{{ __('ডিজিটাল ভাউচার; সরকারি ই-স্ট্যাম্প নয়।') }}</p>
</div>
</body>
</html>

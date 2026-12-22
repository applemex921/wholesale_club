{{--
| গেটওয়ে থেকে ফেরত আসার পর দেখানো পেজ (এখানে টাকা যোগ হয় না, শুধু UI — টাকা যোগ হয় গেটওয়ের সার্ভার যাচাইয়ের পর)।
| বাতিল/ব্যর্থ হলে অপেক্ষা ছাড়াই "আবার পেমেন্ট করুন" — যেখান থেকে পেমেন্ট শুরু হয়েছিল সেখানে ফেরত (অর্ডার / ওয়ালেট / কিস্তি)।
--}}
@section('title', __('পেমেন্ট'))
@php
    $retry = null;
    if ($payment && $payment->status !== 'success') {
        $retry = match (true) {
            $payment->order_id && $payment->order?->status === 'awaiting_payment' => route('orders.show', $payment->order_id),
            $payment->purpose === 'installment' && $payment->plan_id => route('installments.show', $payment->plan_id),
            $payment->purpose === 'wallet_topup' => route('wallet.index'),
            default => null,
        };
    }
    $back = match (true) {
        (bool) $payment?->order_id => route('orders.show', $payment->order_id),
        $payment?->purpose === 'installment' && $payment?->plan_id => route('installments.show', $payment->plan_id),
        $payment?->purpose === 'wallet_topup' => route('wallet.index'),
        default => route('dashboard'),
    };
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen flex items-center justify-center p-4">
<div class="card max-w-md w-full text-center space-y-3">
    <span class="icon-tile {{ $type === 'success' ? 'tile-green' : 'tile-red' }} w-16! h-16! rounded-2xl! mx-auto"><x-icon :name="$type === 'success' ? 'badge-check' : 'circle-x'" class="w-8! h-8!" /></span>
    <div class="text-lg font-semibold">{{ __($message) }}</div>
    @if ($payment)<div class="text-sm text-slate-500">{{ __('ট্রানজ্যাকশন:') }} {{ $payment->tran_id }} {{ __('— ৳') }} {{ number_format($payment->amount, 2) }}</div>@endif
    @if ($retry)
        <p class="text-sm text-slate-500">{{ __('কোনো টাকা কাটা হয়নি। এখনই আবার পেমেন্ট করতে পারবেন, অপেক্ষা করতে হবে না।') }}</p>
        <a href="{{ $retry }}" class="btn-primary w-full justify-center"><x-icon name="rotate-ccw" class="w-4 h-4" /> {{ __('আবার পেমেন্ট করুন') }}</a>
        <a href="{{ route('dashboard') }}" class="btn w-full justify-center">{{ __('ড্যাশবোর্ডে ফিরুন') }}</a>
    @else
        <a href="{{ $type === 'success' ? $back : route('dashboard') }}" class="btn-primary w-full justify-center">{{ $type === 'success' && $back !== route('dashboard') ? __('বিস্তারিত দেখুন') : __('ড্যাশবোর্ডে ফিরুন') }}</a>
    @endif
</div>
</body>
</html>

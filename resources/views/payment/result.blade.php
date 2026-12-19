{{-- SSLCommerz থেকে ফেরত আসার পর দোকানদারকে দেখানো মেসেজ (এখানে টাকা যোগ হয় না, শুধু UI) --}}
@section('title', __('পেমেন্ট'))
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
    <a href="{{ route('dashboard') }}" class="btn-primary">{{ __('ড্যাশবোর্ডে ফিরুন') }}</a>
</div>
</body>
</html>

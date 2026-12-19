{{-- ব্যাংকের কার্ড পেমেন্ট (MPGS Hosted Checkout): ব্যাংকের স্ক্রিপ্ট লোড করে ব্যাংকের পেমেন্ট পেজ খোলে। কার্ডের তথ্য আমাদের সার্ভারে আসে না। --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @section('title', __('কার্ড পেমেন্ট'))
    @include('partials.head')
    <script src="{{ $script }}" data-error="mpgsError" data-cancel="{{ route('payment.card.return', [$payment->tran_id, 'cancel' => 1]) }}"></script>
</head>
<body class="min-h-screen flex items-center justify-center p-4">
<div class="card max-w-md w-full text-center space-y-4">
    <img src="{{ $bank->logoUrl() }}" alt="" class="h-12 mx-auto object-contain">
    <div class="text-lg font-bold">{{ $bank->label() }}</div>
    <div class="text-3xl font-extrabold text-brand-600">৳{{ number_format((float) $payment->amount, 2) }}</div>
    <div class="text-sm text-slate-500" id="mpgs-status">{{ __('ব্যাংকের নিরাপদ পেমেন্ট পেজ খুলছে...') }}</div>
    <button type="button" class="btn-primary w-full" onclick="openMpgs()">{{ __('কার্ড দিয়ে পেমেন্ট করুন') }}</button>
    <a href="{{ route('payment.card.return', [$payment->tran_id, 'cancel' => 1]) }}" class="text-sm text-slate-500">{{ __('বাতিল করুন') }}</a>
</div>
<script>
    function mpgsError() {
        document.getElementById('mpgs-status').textContent = @js(__('ব্যাংকের পেজ খোলা যায়নি। আবার চেষ্টা করুন।'));
    }
    function openMpgs() {
        if (typeof Checkout === 'undefined') { mpgsError(); return; }
        Checkout.configure({ session: { id: @js($session) } });
        Checkout.showPaymentPage();
    }
    window.addEventListener('load', openMpgs);
</script>
</body>
</html>

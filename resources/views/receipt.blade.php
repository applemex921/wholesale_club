{{-- পেমেন্ট রিসিপ্ট (প্রিন্ট বা ব্রাউজারের Print → Save as PDF) — PDF v1.1 A16 --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('রিসিপ্ট') }} {{ $payment->receipt_no }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Hind Siliguri', sans-serif; background: #f3f5fb; margin: 0; padding: 24px; color: #1e293b; }
        .r { max-width: 520px; margin: auto; background: #fff; border-radius: 20px; overflow: hidden; box-shadow: 0 20px 50px -25px rgba(30,41,59,.35); }
        .h { background: linear-gradient(90deg,#3a55f5,#8a3ef0); color: #fff; padding: 20px 24px; display: flex; gap: 14px; align-items: center; }
        .h img { width: 52px; height: 52px; object-fit: contain; }
        .b { padding: 20px 24px; } .row { display: flex; justify-content: space-between; padding: 7px 0; border-bottom: 1px dashed #e2e8f0; font-size: 14px; }
        .row span:first-child { color: #64748b; } .amt { font-size: 32px; font-weight: 700; text-align: center; margin: 8px 0 14px; }
        .ok { display: inline-block; background: #dcfce7; color: #15803d; border-radius: 99px; padding: 3px 12px; font-size: 13px; font-weight: 600; }
        .rev { background: #ffe4e6; color: #be123c; } .f { text-align: center; color: #94a3b8; font-size: 12px; padding: 0 24px 20px; }
        button { margin: 0 auto 16px; display: block; padding: 10px 20px; border-radius: 12px; border: 0; background: #4f46e5; color: #fff; font-weight: 600; cursor: pointer; }
        @media print { body { background: #fff; padding: 0; } .r { box-shadow: none; } button { display: none; } }
    </style>
</head>
<body>
<button onclick="window.print()">{{ __('প্রিন্ট / PDF সেভ') }}</button>
<div class="r">
    <div class="h"><img src="{{ \App\Support\Brand::logo() }}" alt=""><div><div style="font-size:20px;font-weight:700">{{ \App\Models\Setting::get('company_name') }}</div><div style="opacity:.8;font-size:13px">{{ __('পেমেন্ট রিসিপ্ট') }}</div></div></div>
    <div class="b">
        <div style="text-align:center"><span class="ok {{ $payment->status === 'reversed' ? 'rev' : '' }}">{{ __('status.' . $payment->status) }}</span></div>
        <div class="amt">৳ {{ number_format(abs((float) $payment->amount), 2) }}</div>
        <div class="row"><span>{{ __('রিসিপ্ট নং') }}</span><b>{{ $payment->receipt_no }}</b></div>
        <div class="row"><span>{{ __('তারিখ') }}</span><span>{{ $payment->paid_at?->format('d/m/Y h:i A') }}</span></div>
        <div class="row"><span>{{ __('দোকানদার') }}</span><span>{{ $payment->user?->name }} · {{ $payment->user?->phone }}</span></div>
        <div class="row"><span>{{ __('দোকান') }}</span><span>{{ $payment->user?->profile?->business_name }}</span></div>
        <div class="row"><span>{{ __('খাত') }}</span><span>{{ __('status.' . $payment->purpose) }}@if ($payment->plan?->order) · {{ $payment->plan->order->order_no }}@endif</span></div>
        <div class="row"><span>{{ __('মাধ্যম') }}</span><span>{{ $payment->method?->name ?? __('status.' . $payment->gateway) }}</span></div>
        @if ($payment->collector)<div class="row"><span>{{ __('গ্রহণকারী') }}</span><span>{{ $payment->collector->name }}</span></div>@endif
        @if ($payment->plan)<div class="row"><span>{{ __('বাকি আছে') }}</span><b>৳ {{ number_format((float) $payment->plan->remaining(), 2) }}</b></div>@endif
        @if ($payment->note)<div class="row"><span>{{ __('নোট') }}</span><span>{{ $payment->note }}</span></div>@endif
    </div>
    <div class="f">{{ __('এটি কম্পিউটারে তৈরি রিসিপ্ট, সই লাগবে না।') }} · {{ \App\Models\Setting::get('company_phone') }}</div>
</div>
</body>
</html>

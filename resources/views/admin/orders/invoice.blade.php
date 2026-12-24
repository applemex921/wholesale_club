{{-- প্রিন্টযোগ্য ইনভয়েস/স্লিপ (ব্রাউজারের Print → PDF বা প্রিন্টার) --}}
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <title>{{ __('ইনভয়েস') }} {{ $order->order_no }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Hind Siliguri', sans-serif; max-width: 780px; margin: 20px auto; color: #222; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; }
        .r { text-align: right; } .muted { color: #666; font-size: 13px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
<button class="no-print" onclick="window.print()">{{ __('🖨️ প্রিন্ট') }}</button>
<h2 style="margin-bottom:0;display:flex;align-items:center;gap:10px"><img src="{{ \App\Support\Brand::logo() }}" alt="" style="width:44px;height:44px;object-fit:contain">{{ \App\Models\Setting::get('company_name') }}</h2>
<div class="muted">{{ \App\Models\Setting::get('company_address') }} {{ \App\Models\Setting::get('company_phone') }}</div>
<hr>
<table style="border:none">
    <tr style="border:none">
        <td style="border:none"><b>{{ __('ইনভয়েস:') }}</b> {{ $order->order_no }}<br><b>{{ __('তারিখ:') }}</b> {{ $order->placed_at?->format('d/m/Y') }}<br><b>{{ __('পেমেন্ট:') }}</b> {{ __('status.' . $order->payment_type) }} ({{ __('status.' . $order->payment_status) }})</td>
        <td style="border:none" class="r"><b>{{ $order->shopkeeper->profile?->business_name }}</b><br>{{ $order->shopkeeper->name }} — {{ $order->shopkeeper->phone }}<br>{{ $order->deliveryAddress() }}@if ($order->addressNote())<br>{{ __('ঠিকানার নোট:') }} {{ $order->addressNote() }}@endif<br>{{ __('শপ:') }} {{ $order->shop->name }}</td>
    </tr>
</table>
<table>
    <thead><tr><th>#</th><th>{{ __('প্রোডাক্ট') }}</th><th class="r">{{ __('দাম') }}</th><th class="r">{{ __('পরিমাণ') }}</th><th class="r">{{ __('মোট') }}</th></tr></thead>
    <tbody>
    @foreach ($order->items as $i => $it)
        <tr><td>{{ $i + 1 }}</td><td>{{ $it->product_name_snapshot }}</td><td class="r">{{ number_format($it->unit_price, 2) }}</td><td class="r">{{ $it->qty }}</td><td class="r">{{ number_format($it->line_total, 2) }}</td></tr>
    @endforeach
    @if ((float) $order->discount > 0)
        <tr><td colspan="4" class="r">{{ __('সাবটোটাল') }}</td><td class="r">{{ number_format($order->subtotal, 2) }}</td></tr>
        <tr><td colspan="4" class="r">{{ __('কুপন ছাড়') }} ({{ $order->coupon_code }})</td><td class="r">− {{ number_format($order->discount, 2) }}</td></tr>
    @endif
    <tr><td colspan="4" class="r"><b>{{ __('মোট') }}</b></td><td class="r"><b>{{ __('৳') }} {{ number_format($order->total, 2) }}</b></td></tr>
    </tbody>
</table>
<p style="margin-top:50px; display:flex; justify-content:space-between"><span>{{ __('গ্রাহকের স্বাক্ষর ____________') }}</span><span>{{ __('শপের স্বাক্ষর ____________') }}</span></p>
</body>
</html>

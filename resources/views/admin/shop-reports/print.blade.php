{{-- প্রিন্টযোগ্য শপ রিপোর্ট (মাসিক বা যেকোনো সময়): ব্রাউজারের Print → প্রিন্টার বা "Save as PDF" --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('শপ রিপোর্ট') }} — {{ $shop->name }} — {{ $label }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Hind Siliguri', sans-serif; max-width: 900px; margin: 20px auto; color: #222; font-size: 13px; }
        h2, h3 { margin: 18px 0 6px; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #ccc; padding: 5px 7px; text-align: left; vertical-align: top; }
        th { background: #f3f4f6; }
        .r { text-align: right; } .muted { color: #666; }
        .grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }
        .box { border: 1px solid #ddd; border-radius: 8px; padding: 8px; }
        .box b { display: block; font-size: 16px; }
        .sign { display: flex; justify-content: space-between; margin-top: 60px; }
        .sign div { border-top: 1px solid #333; width: 220px; text-align: center; padding-top: 4px; }
        @media print { .no-print { display: none; } body { margin: 0; } h3 { break-after: avoid; } tr { break-inside: avoid; } }
    </style>
</head>
<body>
@php $s = $summary; $tk = fn ($v) => '৳' . number_format((float) $v, 2); @endphp
<button class="no-print" onclick="window.print()">🖨 {{ __('প্রিন্ট / PDF') }}</button>
<h2 style="display:flex;align-items:center;gap:10px;margin-bottom:0"><img src="{{ \App\Support\Brand::logo() }}" alt="" style="width:44px;height:44px;object-fit:contain">{{ \App\Models\Setting::get('company_name') }}</h2>
<div class="muted">{{ \App\Models\Setting::get('company_address') }} {{ \App\Models\Setting::get('company_phone') }}</div>
<hr>
<table style="border:none"><tr>
    <td style="border:none"><b>{{ __('শপ রিপোর্ট') }}</b><br>{{ $shop->name }}<br>{{ $shop->upazila?->label }}, {{ $shop->upazila?->district?->label }}</td>
    <td style="border:none" class="r"><b>{{ __('সময়') }}:</b> {{ $label }}<br><b>{{ __('ম্যানেজার') }}:</b> {{ $shop->manager?->name ?? '—' }} {{ $shop->manager?->phone }}<br><b>{{ __('প্রিন্ট') }}:</b> {{ now()->format('d/m/Y h:i A') }}</td>
</tr></table>

<h3>{{ __('সারসংক্ষেপ') }}</h3>
<div class="grid">
    <div class="box">{{ __('মোট বিক্রি') }}<b>{{ $tk($s['sales']) }}</b>{{ __(':n অর্ডার', ['n' => $s['orders']]) }}</div>
    <div class="box">{{ __('ক্যাশ বিক্রি') }}<b>{{ $tk($s['cash_sales']) }}</b></div>
    <div class="box">{{ __('ক্রেডিট বিক্রি') }}<b>{{ $tk($s['credit_sales']) }}</b></div>
    <div class="box">{{ __('কিস্তি আদায়') }}<b>{{ $tk($s['collection']) }}</b></div>
    <div class="box">{{ __('স্টকে যোগ (প্রোডাক্ট)') }}<b>{{ number_format($s['stock_in_qty']) }}</b></div>
    <div class="box">{{ __('বিক্রি হওয়া পণ্য') }}<b>{{ number_format($s['items_sold']) }}</b></div>
    <div class="box">{{ __('সার্ভিস + ডেলিভারি চার্জ') }}<b>{{ $tk($s['service_charge'] + $s['delivery_charge']) }}</b></div>
    <div class="box">{{ __('নতুন দোকানদার') }}<b>{{ $s['new_shopkeepers'] }}</b>{{ __('ডেলিভারড') }}: {{ $s['delivered'] }}</div>
</div>

<h3>{{ __('কোন প্রোডাক্ট কত বিক্রি') }}</h3>
<table><thead><tr><th>#</th><th>{{ __('প্রোডাক্ট') }}</th><th class="r">{{ __('অর্ডার') }}</th><th class="r">{{ __('পরিমাণ') }}</th><th class="r">{{ __('টাকা') }}</th></tr></thead><tbody>
@forelse ($items as $i => $it)<tr><td>{{ $i + 1 }}</td><td>{{ $it->product_name_snapshot }}</td><td class="r">{{ $it->orders }}</td><td class="r">{{ $it->qty }}</td><td class="r">{{ $tk($it->amount) }}</td></tr>
@empty<tr><td colspan="5" class="muted">{{ __('কিছু নেই') }}</td></tr>@endforelse
</tbody></table>

<h3>{{ __('স্টকে যোগ করা প্রোডাক্ট') }}</h3>
<table><thead><tr><th>{{ __('তারিখ') }}</th><th>{{ __('প্রোডাক্ট') }}</th><th class="r">{{ __('পরিমাণ') }}</th><th>{{ __('নোট') }}</th><th>{{ __('কে') }}</th></tr></thead><tbody>
@forelse ($stockIn as $m)<tr><td>{{ $m->created_at->format('d/m/Y') }}</td><td>{{ $m->shopStock?->product?->name }}</td><td class="r">{{ $m->qty > 0 ? '+' : '' }}{{ $m->qty }}</td><td>{{ $m->note }}</td><td>{{ $m->creator?->name }}</td></tr>
@empty<tr><td colspan="5" class="muted">{{ __('কিছু নেই') }}</td></tr>@endforelse
</tbody></table>

<h3>{{ __('বিক্রির রসিদ (অর্ডার)') }}</h3>
<table><thead><tr><th>{{ __('তারিখ') }}</th><th>{{ __('অর্ডার নং') }}</th><th>{{ __('দোকানদার') }}</th><th>{{ __('পেমেন্ট') }}</th><th>{{ __('স্ট্যাটাস') }}</th><th class="r">{{ __('টাকা') }}</th></tr></thead><tbody>
@forelse ($orders as $o)<tr><td>{{ $o->placed_at?->format('d/m/Y') }}</td><td>{{ $o->order_no }}</td><td>{{ $o->shopkeeper?->profile?->business_name ?? $o->shopkeeper?->name }} ({{ $o->shopkeeper?->phone }})</td><td>{{ __('status.' . $o->payment_type) }}</td><td>{{ __('status.' . $o->status) }}</td><td class="r">{{ $tk($o->total) }}</td></tr>
@empty<tr><td colspan="6" class="muted">{{ __('কিছু নেই') }}</td></tr>@endforelse
@if ($orders->isNotEmpty())<tr><th colspan="5" class="r">{{ __('মোট (বাতিল ছাড়া)') }}</th><th class="r">{{ $tk($s['sales']) }}</th></tr>@endif
</tbody></table>

<h3>{{ __('আদায়ের রসিদ (পেমেন্ট)') }}</h3>
<table><thead><tr><th>{{ __('তারিখ') }}</th><th>{{ __('রসিদ / tran_id') }}</th><th>{{ __('দোকানদার') }}</th><th>{{ __('উদ্দেশ্য') }}</th><th>{{ __('মাধ্যম') }}</th><th class="r">{{ __('টাকা') }}</th></tr></thead><tbody>
@forelse ($payments as $p)<tr><td>{{ $p->paid_at?->format('d/m/Y') }}</td><td>{{ $p->receipt_no ?: $p->tran_id }}</td><td>{{ $p->user?->name }} ({{ $p->user?->phone }})</td><td>{{ __('status.' . $p->purpose) }} {{ $p->plan?->order?->order_no }}</td><td>{{ \App\Support\GatewayCatalog::label($p->gateway, $p->card_gateway_id) }}</td><td class="r">{{ $tk($p->amount) }}</td></tr>
@empty<tr><td colspan="6" class="muted">{{ __('কিছু নেই') }}</td></tr>@endforelse
@if ($payments->isNotEmpty())<tr><th colspan="5" class="r">{{ __('মোট') }}</th><th class="r">{{ $tk($payments->sum('amount')) }}</th></tr>@endif
</tbody></table>

<div class="sign"><div>{{ __('শপ ম্যানেজারের স্বাক্ষর') }}</div><div>{{ __('অ্যাডমিনের স্বাক্ষর') }}</div></div>
</body>
</html>

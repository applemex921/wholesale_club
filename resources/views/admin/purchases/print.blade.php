{{-- প্রিন্টযোগ্য ক্রয় হিসাব (ব্রাউজারের Print → প্রিন্টার বা "Save as PDF") --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('ক্রয় হিসাব') }} — {{ $shop?->name ?? __('সব শপ') }} — {{ $label }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Hind Siliguri', sans-serif; max-width: 900px; margin: 20px auto; color: #222; font-size: 13px; }
        h2, h3 { margin: 18px 0 6px; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #ccc; padding: 5px 7px; text-align: left; vertical-align: top; }
        th { background: #f3f4f6; }
        .r { text-align: right; } .muted { color: #666; }
        .sign { display: flex; justify-content: space-between; margin-top: 60px; }
        .sign div { border-top: 1px solid #333; width: 220px; text-align: center; padding-top: 4px; }
        @media print { .no-print { display: none; } body { margin: 0; } tr { break-inside: avoid; } }
    </style>
</head>
<body>
@php $tk = fn ($v) => '৳' . number_format((float) $v, 2); @endphp
<button class="no-print" onclick="window.print()">🖨 {{ __('প্রিন্ট / PDF') }}</button>
<h2 style="display:flex;align-items:center;gap:10px;margin-bottom:0"><img src="{{ \App\Support\Brand::logo() }}" alt="" style="width:44px;height:44px;object-fit:contain">{{ \App\Models\Setting::get('company_name') }}</h2>
<div class="muted">{{ \App\Models\Setting::get('company_address') }} {{ \App\Models\Setting::get('company_phone') }}</div>
<hr>
<table style="border:none"><tr>
    <td style="border:none"><b>{{ __('ক্রয় হিসাব') }}</b><br>{{ $shop?->name ?? __('সব শপ') }}@if ($shop)<br>{{ $shop->upazila?->label }}, {{ $shop->upazila?->district?->label }}@endif</td>
    <td style="border:none" class="r"><b>{{ __('সময়') }}:</b> {{ $label }}@if ($shop)<br><b>{{ __('ম্যানেজার') }}:</b> {{ $shop->manager?->name ?? '—' }}@endif<br><b>{{ __('প্রিন্ট') }}:</b> {{ now()->format('d/m/Y h:i A') }}</td>
</tr></table>

<h3>{{ __('সারসংক্ষেপ') }}</h3>
<table><tr><th>{{ __('মোট ক্রয় খরচ') }}</th><th>{{ __('মোট কেনা পরিমাণ') }}</th><th>{{ __('কতবার ক্রয়') }}</th></tr>
<tr><td><b>{{ $tk($totals['cost']) }}</b></td><td>{{ number_format($totals['qty']) }}</td><td>{{ $totals['entries'] }}</td></tr></table>

<h3>{{ __('প্রোডাক্ট অনুযায়ী ক্রয়') }}</h3>
<table><tr><th>{{ __('প্রোডাক্ট') }}</th><th class="r">{{ __('পরিমাণ') }}</th><th class="r">{{ __('কেনা দাম (কম–বেশি)') }}</th><th class="r">{{ __('মোট খরচ') }}</th></tr>
@forelse ($byProduct as $p)
<tr><td>{{ $p->name }} <span class="muted">({{ $p->sku }})</span></td><td class="r">{{ number_format($p->qty) }} {{ $p->unit }}</td><td class="r">@if ($p->min_cost !== null){{ $tk($p->min_cost) }}@if ((float) $p->max_cost !== (float) $p->min_cost) – {{ $tk($p->max_cost) }}@endif @else — @endif</td><td class="r">{{ $tk($p->cost) }}</td></tr>
@empty <tr><td colspan="4" class="muted">{{ __('এই সময়ে কোনো ক্রয় নেই') }}</td></tr> @endforelse
</table>

<h3>{{ __('সব ক্রয়ের রসিদ') }}</h3>
<table><tr><th>{{ __('তারিখ') }}</th><th>{{ __('প্রোডাক্ট') }}</th><th class="r">{{ __('পরিমাণ') }}</th><th class="r">{{ __('দাম') }}</th><th class="r">{{ __('মোট') }}</th><th>{{ __('সাপ্লায়ার / চালান') }}</th></tr>
@forelse ($rows as $m)
<tr><td>{{ $m->created_at->format('d/m/Y') }}</td><td>{{ $m->shopStock?->product?->name }}@if (! $shop) <span class="muted">· {{ $m->shopStock?->shop?->name }}</span>@endif</td><td class="r">{{ number_format($m->qty) }}</td><td class="r">{{ $m->unit_cost !== null ? $tk($m->unit_cost) : '—' }}</td><td class="r">{{ $m->unit_cost !== null ? $tk($m->unit_cost * $m->qty) : '—' }}</td><td>{{ $m->supplier ?? '—' }}@if ($m->invoice_no) #{{ $m->invoice_no }}@endif</td></tr>
@empty <tr><td colspan="6" class="muted">{{ __('এই সময়ে কোনো ক্রয় নেই') }}</td></tr> @endforelse
</table>

<div class="sign"><div>{{ __('শপ ম্যানেজারের স্বাক্ষর') }}</div><div>{{ __('অ্যাডমিনের স্বাক্ষর') }}</div></div>
</body>
</html>

{{-- v5.0 পেন্ডিং সাপ্লায়ার পেমেন্টের প্রিন্ট তালিকা (ব্যাংকে/বিকাশে পাঠানোর সময় সাথে রাখার জন্য) --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head><meta charset="utf-8"><title>{{ __('সাপ্লায়ার পেমেন্ট তালিকা') }}</title>
<style>body{font-family:'Hind Siliguri',system-ui,sans-serif;margin:24px;color:#111}h1{font-size:20px;margin:0}table{width:100%;border-collapse:collapse;margin-top:14px;font-size:13px}th,td{border:1px solid #ccc;padding:6px;text-align:left}th{background:#f1f5f9}.r{text-align:right}.muted{color:#666;font-size:12px}@media print{.no-print{display:none}}</style></head>
<body onload="window.print()">
<button class="no-print" onclick="window.print()">{{ __('প্রিন্ট') }}</button>
<h1>{{ \App\Models\Setting::get('company_name') }} — {{ __('সাপ্লায়ার পেমেন্ট তালিকা (ট্রান্সফার পেন্ডিং)') }}</h1>
<div class="muted">{{ now()->format('d/m/Y h:i A') }}</div>
<table><thead><tr><th>#</th><th>{{ __('নং') }}</th><th>{{ __('সাপ্লায়ার') }}</th><th>{{ __('মোবাইল') }}</th><th>{{ __('অ্যাকাউন্ট') }}</th><th class="r">{{ __('টাকা') }}</th><th>TrxID</th></tr></thead><tbody>
@foreach ($payouts as $i => $p)
    <tr><td>{{ $i + 1 }}</td><td>{{ $p->payout_no }}</td><td>{{ $p->supplier?->business_name }}</td><td>{{ $p->supplier?->user?->phone }}</td><td>{{ $p->accountText() }}</td><td class="r">৳{{ number_format((float) $p->amount, 2) }}</td><td style="width:120px"></td></tr>
@endforeach
<tr><th colspan="5" class="r">{{ __('মোট') }}</th><th class="r">৳{{ number_format((float) $total, 2) }}</th><th></th></tr>
</tbody></table>
</body></html>

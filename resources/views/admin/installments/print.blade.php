{{-- আজকের ডিউ লিস্ট প্রিন্ট (মাঠে কালেকশনের জন্য) — PDF v1.1 --}}
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8"><title>{{ __('আজকের ডিউ লিস্ট') }} {{ today()->format('d/m/Y') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Hind Siliguri', sans-serif; max-width: 900px; margin: 20px auto; color: #222; font-size: 14px; }
        table { width: 100%; border-collapse: collapse; } th, td { border: 1px solid #bbb; padding: 6px 8px; text-align: left; }
        th { background: #f1f5f9; } .r { text-align: right; } .muted { color: #666; font-size: 12px; } @media print { .no-print { display: none; } }
    </style>
</head>
<body>
<button class="no-print" onclick="window.print()">{{ __('প্রিন্ট') }}</button>
<h2 style="margin:8px 0 0">{{ \App\Models\Setting::get('company_name') }} — {{ __('আজকের ডিউ লিস্ট') }}</h2>
<div class="muted">{{ $shop?->name ?? __('সব শপ') }} · {{ today()->format('d/m/Y') }}</div>
@php $grand = 0; @endphp
<table style="margin-top:12px">
    <thead><tr><th>#</th><th>{{ __('দোকানদার') }}</th><th>{{ __('মোবাইল') }}</th><th>{{ __('অর্ডার') }}</th><th class="r">{{ __('কিস্তি') }}</th><th class="r">{{ __('পাওনা') }}</th><th style="width:110px">{{ __('আদায়') }}</th></tr></thead>
    <tbody>
    @forelse ($groups->values() as $i => $rows)
        @php $plan = $rows->first()->plan; $due = $rows->sum(fn ($r) => (float) $r->amount - (float) $r->paid_amount); $grand += $due; @endphp
        <tr><td>{{ $i + 1 }}</td><td>{{ $plan->user?->profile?->business_name }}<div class="muted">{{ $plan->user?->name }}</div></td><td>{{ $plan->user?->phone }}</td><td>{{ $plan->order?->order_no }}</td>
            <td class="r">{{ $rows->count() }}</td><td class="r"><b>{{ number_format($due, 2) }}</b></td><td></td></tr>
    @empty
        <tr><td colspan="7" style="text-align:center">{{ __('আজ কোনো ডিউ নেই') }}</td></tr>
    @endforelse
    </tbody>
    <tfoot><tr><th colspan="5" class="r">{{ __('মোট') }}</th><th class="r">{{ number_format($grand, 2) }}</th><th></th></tr></tfoot>
</table>
</body>
</html>

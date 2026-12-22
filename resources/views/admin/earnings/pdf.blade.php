{{--
| শপ ম্যানেজারের PDF স্টেটমেন্ট (mPDF — VoucherService::pdfFromHtml)। flex/grid চলে না, তাই টেবিল দিয়ে লেআউট।
| অংশ: হেডার, সারসংক্ষেপ, মাসভিত্তিক বিক্রি ও প্রফিট, জমা হওয়া প্রফিট, উইথড্র, ডেলিভারড অর্ডার, ক্রয়, স্বাক্ষর।
--}}
@php $tk = fn ($v) => '৳' . number_format((float) $v, 2); $pct = fn ($v) => rtrim(rtrim(number_format((float) $v, 3), '0'), '.') . '%'; @endphp
<html>
<head>
<style>
    body { font-family: hindsiliguri; font-size: 10pt; color: #1f2937; }
    .title { font-size: 18pt; font-weight: bold; color: #4338ca; }
    .badge { background: #4338ca; color: #fff; padding: 4px 10px; font-size: 12pt; font-weight: bold; }
    h3 { font-size: 11.5pt; color: #4338ca; margin: 12px 0 4px; border-bottom: 1px solid #c7d2fe; padding-bottom: 2px; }
    table.grid { width: 100%; border-collapse: collapse; }
    table.grid th { background: #eef2ff; border: 1px solid #d1d5db; padding: 4px; text-align: left; font-size: 9pt; }
    table.grid td { border: 1px solid #d1d5db; padding: 4px; font-size: 9pt; }
    .r { text-align: right; }
    .muted { color: #6b7280; font-size: 8.5pt; }
    .box { border: 1px solid #c7d2fe; background-color: #f5f7ff; padding: 6px; }
    .big { font-size: 13pt; font-weight: bold; }
    .green { color: #047857; }
</style>
</head>
<body>
<table width="100%">
    <tr>
        <td width="60%"><div class="title">{{ \App\Models\Setting::get('company_name') }}</div><div class="muted">{{ \App\Models\Setting::get('company_address') }} {{ \App\Models\Setting::get('company_phone') }}</div></td>
        <td width="40%" class="r"><span class="badge">শপ ম্যানেজার স্টেটমেন্ট</span><br><br>সময়: <b>{{ $label }}</b><br><span class="muted">তৈরি: {{ now()->format('d/m/Y h:i A') }}</span></td>
    </tr>
</table>

<h3>ম্যানেজার ও শপ</h3>
<table class="grid">
    <tr><th width="20%">ম্যানেজার</th><td width="30%">{{ $manager->name }}<br><span class="muted">{{ $manager->phone }}</span></td>
        <th width="20%">শপ</th><td width="30%">{{ $shop?->name ?? '—' }}@if ($shop)<br><span class="muted">{{ $shop->upazila?->label }}, {{ $shop->upazila?->district?->label }}</span>@endif</td></tr>
</table>

<h3>সারসংক্ষেপ ({{ $label }})</h3>
<table width="100%" cellspacing="4">
    <tr>
        <td class="box" width="25%">মোট বিক্রি<br><span class="big">{{ $tk($sales) }}</span><br><span class="muted">{{ $orderCount }} টি ডেলিভারড অর্ডার</span></td>
        <td class="box" width="25%">এই সময়ের প্রফিট<br><span class="big green">{{ $tk(collect($months)->sum(fn ($m) => (float) $m['amount'])) }}</span><br><span class="muted">মাসভিত্তিক হিসাব নিচে</span></td>
        <td class="box" width="25%">মোট ক্রয় খরচ<br><span class="big">{{ $tk($purchaseCost) }}</span><br><span class="muted">{{ $purchases->count() }} বার ক্রয়</span></td>
        <td class="box" width="25%">বর্তমান প্রফিট ব্যালেন্স<br><span class="big green">{{ $tk($summary['balance']) }}</span><br><span class="muted">মোট পেয়েছেন {{ $tk($summary['earned']) }}</span></td>
    </tr>
</table>

<h3>মাসভিত্তিক বিক্রি ও প্রফিট</h3>
<table class="grid">
    <tr><th>মাস</th><th class="r">অর্ডার</th><th class="r">বিক্রি</th><th class="r">হার</th><th class="r">প্রফিট</th><th>অবস্থা</th></tr>
    @foreach ($months as $m)
        <tr><td>{{ $m['label'] }}@if ($m['partial']) <span class="muted">(আংশিক)</span>@endif</td><td class="r">{{ $m['orders'] }}</td><td class="r">{{ $tk($m['sales']) }}</td><td class="r">{{ $pct($m['rate']) }}</td><td class="r"><b>{{ $tk($m['amount']) }}</b></td><td>{{ $m['credited'] ? 'জমা হয়েছে' : 'আনুমানিক (মাস শেষে জমা)' }}</td></tr>
    @endforeach
</table>

<h3>উইথড্র</h3>
<table class="grid">
    <tr><th>নং</th><th>তারিখ</th><th>মাধ্যম</th><th class="r">টাকা</th><th>অবস্থা</th><th>TrxID</th></tr>
    @forelse ($withdrawals as $w)
        <tr><td>{{ $w->withdrawal_no }}</td><td>{{ $w->created_at->format('d/m/Y') }}</td><td>{{ \App\Models\ManagerWithdrawal::METHODS[$w->method] ?? $w->method }} {{ $w->account_no }}</td><td class="r">{{ $tk($w->amount) }}</td>
            <td>{{ ['pending' => 'অপেক্ষমাণ', 'paid' => 'পরিশোধিত', 'rejected' => 'বাতিল'][$w->status] ?? $w->status }}</td><td>{{ $w->trx_id ?? '—' }}</td></tr>
    @empty <tr><td colspan="6" class="muted">এই সময়ে কোনো উইথড্র নেই</td></tr> @endforelse
    <tr><td colspan="6" class="muted">সব মিলিয়ে: পেয়েছেন {{ $tk($summary['earned']) }} · উইথড্র হয়েছে {{ $tk($summary['paid']) }} · অপেক্ষমাণ {{ $tk($summary['pending']) }} · বাকি {{ $tk($summary['balance']) }}</td></tr>
</table>

<h3>ডেলিভারড অর্ডার (বিক্রি)</h3>
<table class="grid">
    <tr><th>অর্ডার নং</th><th>ডেলিভারি</th><th>দোকানদার</th><th>পেমেন্ট</th><th class="r">পণ্যমূল্য (ছাড় বাদে)</th></tr>
    @forelse ($orders as $o)
        <tr><td>{{ $o->order_no }}</td><td>{{ $o->delivered_at?->format('d/m/Y') }}</td><td>{{ $o->shopkeeper?->profile?->business_name ?? $o->shopkeeper?->name }} <span class="muted">{{ $o->shopkeeper?->phone }}</span></td>
            <td>{{ ['wallet' => 'মেইন ব্যালেন্স', 'reward' => 'রিওয়ার্ড', 'credit' => 'ক্রেডিট', 'gateway' => 'অনলাইন', 'manual' => 'ম্যানুয়াল'][$o->payment_type] ?? $o->payment_type }}</td>
            <td class="r">{{ $tk((float) $o->subtotal - (float) $o->discount) }}</td></tr>
    @empty <tr><td colspan="5" class="muted">এই সময়ে কোনো ডেলিভারড অর্ডার নেই</td></tr> @endforelse
    @if ($orders->count())<tr><td colspan="4" class="r"><b>মোট</b></td><td class="r"><b>{{ $tk($sales) }}</b></td></tr>@endif
</table>

<h3>ক্রয় (কোন প্রোডাক্ট কত দিয়ে কেনা)</h3>
<table class="grid">
    <tr><th>তারিখ</th><th>প্রোডাক্ট</th><th class="r">পরিমাণ</th><th class="r">কেনা দাম</th><th class="r">মোট</th><th>সাপ্লায়ার</th></tr>
    @forelse ($purchases as $p)
        <tr><td>{{ $p->created_at->format('d/m/Y') }}</td><td>{{ $p->shopStock?->product?->name }}</td><td class="r">{{ $p->qty }} {{ $p->shopStock?->product?->unit }}</td>
            <td class="r">{{ $p->unit_cost !== null ? $tk($p->unit_cost) : '—' }}</td><td class="r">{{ $p->unit_cost !== null ? $tk($p->unit_cost * $p->qty) : '—' }}</td><td>{{ $p->supplier ?? '—' }}</td></tr>
    @empty <tr><td colspan="6" class="muted">এই সময়ে কোনো ক্রয় নেই</td></tr> @endforelse
</table>

<table width="100%" style="margin-top: 45px">
    <tr><td width="50%" style="text-align:center"><span style="border-top: 1px solid #333; padding-top: 3px">শপ ম্যানেজারের স্বাক্ষর</span></td>
        <td width="50%" style="text-align:center"><span style="border-top: 1px solid #333; padding-top: 3px">অ্যাডমিনের স্বাক্ষর</span></td></tr>
</table>
<p class="muted" style="margin-top: 12px">প্রফিটের হিসাব: শুধু ডেলিভারড অর্ডারের পণ্যমূল্য (ছাড় বাদে, চার্জ ছাড়া) গোনা হয়। অ্যাডমিন নির্ধারিত ধাপ অনুযায়ী হার; যে ধাপে পৌঁছায় পুরো মাসের বিক্রিতে সেই হার।</p>
</body>
</html>

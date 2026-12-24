{{--
| রেগুলার ভাউচার = ইনভয়েস (mPDF রেন্ডার করে — VoucherService দেখো)। প্রতিটি অর্ডারে একটি ইনভয়েস।
| ক্রেডিট অর্ডারে এর সাথে আলাদা "ক্রেডিট এগ্রিমেন্ট" (voucher/agreement.blade.php) — সেলফি + সিগনেচার সেখানে।
| mPDF সাধারণ HTML টেবিল ও সীমিত CSS বোঝে; flex/grid কাজ করে না, তাই টেবিল দিয়ে লেআউট।
| অংশগুলো: হেডার, দোকানদারের তথ্য, অর্ডার, ক্রেডিট, শর্তাবলী, স্ট্যাম্প ব্লক, সিগনেচার, QR ভেরিফিকেশন।
--}}
@php
    use App\Support\BanglaNumber as BN;
    $schedule = $plan ? $plan->installments()->orderBy('sequence')->get() : collect();
    $isCredit = $order->payment_type === 'credit' && $plan;
    $order->loadMissing('payments');
    $payStatus = ['paid' => 'পরিশোধিত', 'unpaid' => 'অপরিশোধিত', 'credit' => 'ক্রেডিট (কিস্তিতে পরিশোধ)', 'refunded' => 'ফেরত দেওয়া হয়েছে'][$order->payment_status] ?? $order->payment_status;
    if ($isCredit && $plan->status === 'completed') { $payStatus = 'সম্পূর্ণ পরিশোধিত (সব কিস্তি)'; }
    $payMethod = ['wallet' => 'মেইন ব্যালেন্স (ওয়ালেট)', 'reward' => 'রিওয়ার্ড ব্যালেন্স', 'credit' => 'ক্রেডিট (দৈনিক কিস্তি)', 'manual' => 'ম্যানুয়াল পেমেন্ট (TrxID)'][$order->payment_type] ?? 'অনলাইন পেমেন্ট';
    $gwPay = $order->payments->firstWhere('status', 'success');
    if ($order->payment_type === 'gateway' && $gwPay) { $payMethod .= ' · ' . \App\Support\GatewayCatalog::label($gwPay->gateway, $gwPay->card_gateway_id); }
    $delStatus = ['delivered' => 'ডেলিভারি হয়েছে', 'shipped' => 'পথে আছে (পাঠানো হয়েছে)', 'cancelled' => 'বাতিল'][$order->status] ?? 'ডেলিভারি বাকি';
    $payable = $order->payable();
@endphp
<html>
<head>
<style>
    body { font-family: hindsiliguri; font-size: 10.5pt; color: #1f2937; }
    .head td { vertical-align: middle; }
    .title { font-size: 20pt; font-weight: bold; color: #065f46; }
    .badge { background: #065f46; color: #fff; padding: 4px 10px; font-size: 13pt; font-weight: bold; }
    h3 { font-size: 11.5pt; color: #065f46; margin: 10px 0 4px; border-bottom: 1px solid #a7f3d0; padding-bottom: 2px; }
    table.grid { width: 100%; border-collapse: collapse; }
    table.grid th { background: #ecfdf5; border: 1px solid #d1d5db; padding: 4px; text-align: left; font-size: 9.5pt; }
    table.grid td { border: 1px solid #d1d5db; padding: 4px; font-size: 9.5pt; }
    .r { text-align: right; }
    .muted { color: #6b7280; font-size: 8.5pt; }
    .stamp { border: 3px double #b45309; padding: 10px; text-align: center; color: #92400e; background-color: #fffbeb; }
    .stamp-amt { font-size: 15pt; font-weight: bold; }
</style>
</head>
<body>

{{-- ===== হেডার ===== --}}
<table width="100%" class="head">
    <tr>
        <td width="60%">
            <div class="title">{{ $company }}</div>
            <div class="muted">{{ \App\Models\Setting::get('company_address') }} {{ \App\Models\Setting::get('company_phone') }}</div>
        </td>
        <td width="40%" class="r">
            <span class="badge">ইনভয়েস</span><br><br>
            ইনভয়েস নং: <b>{{ $voucherNo }}</b><br>
            @if ($isCredit && $agreementNo)এগ্রিমেন্ট নং: {{ $agreementNo }}<br>@endif
            কেনার তারিখ: {{ BN::digits(($order->placed_at ?? $order->created_at)->format('d/m/Y')) }}
            @if ($version > 1)<br><span class="muted">সংশোধিত ভার্সন {{ BN::digits($version) }}</span>@endif
        </td>
    </tr>
</table>

{{-- ===== দোকানদারের তথ্য ===== --}}
<h3>দোকানদারের তথ্য</h3>
<table width="100%">
    <tr>
        <td width="78%" style="vertical-align: top">
            <table class="grid">
                <tr><th width="30%">নাম</th><td>{{ $user->name }}</td></tr>
                <tr><th>দোকানের নাম</th><td>{{ $profile->business_name }}</td></tr>
                <tr><th>মোবাইল</th><td>{{ BN::digits($user->phone) }}</td></tr>
                <tr><th>ঠিকানা</th><td>{{ $profile->address }}, {{ $profile->upazila?->name_bn }}, {{ $profile->upazila?->district?->name_bn }}</td></tr>
                @if ($order->deliveryAddress())<tr><th>ডেলিভারি ঠিকানা</th><td>{{ $order->deliveryAddress() }}@if ($order->addressNote()) ({{ $order->addressNote() }})@endif</td></tr>@endif
                <tr><th>NID</th><td>{{ $profile->maskedNid() }}</td></tr>
            </table>
        </td>
        <td width="22%" style="text-align: center; vertical-align: top">
            @if ($photo)<img src="{{ $photo }}" style="width: 110px; height: 120px; border: 1px solid #9ca3af;">@endif
        </td>
    </tr>
</table>

{{-- ===== অর্ডার তথ্য ===== --}}
<h3>অর্ডার তথ্য — অর্ডার নং {{ $order->order_no }} | শপ: {{ $order->shop->name }}</h3>
<table class="grid">
    <tr><th>#</th><th>প্রোডাক্ট</th><th class="r">পরিমাণ</th><th class="r">দাম</th><th class="r">মোট</th></tr>
    @foreach ($order->items as $i => $it)
        <tr><td>{{ BN::digits($i + 1) }}</td><td>{{ $it->product_name_snapshot }}</td><td class="r">{{ BN::digits($it->qty) }}</td>
            <td class="r">{{ BN::money($it->unit_price) }}</td><td class="r">{{ BN::money($it->line_total) }}</td></tr>
    @endforeach
    <tr><td colspan="4" class="r">কেনার পরিমাণ (Purchase Amount)</td><td class="r">{{ BN::money($order->subtotal) }}</td></tr>
    @if ((float) $order->discount > 0)<tr><td colspan="4" class="r">ছাড় (কুপন {{ $order->coupon_code }})</td><td class="r">− {{ BN::money($order->discount) }}</td></tr>@endif
    <tr><td colspan="4" class="r">সার্ভিস চার্জ</td><td class="r">{{ BN::money($order->service_charge) }}</td></tr>
    <tr><td colspan="4" class="r">ডেলিভারি চার্জ</td><td class="r">{{ BN::money($order->delivery_charge) }}</td></tr>
    <tr><td colspan="4" class="r"><b>মোট পরিশোধযোগ্য (Total Payable)</b></td><td class="r"><b>{{ BN::money($payable) }}</b></td></tr>
</table>
<div class="muted">কথায়: {{ BN::takaInWords($payable) }}</div>

{{-- ===== পেমেন্ট ও ডেলিভারি ===== --}}
<h3>পেমেন্ট ও ডেলিভারি</h3>
<table class="grid">
    <tr><th width="30%">ইনভয়েস নং</th><td>{{ $voucherNo }}</td><th width="22%">কেনার তারিখ</th><td>{{ BN::digits(($order->placed_at ?? $order->created_at)->format('d/m/Y h:i A')) }}</td></tr>
    <tr><th>পেমেন্ট মেথড</th><td>{{ $payMethod }}</td><th>পেমেন্ট স্ট্যাটাস</th><td><b>{{ $payStatus }}</b></td></tr>
    <tr><th>ডেলিভারি স্ট্যাটাস</th><td><b>{{ $delStatus }}</b></td><th>{{ $order->delivered_at ? 'ডেলিভারির তারিখ' : 'সম্ভাব্য ডেলিভারি' }}</th><td>{{ BN::digits(($order->delivered_at ?? $order->expected_delivery_at)?->format('d/m/Y') ?? '—') }}</td></tr>
    @if ($order->tracking_no)<tr><th>কুরিয়ার / ট্র্যাকিং</th><td colspan="3">{{ $order->courier_name }} {{ $order->tracking_no }}</td></tr>@endif
    @if ((float) $order->cashback_amount > 0)<tr><th>ক্যাশব্যাক</th><td colspan="3">{{ BN::money($order->cashback_amount) }} ({{ ($order->cashbackAward?->status ?? '') === 'credited' ? 'জমা হয়েছে' : ($isCredit ? 'সব কিস্তি শোধ হলে রিওয়ার্ডে জমা হবে' : 'ডেলিভারির পর রিওয়ার্ডে জমা হবে') }})</td></tr>@endif
</table>

@if ($isCredit)
{{-- ===== ক্রেডিট সারসংক্ষেপ (বিস্তারিত শর্ত, সেলফি ও সিগনেচার এগ্রিমেন্টে) ===== --}}
<h3>ক্রেডিট সারসংক্ষেপ</h3>
<table class="grid">
    <tr><th width="35%">লোনের মেয়াদ</th><td>{{ $plan->tenor_days ? BN::digits($plan->tenor_days) . ' দিন (চার্জ ' . BN::digits(rtrim(rtrim((string) $plan->charge_percent, '0'), '.')) . '%)' : 'দৈনিক কিস্তি' }}</td></tr>
    <tr><th>মোট পরিশোধযোগ্য (ক্রেডিট)</th><td><b>{{ BN::money($plan->total_payable) }}</b></td></tr>
    <tr><th>দৈনিক কিস্তি × সংখ্যা</th><td>{{ BN::money($plan->daily_amount) }} × {{ BN::digits($plan->total_installments) }}</td></tr>
</table>
<div class="muted">* কিস্তি শুরু হবে পণ্য ডেলিভারির পরের দিন থেকে। স্বাক্ষরিত ক্রেডিট এগ্রিমেন্ট: {{ $agreementNo ?: 'আলাদা PDF' }}</div>
@endif

{{-- ===== সিগনেচার ===== --}}
<table width="100%" style="margin-top: 14px">
    <tr>
        <td width="50%" style="text-align: center; vertical-align: bottom">
            <div style="height: 55px"></div>
            <div style="border-top: 1px solid #374151; width: 70%; margin: 0 auto">গ্রহীতা (দোকানদার)</div>
            <div class="muted">{{ $user->name }}</div>
        </td>
        <td width="50%" style="text-align: center; vertical-align: bottom">
            <div style="height: 55px; color: #065f46; font-weight: bold; padding-top: 18px">{{ $company }}</div>
            <div style="border-top: 1px solid #374151; width: 70%; margin: 0 auto">কোম্পানি প্রতিনিধি / সিল</div>
            <div class="muted">{{ \App\Models\Setting::get('company_representative') }}</div>
        </td>
    </tr>
</table>

{{-- ===== QR ভেরিফিকেশন ===== --}}
<table width="100%" style="margin-top: 14px; border-top: 1px dashed #9ca3af">
    <tr>
        <td width="18%" style="padding-top: 6px"><img src="data:image/svg+xml;base64,{{ base64_encode($qrSvg) }}" style="width: 95px; height: 95px"></td>
        <td style="vertical-align: middle" class="muted">
            QR কোড স্ক্যান করে ইনভয়েসটি সঠিক কিনা যাচাই করুন:<br>
            <b>{{ route('voucher.verify', $voucherNo) }}</b><br>
            এই PDF এর SHA-256 হ্যাশ সিস্টেমে সংরক্ষিত আছে; ফাইলে কোনো পরিবর্তন করলে তা ধরা পড়বে।
        </td>
    </tr>
</table>
</body>
</html>

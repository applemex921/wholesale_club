{{--
| ক্রেডিট এগ্রিমেন্ট ভাউচার (v5.0) — শুধু ক্রেডিট অর্ডারে, ইনভয়েসের পাশাপাশি আলাদা PDF।
| এখানে থাকে: দুই পক্ষ, দোকানদারের সেলফি (অর্ডারের সময় তোলা), ডিজিটাল সিগনেচার, লোনের মেয়াদ/চার্জ/রিওয়ার্ড,
| পুরো কিস্তির তালিকা, শর্তাবলী, স্ট্যাম্প ব্লক, সম্মতির প্রমাণ (সময়, IP, ছবি/সিগনেচারের হ্যাশ), QR ভেরিফিকেশন।
| mPDF সাধারণ HTML টেবিল বোঝে; flex/grid কাজ করে না।
--}}
@php
    use App\Support\BanglaNumber as BN;
    use App\Support\Agreement as AG;
    $schedule = $plan ? $plan->installments()->orderBy('sequence')->get() : collect();
    $pct = fn ($v) => BN::digits(rtrim(rtrim((string) $v, '0'), '.'));
    $chunks = $schedule->chunk((int) max(1, ceil($schedule->count() / 3)));
    // v6.1: লেখা/রং/কোন অংশ দেখাবে — সুপার অ্যাডমিন → সেটআপ → এগ্রিমেন্ট (App\Support\Agreement)
    $c1 = AG::color('agr_color');
    $c2 = AG::color('agr_accent');
    $fs = max(7, min(14, (float) AG::get('agr_font_size')));
    $agTerms = $terms ?? AG::get('agr_terms');
    $small = ['{company}' => $company, '{name}' => $user->name, '{phone}' => $user->phone, '{order_no}' => $order->order_no, '{agreement_no}' => $voucherNo];
@endphp
@if (AG::htmlMode())
@php
    $productsTable = '<table class="grid" width="100%" style="border-collapse:collapse"><tr><th>#</th><th>প্রোডাক্ট</th><th>পরিমাণ</th><th>দাম</th><th>মোট</th></tr>';
    foreach ($order->items as $i => $it) {
        $productsTable .= '<tr><td>' . BN::digits($i + 1) . '</td><td>' . e($it->product_name_snapshot) . '</td><td>' . BN::digits($it->qty) . '</td><td>' . BN::money($it->unit_price) . '</td><td>' . BN::money($it->line_total) . '</td></tr>';
    }
    $productsTable .= '</table>';
    $scheduleTable = '<table class="grid" width="100%" style="border-collapse:collapse"><tr><th>#</th><th>তারিখ</th><th>টাকা</th></tr>';
    foreach ($schedule as $inst) {
        $scheduleTable .= '<tr><td>' . BN::digits($inst->sequence) . '</td><td>' . BN::digits($inst->due_date->format('d/m/y')) . '</td><td>' . BN::money($inst->amount) . '</td></tr>';
    }
    $scheduleTable .= '</table>';
    $logoPath = public_path(ltrim(parse_url(\App\Support\Brand::logo(), PHP_URL_PATH) ?? '', '/'));
    $vars = [
        '{company}' => e($company), '{company_address}' => e((string) \App\Models\Setting::get('company_address')), '{company_phone}' => e((string) \App\Models\Setting::get('company_phone')),
        '{representative}' => e((string) \App\Models\Setting::get('company_representative')), '{title}' => e(AG::get('agr_title')),
        '{logo}' => is_file($logoPath) ? '<img src="' . $logoPath . '" style="height:50px">' : '',
        '{agreement_no}' => e($voucherNo), '{order_no}' => e($order->order_no), '{invoice_no}' => e((string) $invoiceNo),
        '{date}' => BN::digits(($order->placed_at ?? $order->created_at ?? now())->format('d/m/Y h:i A')),
        '{name}' => e($user->name), '{business_name}' => e((string) $profile->business_name), '{phone}' => BN::digits($user->phone),
        '{address}' => e(trim($profile->address . ', ' . $profile->upazila?->name_bn . ', ' . $profile->upazila?->district?->name_bn, ', ')),
        '{delivery_address}' => e($order->deliveryAddress()),
        '{nid}' => e((string) $profile->maskedNid()), '{shop}' => e((string) $order->shop?->name),
        '{total}' => BN::money($order->total), '{down_payment}' => BN::money($order->down_payment ?? 0),
        '{principal}' => $plan ? BN::money($plan->principal) : '', '{principal_words}' => $plan ? BN::takaInWords($plan->principal) : '',
        '{charge}' => $plan ? BN::money($plan->service_charge) : '', '{payable}' => $plan ? BN::money($plan->total_payable) : BN::money($order->total),
        '{daily}' => $plan ? BN::money($plan->daily_amount) : '', '{installments}' => $plan ? BN::digits($plan->total_installments) . ' টি' : '',
        '{tenor}' => $plan ? ($plan->tenor_days ? BN::digits($plan->tenor_days) . ' দিন' : 'দৈনিক কিস্তি') : '',
        '{start_date}' => $plan?->start_date ? BN::digits($plan->start_date->format('d/m/Y')) : 'ডেলিভারির পরের দিন', '{end_date}' => $plan?->end_date ? BN::digits($plan->end_date->format('d/m/Y')) : '',
        '{products_table}' => $productsTable, '{schedule_table}' => $scheduleTable,
        '{selfie}' => $photo ? '<img src="' . $photo . '" style="width:115px;height:130px;border:1px solid #999">' : '',
        '{signature}' => $signature ? '<img src="' . $signature . '" style="height:60px">' : '',
        '{qr}' => '<img src="data:image/svg+xml;base64,' . base64_encode($qrSvg) . '" style="width:90px;height:90px">',
        '{verify_url}' => e(route('voucher.verify', $voucherNo)), '{terms}' => nl2br(e($agTerms)),
        '{consent}' => 'সম্মতি: ' . ($order->consent_at ? BN::digits($order->consent_at->format('d/m/Y H:i:s')) : '—') . ' · IP ' . e((string) ($order->consent_ip ?? '—')) . ' · ছবির হ্যাশ ' . e((string) ($order->photo_hash ?? '—')),
    ];
@endphp
<html><head><meta charset="utf-8"></head><body>{!! strtr((string) \App\Models\Setting::get('agr_html'), $vars) !!}</body></html>
@else
<html>
<head>
<style>
    body { font-family: hindsiliguri; font-size: {{ $fs }}pt; color: #1f2937; }
    .title { font-size: 19pt; font-weight: bold; color: {{ $c1 }}; }
    .badge { background: {{ $c1 }}; color: #fff; padding: 4px 10px; font-size: 12.5pt; font-weight: bold; }
    h3 { font-size: 11pt; color: {{ $c1 }}; margin: 9px 0 4px; border-bottom: 1px solid {{ $c1 }}33; padding-bottom: 2px; }
    table.grid { width: 100%; border-collapse: collapse; }
    table.grid th { background: {{ $c2 }}; border: 1px solid #d1d5db; padding: 3px 4px; text-align: left; font-size: 9pt; }
    table.grid td { border: 1px solid #d1d5db; padding: 3px 4px; font-size: 9pt; }
    table.sch td, table.sch th { font-size: 8pt; padding: 2px 3px; }
    .r { text-align: right; }
    .muted { color: #6b7280; font-size: 8pt; }
    .stamp { border: 3px double #b45309; padding: 8px; text-align: center; color: #92400e; background-color: #fffbeb; }
    .stamp-amt { font-size: 14pt; font-weight: bold; }
    .box { border: 1px solid {{ $c1 }}55; background: {{ $c2 }}; padding: 6px; }
</style>
</head>
<body>

<table width="100%">
    <tr>
        <td width="58%">
            <div class="title">{{ $company }}</div>
            <div class="muted">{{ \App\Models\Setting::get('company_address') }} {{ \App\Models\Setting::get('company_phone') }}</div>
        </td>
        <td width="42%" class="r">
            <span class="badge">{{ AG::get('agr_title') }}</span><br><br>
            এগ্রিমেন্ট নং: <b>{{ $voucherNo }}</b><br>
            অর্ডার নং: {{ $order->order_no }} @if ($invoiceNo)· ইনভয়েস {{ $invoiceNo }}@endif<br>
            তারিখ: {{ BN::digits(($order->placed_at ?? $order->created_at)->format('d/m/Y h:i A')) }}
            @if ($version > 1)<br><span class="muted">সংশোধিত ভার্সন {{ BN::digits($version) }}</span>@endif
        </td>
    </tr>
</table>

<div class="box" style="margin-top: 6px">{!! nl2br(e(AG::fill(AG::get('agr_intro'), $small))) !!}</div>

<h3>{{ AG::get('agr_party_heading') }}</h3>
<table width="100%">
    <tr>
        <td width="76%" style="vertical-align: top">
            <table class="grid">
                <tr><th width="30%">নাম</th><td>{{ $user->name }}</td></tr>
                <tr><th>দোকানের নাম</th><td>{{ $profile->business_name }}</td></tr>
                <tr><th>মোবাইল</th><td>{{ BN::digits($user->phone) }}</td></tr>
                <tr><th>ঠিকানা</th><td>{{ $profile->address }}, {{ $profile->upazila?->name_bn }}, {{ $profile->upazila?->district?->name_bn }}</td></tr>
                @if ($order->deliveryAddress())<tr><th>ডেলিভারি ঠিকানা</th><td>{{ $order->deliveryAddress() }}@if ($order->addressNote()) ({{ $order->addressNote() }})@endif</td></tr>@endif
                <tr><th>NID</th><td>{{ $profile->maskedNid() }}</td></tr>
                <tr><th>শপ</th><td>{{ $order->shop?->name }}</td></tr>
            </table>
        </td>
        <td width="24%" style="text-align: center; vertical-align: top">
            @if (! AG::on('agr_show_selfie'))
            @elseif ($photo)<img src="{{ $photo }}" style="width: 115px; height: 130px; border: 1px solid #7c3aed;">@else<div style="width: 115px; height: 130px; border: 1px dashed #9ca3af"></div>@endif
            <div class="muted">সেলফি (অর্ডারের সময় তোলা)</div>
        </td>
    </tr>
</table>

@if (AG::on('agr_show_products'))
<h3>পণ্য</h3>
<table class="grid">
    <tr><th>#</th><th>প্রোডাক্ট</th><th class="r">পরিমাণ</th><th class="r">দাম</th><th class="r">মোট</th></tr>
    @foreach ($order->items as $i => $it)
        <tr><td>{{ BN::digits($i + 1) }}</td><td>{{ $it->product_name_snapshot }}</td><td class="r">{{ BN::digits($it->qty) }}</td>
            <td class="r">{{ BN::money($it->unit_price) }}</td><td class="r">{{ BN::money($it->line_total) }}</td></tr>
    @endforeach
    <tr><td colspan="4" class="r">পণ্যের মোট (ছাড় ও চার্জসহ)</td><td class="r"><b>{{ BN::money($order->total) }}</b></td></tr>
    @if ((float) $order->down_payment > 0)<tr><td colspan="4" class="r">অগ্রিম (ডাউন-পেমেন্ট)</td><td class="r">− {{ BN::money($order->down_payment) }}</td></tr>@endif
</table>
@endif

@if ($plan && AG::on('agr_show_loan'))
<h3>লোনের শর্ত</h3>
<table class="grid">
    <tr><th width="35%">লোনের আসল (Principal)</th><td><b>{{ BN::money($plan->principal) }}</b> ({{ BN::takaInWords($plan->principal) }})</td></tr>
    <tr><th>মেয়াদ</th><td>{{ $plan->tenor_days ? BN::digits($plan->tenor_days) . ' দিন' : 'দৈনিক কিস্তি' }}</td></tr>
    <tr><th>চার্জ</th><td>{{ BN::money($plan->service_charge) }} @if ($plan->charge_percent !== null)({{ $pct($plan->charge_percent) }}%)@endif</td></tr>
    <tr><th>মোট পরিশোধযোগ্য</th><td><b>{{ BN::money($plan->total_payable) }}</b> ({{ BN::takaInWords($plan->total_payable) }})</td></tr>
    <tr><th>দৈনিক কিস্তি</th><td>{{ BN::money($plan->daily_amount) }} × {{ BN::digits($plan->total_installments) }} টি @if ($schedule->count() && (float) $schedule->last()->amount != (float) $plan->daily_amount)(শেষ কিস্তি {{ BN::money($schedule->last()->amount) }})@endif</td></tr>
    <tr><th>কিস্তি শুরু</th><td>পণ্য ডেলিভারি সম্পন্ন হওয়ার পরের দিন থেকে @if ($order->delivered_at)({{ BN::digits($plan->start_date->format('d/m/Y')) }} — {{ BN::digits($plan->end_date->format('d/m/Y')) }})@endif</td></tr>
    @if ((float) $plan->reward_percent > 0)
        <tr><th>আগাম পরিশোধের রিওয়ার্ড</th><td>নির্ধারিত শেষ তারিখের আগে পুরো লোন শোধ করলে আসলের {{ $pct($plan->reward_percent) }}% ({{ BN::money(\App\Support\Money::fromPaisa((int) floor(\App\Support\Money::toPaisa($plan->principal) * (float) $plan->reward_percent / 100))) }}) রিওয়ার্ড ব্যালেন্সে জমা হবে।</td></tr>
    @endif
</table>
@endif

@if ($plan && AG::on('agr_show_schedule'))
<h3>কিস্তির তালিকা @if (! $order->delivered_at)<span class="muted">(তারিখগুলো ডেলিভারির পরে নিশ্চিত হবে)</span>@endif</h3>
<table width="100%"><tr>
@foreach ($chunks as $chunk)
    <td width="33%" style="vertical-align: top; padding-right: 4px">
        <table class="grid sch">
            <tr><th>#</th><th>তারিখ</th><th class="r">টাকা</th></tr>
            @foreach ($chunk as $inst)
                <tr><td>{{ BN::digits($inst->sequence) }}</td><td>{{ BN::digits($inst->due_date->format('d/m/y')) }}</td><td class="r">{{ BN::money($inst->amount) }}</td></tr>
            @endforeach
        </table>
    </td>
@endforeach
</tr></table>
@endif

<table width="100%" style="margin-top: 6px">
    <tr>
        <td width="66%" style="vertical-align: top">
            <h3>{{ AG::get('agr_terms_heading') }}</h3>
            <div style="font-size: 9pt">{!! nl2br(e($agTerms)) !!}</div>
            @if (trim(AG::get('agr_extra_heading') . AG::get('agr_extra_text')) !== '')
                <h3>{{ AG::get('agr_extra_heading') }}</h3>
                <div style="font-size: 9pt">{!! nl2br(e(AG::fill(AG::get('agr_extra_text'), $small))) !!}</div>
            @endif
        </td>
        <td width="34%" style="vertical-align: top; padding-left: 10px">
            @if (AG::on('agr_show_stamp'))
            <table width="100%" style="border-collapse: collapse"><tr>
                <td class="stamp">{!! nl2br(e(AG::get('agr_stamp_text'))) !!}<br><span style="font-size: 8pt">(ডিজাইন)</span></td>
            </tr></table>
            <div class="muted" style="text-align: center">ডিজিটাল চুক্তি; সরকারি ই-স্ট্যাম্প নয়</div>
            @endif
        </td>
    </tr>
</table>

<table width="100%" style="margin-top: 10px">
    <tr>
        <td width="50%" style="text-align: center; vertical-align: bottom">
            @if ($signature)<img src="{{ $signature }}" style="height: 60px;">@else<div style="height: 60px"></div>@endif
            <div style="border-top: 1px solid #374151; width: 75%; margin: 0 auto">{{ AG::get('agr_sign_second') }}</div>
            <div class="muted">{{ $user->name }}@if ($order->terms_accepted_at) — {{ BN::digits($order->terms_accepted_at->format('d/m/Y h:i A')) }}@endif</div>
        </td>
        <td width="50%" style="text-align: center; vertical-align: bottom">
            <div style="height: 60px; color: #4c1d95; font-weight: bold; padding-top: 20px">{{ $company }}</div>
            <div style="border-top: 1px solid #374151; width: 75%; margin: 0 auto">{{ AG::get('agr_sign_first') }}</div>
            <div class="muted">{{ \App\Models\Setting::get('company_representative') }}</div>
        </td>
    </tr>
</table>

@if (trim(AG::get('agr_footer')) !== '')<div style="margin-top: 6px; font-size: 9pt">{!! nl2br(e(AG::fill(AG::get('agr_footer'), $small))) !!}</div>@endif
@if (AG::on('agr_show_proof'))
<div class="muted" style="margin-top: 6px">
    সম্মতির প্রমাণ: শর্তাবলী ভার্সন {{ $order->terms_version ?? '—' }} · সময় {{ $order->consent_at ? BN::digits($order->consent_at->format('d/m/Y H:i:s')) : '—' }} · IP {{ $order->consent_ip ?? '—' }}<br>
    ছবির হ্যাশ: {{ $order->photo_hash ?? '—' }}<br>সিগনেচারের হ্যাশ: {{ $order->signature_hash ?? '—' }}
</div>
@endif
@if (AG::on('agr_show_qr'))
<table width="100%" style="margin-top: 8px; border-top: 1px dashed #9ca3af">
    <tr>
        <td width="18%" style="padding-top: 6px"><img src="data:image/svg+xml;base64,{{ base64_encode($qrSvg) }}" style="width: 90px; height: 90px"></td>
        <td style="vertical-align: middle" class="muted">
            QR কোড স্ক্যান করে এগ্রিমেন্টটি সঠিক কিনা যাচাই করুন:<br><b>{{ route('voucher.verify', $voucherNo) }}</b><br>
            এই PDF এর SHA-256 হ্যাশ সিস্টেমে সংরক্ষিত আছে; ফাইলে কোনো পরিবর্তন করলে তা ধরা পড়বে।
        </td>
    </tr>
</table>
@endif
</body>
</html>
@endif

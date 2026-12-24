{{--
| অর্ডারের বিস্তারিত: আইটেম, দোকানদার, স্ট্যাটাস বাটন (কনফার্ম → প্রসেস → ডেলিভারড), ক্যানসেল,
| ক্রেডিট অর্ডার হলে ছবি + সিগনেচার + কিস্তি প্ল্যান + ভাউচার।
--}}
@extends('layouts.admin')
@section('title', __('অর্ডার ') . $order->order_no)
@section('content')
@php
    $next = ['pending' => ['confirmed', __('কনফার্ম করুন')], 'confirmed' => ['processing', __('প্রসেসিং শুরু')], 'processing' => ['shipped', __('শিপড (পাঠানো হয়েছে)')], 'shipped' => ['delivered', __('ডেলিভারড')]][$order->status] ?? null;
    $canManage = auth()->user()->can('manage', $order);
    $zonal = auth()->user()->isZonalManager(); // v5.0: জোনাল ম্যানেজার নিজের জেলার অর্ডার দেখে (স্ট্যাটাস বদলায় জেলার অর্ডার পেজ থেকে)
    $vRoute = $zonal ? 'admin.zone.vouchers.download' : 'admin.vouchers.download';
@endphp
<div class="card flex flex-wrap items-center gap-2 justify-between">
    <div class="space-x-1"><x-status :value="$order->status" /> <x-status :value="$order->payment_type" /> <x-status :value="$order->payment_status" />
        @if ($order->coupon_code)<span class="badge bg-emerald-100 text-emerald-700"><x-icon name="ticket" class="w-3.5 h-3.5" /> {{ $order->coupon_code }}</span>@endif</div>
    <div class="flex flex-wrap gap-2" x-data="{ cancel: false, ship: false }">
        @if ($canManage && $next && $next[0] === 'shipped')
            <button type="button" class="btn-primary" @click="ship = !ship"><x-icon name="truck" class="w-4 h-4" /> {{ $next[1] }} →</button>
            @unless ($needsOtp)
                <form method="POST" action="{{ route('admin.orders.status', $order) }}">@csrf
                    <input type="hidden" name="status" value="delivered"><button class="btn">{{ __('সরাসরি ডেলিভারড') }}</button></form>
            @endunless
        @elseif ($canManage && $next && ! ($next[0] === 'delivered' && $needsOtp))
            <form method="POST" action="{{ route('admin.orders.status', $order) }}">@csrf
                <input type="hidden" name="status" value="{{ $next[0] }}"><button class="btn-primary">{{ $next[1] }} →</button></form>
        @endif
        @if ($canManage && $order->isCancellable())
            <button type="button" class="btn-danger" @click="cancel = !cancel">{{ __('ক্যানসেল') }}</button>
        @endif
        <a href="{{ route($zonal ? 'admin.zone.orders.invoice' : 'admin.orders.invoice', $order) }}" target="_blank" class="btn"><x-icon name="printer" class="w-4 h-4" /> {{ __('ইনভয়েস') }}</a>
        @if ($canManage && $order->status === 'processing')
            <form x-show="ship" x-cloak method="POST" action="{{ route('admin.orders.status', $order) }}" class="w-full grid sm:grid-cols-[1fr_1fr_auto] gap-2">@csrf
                <input type="hidden" name="status" value="shipped">
                <input name="courier_name" class="input" maxlength="80" placeholder="{{ __('কুরিয়ার / ডেলিভারিম্যান (ঐচ্ছিক)') }}">
                <input name="tracking_no" class="input" maxlength="80" placeholder="{{ __('ট্র্যাকিং নম্বর (ঐচ্ছিক)') }}">
                <button class="btn-primary">{{ __('শিপড করুন') }}</button>
            </form>
        @endif
        <form x-show="cancel" x-cloak method="POST" action="{{ route('admin.orders.cancel', $order) }}" class="w-full flex gap-2">@csrf
            <input name="reason" class="input" placeholder="{{ __('ক্যানসেলের কারণ') }}" required>
            <button class="btn-danger" onclick="return confirm({{ Js::from(__('ক্যানসেল করলে স্টক, টাকা ও ক্রেডিট ফেরত যাবে। নিশ্চিত?')) }})">{{ __('নিশ্চিত') }}</button>
        </form>
    </div>
</div>

@if ($order->status === 'awaiting_payment')
    <div class="alert alert-warn"><x-icon name="hourglass" class="w-5 h-5" /><div>{{ __('এই অর্ডারের পেমেন্ট এখনো যাচাই হয়নি।') }}
        @if ($order->payment_expires_at) {{ __('অনলাইন পেমেন্টের শেষ সময়:') }} <b>{{ $order->payment_expires_at->format('d/m h:i A') }}</b>@endif
        @if (auth()->user()->isAdmin() && $order->paymentRequests->where('status', 'pending')->count()) <a href="{{ route('admin.payment-requests.index') }}" class="link-more">{{ __('পেমেন্ট যাচাই করুন →') }}</a>@endif</div></div>
@endif

{{-- ডেলিভারি কোড (PDF v1.1 B3): কোড পাঠান → দোকানদার পণ্য বুঝে কোড বলবে → কোড দিয়ে ডেলিভারড --}}
@if ($canManage && $next && $next[0] === 'delivered' && $needsOtp)
    <div class="card grid md:grid-cols-[auto_1fr_auto] gap-4 items-center" x-data="{ ov: false }">
        <x-i3d name="delivery_truck" class="w-14 h-14" />
        <div>
            <div class="card-title">{{ __('ডেলিভারি কোড দিয়ে ডেলিভারড করুন') }}</div>
            <div class="text-sm text-slate-500">{{ __('“কোড পাঠান” চাপলে দোকানদারের ফোনে ৬ ডিজিট কোড যাবে। পণ্য বুঝে পেয়ে দোকানদার কোডটি বললে নিচে লিখুন।') }}
                @if ($order->delivery_otp_sent_at)<span class="text-emerald-600">{{ __('শেষ কোড পাঠানো:') }} {{ $order->delivery_otp_sent_at->format('h:i A') }}</span>@endif</div>
            <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="mt-3 flex flex-wrap gap-2">@csrf
                <input type="hidden" name="status" value="delivered">
                <input name="delivery_otp" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" class="input w-40 text-center font-mono tracking-widest text-lg" placeholder="------" required>
                <button class="btn-success"><x-icon name="package-check" class="w-4 h-4" /> {{ __('ডেলিভারড') }}</button>
            </form>
            @if (auth()->user()->isAdmin())
                <button type="button" class="text-xs text-slate-500 underline mt-2" @click="ov = !ov">{{ __('কোড ছাড়া ডেলিভারড (শুধু অ্যাডমিন)') }}</button>
                <form method="POST" action="{{ route('admin.orders.status', $order) }}" x-show="ov" x-cloak class="mt-2 flex gap-2">@csrf
                    <input type="hidden" name="status" value="delivered">
                    <input name="override_reason" class="input" required maxlength="255" placeholder="{{ __('কারণ লিখুন (লগে থাকবে)') }}">
                    <button class="btn-danger">{{ __('ডেলিভারড') }}</button>
                </form>
            @endif
        </div>
        @feature('mg.delivery_otp')
            <form method="POST" action="{{ route('admin.orders.delivery-otp', $order) }}">@csrf<button class="btn-primary"><x-icon name="send" class="w-4 h-4" /> {{ $order->delivery_otp_sent_at ? __('আবার কোড পাঠান') : __('কোড পাঠান') }}</button></form>
        @endfeature
    </div>
@endif

{{-- v5.0: ডেলিভারি ম্যান ও সাপ্লায়ার --}}
<div class="grid lg:grid-cols-2 gap-4">
    <div class="card space-y-3">
        <div class="flex items-center gap-3"><x-i3d name="delivery_truck" class="w-10 h-10" /><div class="flex-1"><div class="card-title">{{ __('ডেলিভারি ম্যান') }}</div>
            <div class="text-sm text-slate-500">@if ($order->deliveryMan){{ $order->deliveryMan->name }} · {{ $order->deliveryMan->phone }}@if ($order->assigned_at) · {{ $order->assigned_at->format('d M, h:i A') }}@endif @if ($order->picked_up_at)<span class="badge bg-sky-100 text-sky-700">{{ __('পিকআপ হয়েছে') }}</span>@endif @else {{ __('এখনো দেওয়া হয়নি') }} @endif</div></div></div>
        @if ($deliveryMen->isNotEmpty() && Route::has('admin.orders.assign-delivery'))
            <form method="POST" action="{{ route('admin.orders.assign-delivery', $order) }}" class="flex gap-2">@csrf
                <select name="delivery_man_id" class="input"><option value="">{{ __('— কেউ না —') }}</option>@foreach ($deliveryMen as $m)<option value="{{ $m->id }}" @selected($order->delivery_man_id === $m->id)>{{ $m->name }} · {{ $m->phone }}@if ($m->upazila) · {{ $m->upazila->label }}@endif</option>@endforeach</select>
                <button class="btn-primary whitespace-nowrap">{{ __('দায়িত্ব দিন') }}</button>
            </form>
        @elseif (! in_array($order->status, ['delivered', 'cancelled'], true))
            <div class="text-xs text-slate-500">{{ __('এই জেলায় কোনো ডেলিভারি ম্যান নেই — জোনাল ও ডেলিভারি টিম থেকে যোগ করুন।') }}</div>
        @endif
        @if ($order->delivery_note)<div class="text-xs text-slate-500">{{ $order->delivery_note }}</div>@endif
    </div>
    <div class="card space-y-2">
        <div class="flex items-center gap-3"><x-i3d name="convenience_store" class="w-10 h-10" /><div class="card-title">{{ __('সাপ্লাই অর্ডার') }}</div></div>
        @forelse ($order->supplyOrders as $so)
            <div class="flex items-center justify-between gap-2 rounded-xl border border-slate-200 dark:border-white/10 px-3 py-2 text-sm">
                <div><span class="font-mono text-xs">{{ $so->supply_no }}</span> · @if (auth()->user()->isAdmin())<a href="{{ route('admin.suppliers.show', $so->supplier_id) }}" class="font-semibold text-brand-600">{{ $so->supplier?->business_name }}</a>@else <b>{{ $so->supplier?->business_name }}</b> @endif
                    <div class="text-xs text-slate-500">{{ $so->items->count() }} {{ __('টি আইটেম') }} · <x-money :amount="$so->amount" /></div></div>
                @include('admin.suppliers.partials.badge', ['row' => $so])
            </div>
        @empty
            <div class="text-sm text-slate-500">{{ __('এই অর্ডারের প্রোডাক্টে কোনো সাপ্লায়ার বাছাই করা নেই — নিজস্ব স্টক থেকে যাবে।') }}</div>
        @endforelse
    </div>
</div>

{{-- v6.1: ফেক অর্ডার চিহ্ন — রিপোর্টে আলাদা গোনা হয়, বিক্রিতে যোগ হয় না --}}
<form method="POST" action="{{ route('admin.orders.fake', $order) }}" class="card flex flex-wrap items-center gap-3 {{ $order->is_fake ? 'ring-2 ring-fuchsia-400' : '' }}">@csrf
    <x-icon name="shield" class="w-6 h-6 {{ $order->is_fake ? 'text-fuchsia-600' : 'text-slate-400' }}" />
    <div class="flex-1 min-w-[200px]">
        <div class="card-title">{{ $order->is_fake ? __('এই অর্ডারটি ফেক হিসেবে চিহ্নিত') : __('অর্ডারটি কি ফেক?') }}</div>
        <div class="text-xs text-slate-500">{{ $order->is_fake ? ($order->fake_reason ?: __('কারণ লেখা নেই')).' · '.$order->fake_marked_at?->diffForHumans() : __('ভুয়া নাম/ফোন, ফোন ধরে না, বারবার বাতিল — এমন হলে চিহ্নিত করুন। ভিজিটর রিপোর্টে আলাদা দেখাবে।') }}</div>
    </div>
    @unless ($order->is_fake)<input name="reason" maxlength="200" class="input w-auto flex-1 min-w-[180px]" placeholder="{{ __('কারণ (ঐচ্ছিক)') }}">@endunless
    <button class="btn {{ $order->is_fake ? '' : 'btn-danger' }}">{{ $order->is_fake ? __('ফেক চিহ্ন তুলে দিন') : __('ফেক হিসেবে চিহ্নিত করুন') }}</button>
</form>

<div class="grid lg:grid-cols-3 gap-4">
    <div class="card lg:col-span-2 overflow-x-auto">
        <h3 class="card-title flex items-center gap-2 mb-3">{{ __('আইটেম') }}</h3>
        <table class="tbl">
            <thead><tr><th>{{ __('প্রোডাক্ট') }}</th><th>{{ __('দাম') }}</th><th>{{ __('পরিমাণ') }}</th><th class="text-right">{{ __('মোট') }}</th></tr></thead>
            <tbody>
            @foreach ($order->items as $it)
                <tr><td>{{ $it->product_name_snapshot }}</td><td><x-money :amount="$it->unit_price" /></td><td>{{ $it->qty }}</td><td class="text-right"><x-money :amount="$it->line_total" /></td></tr>
            @endforeach
            @if ((float) $order->discount > 0)
                <tr><td colspan="3" class="text-right text-slate-500">{{ __('সাবটোটাল') }}</td><td class="text-right"><x-money :amount="$order->subtotal" /></td></tr>
                <tr><td colspan="3" class="text-right text-emerald-600">{{ __('কুপন ছাড়') }} ({{ $order->coupon_code }})</td><td class="text-right text-emerald-600">− <x-money :amount="$order->discount" /></td></tr>
            @endif
            @if ((float) $order->down_payment > 0)
                <tr><td colspan="3" class="text-right text-slate-500">{{ __('ডাউন-পেমেন্ট (ওয়ালেট)') }}</td><td class="text-right"><x-money :amount="$order->down_payment" /></td></tr>
            @endif
            @if ($order->payment_type !== 'credit' && (float) $order->service_charge > 0)
                <tr><td colspan="3" class="text-right text-slate-500">{{ __('সার্ভিস চার্জ') }}</td><td class="text-right"><x-money :amount="$order->service_charge" /></td></tr>
            @endif
            @if ((float) $order->delivery_charge > 0)
                <tr><td colspan="3" class="text-right text-slate-500">{{ __('ডেলিভারি চার্জ') }}</td><td class="text-right"><x-money :amount="$order->delivery_charge" /></td></tr>
            @endif
            <tr><td colspan="3" class="text-right font-semibold">{{ __('মোট') }}</td><td class="text-right font-bold"><x-money :amount="$order->total" /></td></tr>
            @if ($order->payment_type === 'credit' && (float) $order->service_charge > 0)
                <tr><td colspan="3" class="text-right text-slate-500">{{ __('কিস্তির সার্ভিস চার্জ') }}</td><td class="text-right"><x-money :amount="$order->service_charge" /></td></tr>
                <tr><td colspan="3" class="text-right font-semibold">{{ __('মোট দেনা') }}</td><td class="text-right font-bold"><x-money :amount="$order->payable()" /></td></tr>
            @endif
            </tbody>
        </table>
        <div class="mt-4 grid sm:grid-cols-3 gap-3 text-sm">
            <div class="rounded-xl bg-slate-50 dark:bg-white/[.03] p-3"><div class="text-xs text-slate-500">{{ __('সম্ভাব্য ডেলিভারি') }}</div><div class="font-semibold">{{ $order->delivered_at?->format('d/m/Y') ?? $order->expected_delivery_at?->format('d/m/Y') ?? '—' }}</div></div>
            <div class="rounded-xl bg-slate-50 dark:bg-white/[.03] p-3"><div class="text-xs text-slate-500">{{ __('কুরিয়ার / ট্র্যাকিং') }}</div><div class="font-semibold">{{ trim(($order->courier_name ?? '') . ' ' . ($order->tracking_no ?? '')) ?: '—' }}</div></div>
            <div class="rounded-xl bg-slate-50 dark:bg-white/[.03] p-3"><div class="text-xs text-slate-500">{{ __('ক্যাশব্যাক') }}</div><div class="font-semibold">@if ($order->cashbackAward)<x-money :amount="$order->cashbackAward->amount" /> <x-status :value="$order->cashbackAward->status" />@else — @endif</div></div>
        </div>
    </div>
    <div class="card text-sm space-y-1">
        <h3 class="card-title flex items-center gap-2 mb-3">{{ __('দোকানদার ও টাইমলাইন') }}</h3>
        <div>@if ($zonal)<b>{{ $order->shopkeeper->name }}</b>@else<a class="text-brand-600 dark:text-brand-300" href="{{ route('admin.shopkeepers.show', $order->shopkeeper) }}">{{ $order->shopkeeper->name }}</a>@endif — {{ $order->shopkeeper->phone }}</div>
        <div class="text-slate-600">{{ $order->address_snapshot['business_name'] ?? '' }}</div>
        <div class="flex gap-1.5"><x-icon name="map-pin" class="w-4 h-4 text-rose-500 shrink-0 mt-0.5" /><span><b>{{ __('ডেলিভারি ঠিকানা:') }}</b> {{ $order->deliveryAddress() }}</span></div>
        @if ($order->addressNote())<div class="text-slate-600">{{ __('ঠিকানার নোট:') }} {{ $order->addressNote() }}</div>@endif
        <div>{{ __('শপ:') }} {{ $order->shop->name }}</div>
        @if ($order->note)<div class="mt-1 rounded-lg bg-amber-50 dark:bg-amber-500/10 px-3 py-2 text-amber-800 dark:text-amber-200">{{ __('নোট:') }} {{ $order->note }}</div>@endif
        @if (! empty($order->address_snapshot['alt_phone']))<div>{{ __('বিকল্প মোবাইল:') }} {{ $order->address_snapshot['alt_phone'] }}</div>@endif
        <hr class="my-2">
        <ol class="relative border-l-2 border-slate-200 dark:border-white/10 ml-2 space-y-3">
            @forelse ($order->histories as $h)
                <li class="ml-4"><span class="absolute -left-[7px] mt-1 w-3 h-3 rounded-full bg-brand-500 ring-4 ring-brand-100 dark:ring-brand-500/20"></span>
                    <div class="font-semibold">{{ __('status.' . $h->to_status) }}</div>
                    <div class="text-xs text-slate-500">{{ $h->created_at->format('d/m/Y h:i A') }}@if ($h->user) · {{ $h->user->name }}@endif</div>
                    @if ($h->note)<div class="text-xs text-slate-600 dark:text-slate-300">{{ __($h->note) }}</div>@endif</li>
            @empty
                @foreach (['placed_at' => __('প্লেস'), 'confirmed_at' => __('কনফার্ম'), 'processing_at' => __('প্রসেসিং'), 'shipped_at' => __('শিপড'), 'delivered_at' => __('ডেলিভারড'), 'cancelled_at' => __('status.cancelled')] as $f => $l)
                    @if ($order->$f)<li class="ml-4"><span class="absolute -left-[7px] mt-1 w-3 h-3 rounded-full bg-brand-500"></span><div class="font-semibold">{{ $l }}</div><div class="text-xs text-slate-500">{{ $order->$f->format('d/m/Y H:i') }}</div></li>@endif
                @endforeach
            @endforelse
        </ol>
        @if ($order->delivery_override_reason)<div class="text-xs text-rose-600 mt-2">{{ __('কোড ছাড়া ডেলিভারি:') }} {{ $order->delivery_override_reason }}</div>@endif
        @if ($order->cancel_reason)<div class="text-red-700">{{ __('কারণ:') }} {{ $order->cancel_reason }}</div>@endif
    </div>
</div>

@if ($order->paymentRequests->isNotEmpty())
<div class="card">
    <h3 class="card-title mb-3 flex items-center gap-2"><x-i3d name="receipt" class="w-6 h-6" /> {{ __('পেমেন্ট প্রুফ') }}</h3>
    <div class="space-y-2 text-sm">@foreach ($order->paymentRequests as $r)
        <div class="flex flex-wrap items-center gap-3 rounded-xl bg-slate-50 dark:bg-white/[.03] px-3 py-2">
            <b><x-money :amount="$r->amount" /></b> <span>{{ $r->method?->name }}</span> <span class="font-mono">TrxID {{ $r->trx_id }}</span> <x-status :value="$r->status" />
            @if ($r->proof_path && auth()->user()->isAdmin())<a href="{{ route('admin.payment-requests.proof', $r) }}" target="_blank" class="link-more">{{ __('প্রুফ') }}</a>@endif
        </div>
    @endforeach</div>
</div>
@endif

@if ($order->payment_type !== 'credit' && $order->vouchers->isNotEmpty())
<div class="card text-sm">
    <h3 class="card-title flex items-center gap-2 mb-3">{{ __('ভাউচার') }}</h3>
    @include('partials.voucher-list', ['vouchers' => $order->vouchers, 'route' => $vRoute])
</div>
@endif

@if ($order->payment_type === 'credit')
<div class="grid lg:grid-cols-3 gap-4">
    <div class="card">
        <h3 class="card-title flex items-center gap-2 mb-3">{{ __('ছবি ও সিগনেচার') }}</h3>
        <div class="grid grid-cols-2 gap-2">
            @if ($order->photo_path && ! $zonal)<img src="{{ route('admin.files.show', ['order-photo', $order->id]) }}" class="rounded border">@endif
            @if ($order->signature_path && ! $zonal)<img src="{{ route('admin.files.show', ['signature', $order->id]) }}" class="rounded border bg-white">@endif
        </div>
        <div class="text-xs text-slate-500 mt-2 space-y-0.5">
            <div>{{ __('শর্তে সম্মতি:') }} {{ $order->terms_accepted_at?->format('d/m/Y H:i') ?? '—' }} @if ($order->terms_version)({{ $order->terms_version }})@endif</div>
            @if ($order->consent_ip)<div>IP: {{ $order->consent_ip }}</div>@endif
            @if ($order->signature_hash)<div class="font-mono break-all">SHA-256: {{ \Illuminate\Support\Str::limit($order->signature_hash, 24, '…') }}</div>@endif
        </div>
    </div>
    <div class="card text-sm space-y-1">
        <h3 class="card-title flex items-center gap-2 mb-3">{{ __('কিস্তি প্ল্যান') }}</h3>
        @if ($p = $order->plan)
            @if ($p->tenor_days)<div class="flex justify-between"><span>{{ __('লোনের মেয়াদ') }}</span><span class="font-semibold">{{ __(':d দিন', ['d' => $p->tenor_days]) }} · {{ rtrim(rtrim((string) $p->charge_percent, '0'), '.') }}%</span></div>@endif
            <div class="flex justify-between"><span>{{ __('আসল') }}</span><x-money :amount="$p->principal" /></div>
            <div class="flex justify-between"><span>{{ __('সার্ভিস চার্জ') }}</span><x-money :amount="$p->service_charge" /></div>
            <div class="flex justify-between font-semibold"><span>{{ __('মোট দেনা') }}</span><x-money :amount="$p->total_payable" /></div>
            <div class="flex justify-between"><span>{{ __('দৈনিক কিস্তি') }}</span><x-money :amount="$p->daily_amount" /></div>
            <div class="flex justify-between"><span>{{ __('কিস্তি সংখ্যা') }}</span><span>{{ $p->total_installments }}</span></div>
            <div class="flex justify-between"><span>{{ __('পরিশোধ') }}</span><x-money :amount="$p->paid_amount" /></div>
            <div class="flex justify-between"><span>{{ __('স্ট্যাটাস') }}</span><x-status :value="$p->status" /></div>
            @unless ($zonal)<a href="{{ route('admin.plans.show', $p) }}" class="btn w-full mt-2">{{ __('কিস্তির বিস্তারিত →') }}</a>@endunless
        @endif
    </div>
    <div class="card text-sm">
        <h3 class="card-title flex items-center gap-2 mb-3">{{ __('ইনভয়েস ও এগ্রিমেন্ট') }}</h3>
        @include('partials.voucher-list', ['vouchers' => $order->vouchers, 'route' => $vRoute])
    </div>
</div>
@endif
@endsection

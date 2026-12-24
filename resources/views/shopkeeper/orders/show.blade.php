{{-- অর্ডারের বিস্তারিত: আইটেম, স্ট্যাটাস টাইমলাইন, কিস্তি প্ল্যান, ভাউচার ডাউনলোড, ক্যানসেল/পেমেন্ট --}}
@extends('layouts.shop')
@section('title', __('অর্ডার ') . $order->order_no)
@section('content')
<div class="grid lg:grid-cols-3 gap-4">
    <div class="lg:col-span-2 space-y-4">
        @if ($order->status === 'awaiting_payment')
            @php $pendingProof = $order->paymentRequests->firstWhere('status', 'pending'); @endphp
            <div class="card space-y-3 border-amber-300! dark:border-amber-500/30!">
                <div class="flex items-center gap-3"><x-i3d name="hourglass_not_done" class="w-10 h-10" />
                    <div><div class="card-title">{{ __('পেমেন্টের অপেক্ষায়') }} — <x-money :amount="$order->total" /></div>
                        <div class="card-sub">@if ($pendingProof){{ __('আপনার পেমেন্ট (TrxID :trx) যাচাই চলছে। যাচাই হলে SMS পাবেন।', ['trx' => $pendingProof->trx_id]) }}@elseif ($order->payment_expires_at){{ __(':time এর মধ্যে পেমেন্ট না হলে অর্ডার বাতিল হবে।', ['time' => $order->payment_expires_at->format('h:i A')]) }}@else{{ __('নিচের যেকোনো মাধ্যমে পেমেন্ট করুন।') }}@endif</div></div></div>
                @unless ($pendingProof)
                    @include('partials.pay-options', ['actions' => ['online' => route('orders.pay', $order), 'manual' => route('orders.proof', $order)], 'amount' => $order->total])
                @endunless
                @foreach ($order->paymentRequests->where('status', 'rejected') as $r)
                    <div class="text-xs text-rose-600">{{ __('আগের পেমেন্ট (TrxID :trx) বাতিল:', ['trx' => $r->trx_id]) }} {{ $r->reject_reason }}</div>
                @endforeach
            </div>
        @endif
        <div class="card overflow-x-auto">
            <table class="tbl">
                <thead><tr><th>{{ __('প্রোডাক্ট') }}</th><th>{{ __('দাম') }}</th><th>{{ __('পরিমাণ') }}</th><th>{{ __('মোট') }}</th></tr></thead>
                <tbody>
                @foreach ($order->items as $it)
                    <tr><td>{{ $it->product_name_snapshot }}</td><td><x-money :amount="$it->unit_price" /></td><td>{{ $it->qty }}</td><td><x-money :amount="$it->line_total" /></td></tr>
                @endforeach
                <tr><td colspan="3" class="text-right text-slate-500">{{ __('সাবটোটাল') }}</td><td><x-money :amount="$order->subtotal" /></td></tr>
                @if ((float) $order->discount > 0)
                    <tr><td colspan="3" class="text-right text-emerald-600">{{ __('কুপন ছাড়') }} ({{ $order->coupon_code }})</td><td class="text-emerald-600">− <x-money :amount="$order->discount" /></td></tr>
                @endif
                @if ((float) $order->service_charge > 0)<tr><td colspan="3" class="text-right text-slate-500">{{ __('সার্ভিস চার্জ') }}@if ($order->payment_type === 'credit') <span class="text-xs">({{ __('কিস্তিতে') }})</span>@endif</td><td><x-money :amount="$order->service_charge" /></td></tr>@endif
                <tr><td colspan="3" class="text-right text-slate-500">{{ __('ডেলিভারি চার্জ') }}</td><td>@if ((float) $order->delivery_charge > 0)<x-money :amount="$order->delivery_charge" />@else<span class="text-emerald-600 font-semibold">{{ __('ফ্রি') }}</span>@endif</td></tr>
                <tr><td colspan="3" class="text-right font-semibold">{{ __('মোট পরিশোধযোগ্য') }}</td><td class="font-bold"><x-money :amount="$order->payable()" /></td></tr>
                @if ((float) $order->cashback_amount > 0)
                    <tr><td colspan="3" class="text-right text-violet-600">{{ __('ক্যাশব্যাক') }}</td><td class="text-violet-600 font-semibold"><x-money :amount="$order->cashback_amount" />
                        <div class="text-[11px] font-normal">{{ ($order->cashbackAward?->status ?? '') === 'credited' ? __('ওয়ালেটে জমা হয়েছে') : (($order->cashbackAward?->status ?? '') === 'cancelled' ? __('বাতিল') : ($order->payment_type === 'credit' ? __('সব কিস্তি শোধ হলে জমা হবে') : __('ডেলিভারির পর জমা হবে'))) }}</div></td></tr>
                @endif
                </tbody>
            </table>
        </div>

        @if ($order->plan)
            <div class="card space-y-2">
                <div class="flex items-center justify-between">
                    <h2 class="card-title flex items-center gap-2">{{ __('কিস্তি প্ল্যান') }}</h2>
                    <x-status :value="$order->plan->status" />
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-sm">
                    <div>{{ __('মোট পরিশোধ') }}<br><b><x-money :amount="$order->plan->total_payable" /></b></div>
                    <div>{{ __('দৈনিক কিস্তি') }}<br><b><x-money :amount="$order->plan->daily_amount" /></b></div>
                    <div>{{ __('কিস্তি সংখ্যা') }}<br><b>{{ $order->plan->total_installments }}</b></div>
                    <div>{{ __('বাকি') }}<br><b class="text-red-700"><x-money :amount="$order->plan->remaining()" /></b></div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('installments.show', $order->plan) }}" class="btn-primary btn-sm">{{ __('কিস্তির সূচি ও পেমেন্ট') }}</a>
                </div>
            </div>
        @endif
    </div>

    <div class="space-y-4">
        <div class="card space-y-2 text-sm">
            <div class="flex justify-between"><span>{{ __('স্ট্যাটাস') }}</span><x-status :value="$order->status" /></div>
            <div class="flex justify-between"><span>{{ __('পেমেন্ট') }}</span><span><x-status :value="$order->payment_type" /> @if ($order->payment_status !== $order->payment_type)<x-status :value="$order->payment_status" />@endif</span></div>
            <div class="flex justify-between"><span>{{ __('শপ') }}</span><span>{{ $order->shop->name }}</span></div>
            @if ($order->status !== 'cancelled')
                <div class="flex justify-between"><span>{{ $order->delivered_at ? __('ডেলিভারি হয়েছে') : __('সম্ভাব্য ডেলিভারি') }}</span><b>{{ ($order->delivered_at ?? $order->expected_delivery_at)?->format('d M Y') ?? '—' }}</b></div>
            @endif
            @if ($order->tracking_no)
                <div class="rounded-xl bg-sky-50 dark:bg-sky-500/10 p-2.5 text-xs"><x-icon name="truck" class="w-4 h-4 inline text-sky-600" /> {{ $order->courier_name ?: __('কুরিয়ার') }} · <b class="font-mono">{{ $order->tracking_no }}</b></div>
            @endif
            <ol class="border-t pt-3 relative space-y-3">
                @forelse ($order->histories as $h)
                    <li class="flex gap-3"><span class="mt-1 w-2.5 h-2.5 rounded-full shrink-0 {{ $loop->last ? 'bg-brand-500 ring-4 ring-brand-100 dark:ring-brand-500/20' : 'bg-slate-300 dark:bg-white/20' }}"></span>
                        <div><div class="font-semibold text-slate-800 dark:text-slate-100">{{ __('status.' . $h->to_status) }}</div><div class="text-xs text-slate-500">{{ $h->created_at->format('d/m/Y h:i A') }}</div>@if ($h->note && $h->to_status === 'cancelled')<div class="text-xs text-rose-600">{{ __($h->note) }}</div>@endif</div></li>
                @empty
                    <li class="text-slate-600"><x-icon name="clipboard-list" class="w-4 h-4 inline text-brand-500" /> {{ __('অর্ডার:') }} {{ $order->placed_at?->format('d/m/Y h:i A') }}</li>
                    @if ($order->delivered_at)<li class="text-slate-600"><x-icon name="truck" class="w-4 h-4 inline text-emerald-500" /> {{ __('ডেলিভারড:') }} {{ $order->delivered_at->format('d/m/Y h:i A') }}</li>@endif
                    @if ($order->cancelled_at)<li class="text-slate-600"><x-icon name="circle-x" class="w-4 h-4 inline text-rose-500" /> {{ __('বাতিল:') }} {{ $order->cancelled_at->format('d/m/Y h:i A') }} ({{ $order->cancel_reason }})</li>@endif
                @endforelse
            </ol>
            <div class="border-t pt-2 text-slate-600">
                {{ $order->address_snapshot['business_name'] ?? '' }}<br>{{ $order->deliveryAddress() }}@if ($order->addressNote())<br><span class="text-xs">{{ __('ঠিকানার নোট:') }} {{ $order->addressNote() }}</span>@endif<br>{{ $order->address_snapshot['phone'] ?? '' }}
            </div>
        </div>
        <div class="card space-y-2">
            @feature('sk.voucher_download')
            @foreach (array_filter([$order->currentVoucher, $order->currentAgreement]) as $v)
                <div class="flex gap-2">
                    <a href="{{ route('vouchers.download', $v) }}" class="{{ $v->isAgreement() ? 'btn' : 'btn-primary' }} flex-1"><x-icon name="download" class="w-4 h-4" /> {{ $v->kindLabel() }} {{ $v->voucher_no }}</a>
                    <a href="{{ route('vouchers.download', [$v, 'inline' => 1]) }}" target="_blank" class="btn" title="{{ __('প্রিন্ট') }}"><x-icon name="printer" class="w-4 h-4" /></a>
                </div>
            @endforeach
            @endfeature
            <a href="{{ route('orders.invoice', $order) }}" target="_blank" class="btn w-full"><x-icon name="printer" class="w-4 h-4" /> {{ __('ইনভয়েস প্রিন্ট') }}</a>
            @feature('sk.catalog')
                <form method="POST" action="{{ route('orders.reorder', $order) }}">@csrf<button class="btn w-full"><x-icon name="refresh-cw" class="w-4 h-4" /> {{ __('আবার অর্ডার করুন') }}</button></form>
            @endfeature
            @if (in_array($order->status, ['pending', 'awaiting_payment'], true))
                <form method="POST" action="{{ route('orders.cancel', $order) }}" onsubmit="return confirm({{ Js::from(__('অর্ডারটি বাতিল করবেন?')) }})">
                    @csrf<button class="btn-danger w-full">{{ __('অর্ডার বাতিল করুন') }}</button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection

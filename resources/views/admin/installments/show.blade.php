{{-- একটি কিস্তি প্ল্যানের সব কিস্তি, পেমেন্ট হিস্ট্রি, এবং ম্যানুয়াল ক্যাশ কালেকশন ফর্ম --}}
@extends('layouts.admin')
@section('title', __('কিস্তি প্ল্যান — ') . $plan->user->name)
@section('content')
<div class="grid lg:grid-cols-3 gap-4">
    <div class="card text-sm space-y-1">
        <div class="flex justify-between"><span>{{ __('দোকানদার') }}</span><a class="text-brand-600 dark:text-brand-300" href="{{ route('admin.shopkeepers.show', $plan->user) }}">{{ $plan->user->name }}</a></div>
        <div class="flex justify-between"><span>{{ __('অর্ডার') }}</span><a class="text-brand-600 dark:text-brand-300" href="{{ route('admin.orders.show', $plan->order) }}">{{ $plan->order->order_no }}</a></div>
        <div class="flex justify-between"><span>{{ __('ভাউচার') }}</span>@if ($plan->order->currentVoucher)<a class="text-brand-600 dark:text-brand-300" href="{{ route('admin.vouchers.download', $plan->order->currentVoucher) }}">{{ $plan->order->currentVoucher->voucher_no }}</a>@else — @endif</div>
        <div class="flex justify-between"><span>{{ __('আসল') }}</span><x-money :amount="$plan->principal" /></div>
        <div class="flex justify-between"><span>{{ __('সার্ভিস চার্জ') }}</span><x-money :amount="$plan->service_charge" /></div>
        <div class="flex justify-between font-semibold"><span>{{ __('মোট দেনা') }}</span><x-money :amount="$plan->total_payable" /></div>
        <div class="flex justify-between"><span>{{ __('দৈনিক কিস্তি') }}</span><x-money :amount="$plan->daily_amount" /></div>
        <div class="flex justify-between"><span>{{ __('পরিশোধ') }}</span><x-money :amount="$plan->paid_amount" /></div>
        <div class="flex justify-between font-bold text-red-700"><span>{{ __('বাকি') }}</span><x-money :amount="$plan->remaining()" /></div>
        <div class="flex justify-between"><span>{{ __('স্ট্যাটাস') }}</span><x-status :value="$plan->status" /></div>
    </div>

    @if (in_array($plan->status, ['active', 'defaulted'], true) && auth()->user()->can('collect', $plan))
    <form method="POST" action="{{ route('admin.plans.manual-payment', $plan) }}" class="card space-y-2">@csrf
        <h3 class="card-title flex items-center gap-2"><x-icon name="hand-coins" class="w-5 h-5 text-emerald-500" /> {{ __('ক্যাশ কালেকশন এন্ট্রি') }}</h3>
        <p class="text-xs text-slate-500">{{ __('শপে হাতে টাকা নিলে এখানে এন্ট্রি দিন। টাকা সবচেয়ে পুরনো বাকি কিস্তি থেকে ক্রমানুসারে কাটবে।') }}</p>
        <input type="number" step="0.01" min="1" max="{{ $plan->remaining() }}" name="amount" class="input" placeholder="{{ __('টাকা') }}" required>
        <div class="text-xs text-slate-500">{{ __('রিসিপ্ট নম্বর অটো তৈরি হবে (RC-…)।') }}</div>
        <input name="note" class="input" placeholder="{{ __('নোট (ঐচ্ছিক)') }}">
        <button class="btn-primary w-full" onclick="return confirm({{ Js::from(__('এন্ট্রি নিশ্চিত?')) }})">{{ __('এন্ট্রি দিন') }}</button>
    </form>
    @endif

    <div class="card overflow-x-auto">
        <h3 class="card-title flex items-center gap-2 mb-3">{{ __('পেমেন্ট হিস্ট্রি') }}</h3>
        <table class="tbl"><tbody>
        @forelse ($plan->payments->sortByDesc('id') as $pm)
            <tr x-data="{ r: false }"><td class="text-xs">{{ $pm->created_at->format('d/m H:i') }}</td><td><x-money :amount="$pm->amount" /></td><td><x-status :value="$pm->gateway" /></td><td><x-status :value="$pm->status" />@if ($pm->reversal_status === 'requested')<span class="badge bg-amber-100 text-amber-700 ml-1">{{ __('রিভার্সাল অনুরোধ') }}</span>@endif</td>
                <td class="text-xs whitespace-nowrap">@if ($pm->receipt_no && in_array($pm->status, ['success', 'reversed'], true))<a href="{{ route('admin.payments.receipt', $pm) }}" target="_blank" class="link-more text-xs">{{ $pm->receipt_no }}</a>@else{{ $pm->receipt_no }}@endif {{ $pm->collector?->name }}
                    @if ($pm->gateway === 'manual' && $pm->status === 'success' && ! $pm->reversal_status && str_starts_with((string) $pm->tran_id, 'CASH'))
                        @feature('mg.reversal_request')<button type="button" class="text-rose-600 underline ml-1" @click="r = !r">{{ __('ভুল এন্ট্রি?') }}</button>
                        <form method="POST" action="{{ route('admin.payments.reversal', $pm) }}" x-show="r" x-cloak class="flex gap-1 mt-1">@csrf<input name="reason" class="input py-1! text-xs" required placeholder="{{ __('কারণ') }}"><button class="btn btn-sm">OK</button></form>@endfeature
                    @endif
                    @if ($pm->reversal_status === 'requested' && auth()->user()->isAdmin())
                        <form method="POST" action="{{ route('admin.payments.reversal.decide', $pm) }}" class="inline">@csrf<input type="hidden" name="decision" value="approve"><button class="btn-success btn-sm">{{ __('রিভার্স') }}</button></form>
                    @endif</td></tr>
        @empty <tr><td class="text-slate-500">{{ __('কোনো পেমেন্ট নেই') }}</td></tr> @endforelse
        </tbody></table>
    </div>
</div>

<div class="grid lg:grid-cols-2 gap-4">
    @feature('mg.collection_notes')
    <div class="card space-y-3">
        <h3 class="card-title flex items-center gap-2"><x-i3d name="memo" class="w-6 h-6" /> {{ __('আদায় নোট') }}</h3>
        <form method="POST" action="{{ route('admin.plans.notes', $plan) }}" class="grid sm:grid-cols-[1fr_auto] gap-2">@csrf
            <input name="note" class="input" required maxlength="500" placeholder="{{ __('যেমন: ফোন করেছি, কাল দেবে বলেছে') }}">
            <div class="flex gap-2"><select name="outcome" class="input">@foreach (\App\Models\CollectionNote::OUTCOMES as $k => $v)<option value="{{ $k }}">{{ __($v) }}</option>@endforeach</select>
                <input type="date" name="promised_date" class="input w-40" title="{{ __('প্রতিশ্রুত তারিখ') }}"><button class="btn-primary">{{ __('সেভ') }}</button></div>
        </form>
        <div class="space-y-2 max-h-64 overflow-y-auto">@forelse ($plan->notes as $n)
            <div class="rounded-xl bg-slate-50 dark:bg-white/[.03] px-3 py-2 text-sm"><div>{{ $n->note }}</div>
                <div class="text-xs text-slate-500">{{ __(\App\Models\CollectionNote::OUTCOMES[$n->outcome] ?? $n->outcome) }}@if ($n->promised_date) · {{ __('তারিখ:') }} {{ $n->promised_date->format('d/m/Y') }}@endif · {{ $n->author?->name }} · {{ $n->created_at->format('d/m h:i A') }}</div></div>
        @empty <div class="text-sm text-slate-500">{{ __('কোনো নোট নেই') }}</div> @endforelse</div>
    </div>
    @endfeature
    @if (auth()->user()->isAdmin() && in_array($plan->status, ['active', 'defaulted'], true))
    <form method="POST" action="{{ route('admin.plans.reschedule', $plan) }}" class="card space-y-3">@csrf
        <h3 class="card-title flex items-center gap-2"><x-i3d name="spiral_calendar" class="w-6 h-6" /> {{ __('কিস্তির তারিখ নতুন করে সাজান') }}</h3>
        <p class="text-xs text-slate-500">{{ __('বাকি কিস্তিগুলো নতুন তারিখ থেকে প্রতিদিন একটি করে সাজানো হবে (যেমন অসুস্থতা/দুর্যোগে)।') }}</p>
        <div class="grid sm:grid-cols-2 gap-2"><input type="date" name="start" min="{{ today()->toDateString() }}" class="input" required><input name="reason" class="input" required maxlength="255" placeholder="{{ __('কারণ') }}"></div>
        <button class="btn" onclick="return confirm({{ Js::from(__('নিশ্চিত?')) }})">{{ __('সাজান') }}</button>
        @if ($plan->rescheduled_count)<div class="text-xs text-slate-500">{{ __('আগে :count বার সাজানো হয়েছে', ['count' => $plan->rescheduled_count]) }}</div>@endif
    </form>
    @endif
</div>

<div class="card overflow-x-auto">
    <h3 class="card-title flex items-center gap-2 mb-3">{{ __('সব কিস্তি') }}</h3>
    <table class="tbl">
        <thead><tr><th>#</th><th>{{ __('ডিউ তারিখ') }}</th><th>{{ __('পরিমাণ') }}</th><th>{{ __('পরিশোধ') }}</th><th>{{ __('বাকি') }}</th><th>{{ __('স্ট্যাটাস') }}</th><th>{{ __('পরিশোধের সময়') }}</th>@if (auth()->user()->isAdmin())<th></th>@endif</tr></thead>
        <tbody>
        @foreach ($plan->installments as $i)
            <tr class="{{ $i->status === 'overdue' ? 'bg-red-50' : '' }}">
                <td>{{ $i->sequence }}</td><td>{{ $i->due_date->format('d/m/Y') }}</td><td><x-money :amount="$i->amount" /></td>
                <td><x-money :amount="$i->paid_amount" /></td><td><x-money :amount="$i->due()" /></td><td><x-status :value="$i->status" /></td>
                <td class="text-xs">{{ $i->paid_at?->format('d/m/Y H:i') }}@if ($i->waived_at)<div class="text-violet-600">{{ __('মওকুফ:') }} {{ $i->waive_reason }}</div>@endif</td>
                @if (auth()->user()->isAdmin())<td x-data="{ w: false }">@if (! $i->waived_at && $i->status !== 'paid' && in_array($plan->status, ['active', 'defaulted'], true))
                    <button type="button" class="btn btn-sm" @click="w = !w">{{ __('মওকুফ') }}</button>
                    <form method="POST" action="{{ route('admin.installments.waive', $i) }}" x-show="w" x-cloak class="flex gap-1 mt-1">@csrf<input name="reason" class="input py-1! text-xs" required placeholder="{{ __('কারণ') }}"><button class="btn btn-sm">OK</button></form>
                @endif</td>@endif
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection

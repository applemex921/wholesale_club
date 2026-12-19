{{-- ক্রেডিট অ্যাকাউন্ট: লিমিট, যোগ্যতা, ফিল্ড যাচাই, আবেদন, লেনদেন ও পরিশোধের ইতিহাস --}}
@extends('layouts.shop')
@section('title', __('ক্রেডিট অ্যাকাউন্ট'))
@section('content')
<div class="grid grid-cols-1 xl:grid-cols-5 gap-5">
    <div class="hero xl:col-span-3">
        <div class="relative z-10">
            <span class="chip"><x-icon name="credit-card" class="w-3.5 h-3.5" /> {{ __('ক্রেডিট অ্যাকাউন্ট') }}</span>
            <div class="mt-5 grid grid-cols-3 gap-4">
                <div><div class="text-xs text-white/70">{{ __('ক্রেডিট লিমিট') }}</div><div class="mt-1 text-2xl sm:text-3xl font-extrabold"><x-money :amount="$account->credit_limit" /></div></div>
                <div><div class="text-xs text-white/70">{{ __('ব্যবহৃত') }}</div><div class="mt-1 text-2xl sm:text-3xl font-extrabold"><x-money :amount="$account->credit_used" /></div></div>
                <div><div class="text-xs text-white/70">{{ __('ব্যবহারযোগ্য') }}</div><div class="mt-1 text-2xl sm:text-3xl font-extrabold"><x-money :amount="$account->available()" /></div></div>
            </div>
            <div class="mt-5">
                @if ($eligibility['ok'])
                    <span class="chip"><x-icon name="circle-check" class="w-3.5 h-3.5" /> {{ __('আপনি এখন ক্রেডিটে কিনতে পারবেন') }}</span>
                @else
                    <div class="rounded-xl bg-white/15 px-3 py-2 text-sm"><x-icon name="info" class="w-4 h-4 inline" /> {{ $eligibility['reason'] }}</div>
                @endif
            </div>
            @if ($openPlan)
                <a href="{{ route('installments.show', $openPlan) }}" class="btn-glass mt-4"><x-icon name="wallet" class="w-4 h-4" /> {{ __('বকেয়া পরিশোধ করুন') }}</a>
            @endif
        </div>
    </div>

    <div class="card xl:col-span-2 space-y-4">
        <div class="flex items-center gap-3"><x-i3d name="man_technologist" class="w-11 h-11" />
            <div><div class="card-title">{{ __('ফিল্ড অফিসারের যাচাই') }}</div><div class="card-sub">{{ __('দোকান পরিদর্শন ও ব্যবসা যাচাইয়ের পর অ্যাডমিন লিমিট অনুমোদন করেন') }}</div></div></div>

        <div class="flex items-center justify-between text-sm">
            <span>{{ __('যাচাইয়ের অবস্থা') }}</span>
            @if ($user->profile?->credit_verified_at)
                <span class="pill-ok">{{ __('যাচাইকৃত') }} · {{ $user->profile->credit_verified_at->format('d/m/Y') }}</span>
            @else
                <span class="text-amber-600 font-semibold">{{ __('যাচাই হয়নি') }}</span>
            @endif
        </div>

        @if ($verification)
            <div class="rounded-xl border border-slate-100 dark:border-white/5 p-3 text-sm space-y-1">
                <div class="flex items-center justify-between"><span class="font-mono text-xs">{{ $verification->ref_no }}</span><x-status :value="$verification->status" /></div>
                @if ($verification->requested_limit)<div>{{ __('আবেদনকৃত লিমিট') }}: <x-money :amount="$verification->requested_limit" /></div>@endif
                @if ($verification->approved_limit)<div>{{ __('অনুমোদিত লিমিট') }}: <x-money :amount="$verification->approved_limit" /></div>@endif
                @if ($verification->officer && $verification->isOpen())<div>{{ __('ফিল্ড অফিসার') }}: {{ $verification->officer->name }} · {{ $verification->officer->phone }}</div>@endif
                @if ($verification->due_date && $verification->isOpen())<div>{{ __('পরিদর্শনের তারিখ') }}: {{ $verification->due_date->format('d/m/Y') }}</div>@endif
                @if ($verification->status === 'rejected' && $verification->decision_note)<div class="text-rose-600">{{ $verification->decision_note }}</div>@endif
            </div>
        @endif

        @if ($openRequest)
            <p class="text-sm text-slate-500">{{ __('আপনার একটি আবেদন প্রক্রিয়াধীন আছে। শেষ হলে SMS পাবেন।') }}</p>
        @elseif ($user->profile?->isApproved() && count($limitOptions))
            <form method="POST" action="{{ route('credit.apply') }}" class="space-y-3 border-t border-slate-100 dark:border-white/5 pt-3">
                @csrf
                <div class="label">{{ $user->profile?->credit_verified_at ? __('লিমিট বাড়ানোর আবেদন') : __('ক্রেডিটের জন্য আবেদন') }}</div>
                <div class="grid grid-cols-2 gap-2">
                    @foreach ($limitOptions as $opt)
                        <label class="flex items-center gap-2 rounded-xl border border-slate-200 dark:border-white/10 px-3 py-2 cursor-pointer has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50 dark:has-[:checked]:bg-brand-500/10">
                            <input type="radio" name="requested_limit" value="{{ $opt }}" @checked(old('requested_limit') == $opt) required>
                            <x-money :amount="$opt" />
                        </label>
                    @endforeach
                </div>
                <textarea name="note" rows="2" class="input" placeholder="{{ __('নোট (ঐচ্ছিক)') }}">{{ old('note') }}</textarea>
                <button class="btn-primary w-full"><x-icon name="send" class="w-4 h-4" /> {{ __('আবেদন পাঠান') }}</button>
            </form>
        @endif
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
    <div class="card overflow-x-auto">
        <h2 class="card-title mb-4">{{ __('ক্রেডিট লেনদেন') }}</h2>
        <table class="tbl">
            <thead><tr><th>{{ __('তারিখ') }}</th><th>{{ __('লেনদেন আইডি') }}</th><th>{{ __('ধরন') }}</th><th>{{ __('টাকা') }}</th><th>{{ __('ব্যবহৃত (পরে)') }}</th></tr></thead>
            <tbody>
            @forelse ($transactions as $t)
                <tr>
                    <td class="text-xs">{{ $t->created_at->format('d/m/Y h:i A') }}</td>
                    <td class="font-mono text-xs">{{ $t->txn_no }}</td>
                    <td>{{ __('status.' . $t->type) }}@if ($t->note)<div class="text-xs text-slate-500">{{ $t->note }}</div>@endif</td>
                    <td><x-money :amount="$t->amount" /></td>
                    <td><x-money :amount="$t->used_after" /></td>
                </tr>
            @empty <tr><td colspan="5" class="text-center text-slate-500">{{ __('কোনো লেনদেন নেই।') }}</td></tr> @endforelse
            </tbody>
        </table>
        <div class="mt-3">{{ $transactions->links() }}</div>
    </div>
    <div class="card overflow-x-auto">
        <h2 class="card-title mb-4">{{ __('পরিশোধের ইতিহাস') }}</h2>
        <table class="tbl">
            <thead><tr><th>{{ __('তারিখ') }}</th><th>tran_id</th><th>{{ __('অর্ডার') }}</th><th>{{ __('টাকা') }}</th><th>{{ __('মাধ্যম') }}</th></tr></thead>
            <tbody>
            @forelse ($repayments as $p)
                <tr>
                    <td class="text-xs">{{ ($p->paid_at ?? $p->created_at)->format('d/m/Y h:i A') }}</td>
                    <td class="font-mono text-xs">{{ $p->tran_id }}</td>
                    <td>{{ $p->plan?->order?->order_no }}</td>
                    <td><x-money :amount="$p->amount" /></td>
                    <td class="text-xs">{{ \App\Support\GatewayCatalog::label($p->gateway, $p->card_gateway_id) }}</td>
                </tr>
            @empty <tr><td colspan="5" class="text-center text-slate-500">{{ __('কিছু নেই') }}</td></tr> @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

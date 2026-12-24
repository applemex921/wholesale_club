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

    <div class="xl:col-span-2 space-y-5">
    {{-- v6.0: NID যাচাই — ক্রেডিট/কিস্তির প্রথম ধাপ (দোকানদার ও সাধারণ কাস্টমার) --}}
    @if ($kycRequired || $kyc)
    <div class="card space-y-4" id="nid">
        <div class="flex items-center gap-3"><span class="icon-tile tile-blue"><x-icon name="id-card" /></span>
            <div><div class="card-title">{{ __('ক্রেডিট ব্যালেন্স যাচাই (NID)') }}</div><div class="card-sub">{{ $needsField ? __('NID জমা দিন — আমাদের ফিল্ড অফিসার এসে আসল কার্ড দেখে যাচাই করলেই ক্রেডিট ব্যালেন্স চালু') : __('ক্রেডিট/কিস্তিতে কিনতে NID জমা দিন — অ্যাডমিন অনুমোদন দিলেই চালু') }}</div></div></div>
        @if ($user->profile?->nid_verified_at)
            <div class="flex items-center justify-between text-sm"><span>{{ __('অবস্থা') }}</span><span class="pill-ok">{{ __('যাচাইকৃত') }} · {{ $user->profile->nid_verified_at->format('d/m/Y') }}</span></div>
        @elseif ($kyc?->isPending())
            <div class="alert alert-info text-sm"><x-icon name="clock" class="w-4 h-4 mt-px" /><div>{{ $needsField ? __('আপনার NID জমা হয়েছে (:date)। আমাদের ফিল্ড অফিসার শীঘ্রই এসে আসল NID দেখে যাচাই করবেন। যাচাই হলে SMS পাবেন এবং ক্রেডিট ব্যালেন্স চালু হবে।', ['date' => $kyc->created_at->format('d/m/Y')]) : __('আপনার NID জমা হয়েছে (:date)। অ্যাডমিন যাচাই করছেন, অনুমোদন হলে SMS পাবেন।', ['date' => $kyc->created_at->format('d/m/Y')]) }}</div></div>
        @else
            @if ($kyc?->status === 'rejected')
                <div class="alert alert-error text-sm"><x-icon name="circle-x" class="w-4 h-4 mt-px" /><div>{{ __('আগের NID যাচাই হয়নি') }}@if ($kyc->note): {{ $kyc->note }}@endif. {{ __('সঠিক ছবি দিয়ে আবার জমা দিন।') }}</div></div>
            @endif
            <form method="POST" action="{{ route('credit.nid') }}" enctype="multipart/form-data" class="space-y-3" x-data="nidForm" @submit="submit($event)">
                @csrf
                <div><label class="label">{{ __('NID নম্বর *') }}</label><input name="nid_no" value="{{ old('nid_no') }}" class="input" inputmode="numeric" maxlength="25" placeholder="{{ __('১০, ১৩ বা ১৭ সংখ্যা') }}" required>
                    @error('nid_no')<div class="err">{{ $message }}</div>@enderror</div>
                <div class="grid grid-cols-3 gap-2">
                    @foreach (['nid_front' => ['f', __('NID সামনে *')], 'nid_back' => ['b', __('NID পেছনে *')], 'selfie' => ['s', __('সেলফি (ঐচ্ছিক)')]] as $field => [$k, $lbl])
                        <label class="cursor-pointer block">
                            <span class="block text-[11px] font-semibold text-slate-500 mb-1">{{ $lbl }}</span>
                            <span class="relative grid place-items-center h-24 rounded-xl border-2 border-dashed border-slate-200 dark:border-white/10 overflow-hidden hover:border-brand-400" :class="{{ $k }} && 'border-emerald-400 border-solid'">
                                <img x-show="{{ $k }}" :src="{{ $k }}" class="absolute inset-0 w-full h-full object-cover" alt="">
                                <span x-show="!{{ $k }}" class="text-slate-400 text-center text-[11px]"><x-icon name="camera" class="w-6 h-6 mx-auto" />{{ __('ছবি দিন') }}</span>
                            </span>
                            <input type="file" name="{{ $field }}" accept="image/*" @if ($field === 'selfie') capture="user" @endif class="sr-only" @change="pick($event, '{{ $k }}')" @if ($field !== 'selfie') required @endif>
                        </label>
                    @endforeach
                </div>
                @error('nid_front')<div class="err">{{ $message }}</div>@enderror @error('nid_back')<div class="err">{{ $message }}</div>@enderror @error('selfie')<div class="err">{{ $message }}</div>@enderror
                <p class="text-[11px] text-slate-500">{{ __('ক্যামেরায় তোলা বা গ্যালারির যেকোনো ছবি দিন — বড় ছবি নিজে থেকেই ছোট হয়ে যায়।') }}</p>
                @if (count($limitOptions))
                    <div><label class="label">{{ __('কত টাকার ক্রেডিট চান?') }}</label>
                        <select name="requested_limit" class="input"><option value="">{{ __('অ্যাডমিন ঠিক করবেন') }}</option>@foreach ($limitOptions as $opt)<option value="{{ $opt }}" @selected(old('requested_limit') == $opt)>৳{{ number_format($opt) }}</option>@endforeach</select></div>
                @endif
                <button class="btn-primary w-full" :disabled="sending"><x-icon name="send" class="w-4 h-4" /> <span x-text="busy ? {{ Js::from(__('ছবি তৈরি হচ্ছে...')) }} : (sending ? {{ Js::from(__('জমা হচ্ছে...')) }} : {{ Js::from(__('NID জমা দিন')) }})">{{ __('NID জমা দিন') }}</span></button>
                <p class="text-[11px] text-slate-500">{{ $needsField ? __('আপনার NID ছবি গোপনে সংরক্ষিত থাকে; শুধু অ্যাডমিন আর আপনার এলাকার ফিল্ড অফিসার যাচাইয়ের জন্য দেখতে পারেন। পরিদর্শনের সময় আসল NID কার্ড হাতের কাছে রাখুন।') : __('আপনার NID ছবি গোপনে সংরক্ষিত থাকে, শুধু অ্যাডমিন দেখতে পারেন।') }}</p>
            </form>
        @endif
    </div>
    @endif

    @if ($needsField)
    <div class="card space-y-4">
        <div class="flex items-center gap-3"><x-i3d name="man_technologist" class="w-11 h-11" />
            <div><div class="card-title">{{ __('ফিল্ড অফিসারের যাচাই') }}</div><div class="card-sub">{{ $user->isCustomer() ? __('ফিল্ড অফিসার আপনার ঠিকানায় এসে NID যাচাই করার পর অ্যাডমিন লিমিট অনুমোদন করেন') : __('দোকান পরিদর্শন, NID ও ব্যবসা যাচাইয়ের পর অ্যাডমিন লিমিট অনুমোদন করেন') }}</div></div></div>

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
        @elseif ($kycRequired)
            <p class="text-sm text-slate-500">{{ __('উপরে NID জমা দিন — সেটাই আপনার ক্রেডিটের আবেদন। ফিল্ড অফিসার নিজে থেকেই পরিদর্শনে আসবেন।') }}</p>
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
    @elseif (! $kycRequired && $user->isCustomer() && ! $needsField)
    <div class="card text-sm text-slate-600 dark:text-slate-300"><x-icon name="info" class="w-4 h-4 inline" /> {{ __('লিমিট বাড়াতে চাইলে সাপোর্টে মেসেজ দিন।') }}</div>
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

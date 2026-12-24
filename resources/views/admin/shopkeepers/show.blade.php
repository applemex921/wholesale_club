{{--
| দোকানদারের বিস্তারিত (ShopkeeperController@show):
| প্রোফাইল ও ডকুমেন্ট, approve/reject, ক্রেডিট লিমিট, ওয়ালেট অ্যাডজাস্ট, কিস্তি প্ল্যান, লেনদেন।
--}}
@extends('layouts.admin')
@section('title', __('দোকানদার: ') . $user->name)
@section('content')
@php $p = $user->profile; $isAdmin = auth()->user()->isAdmin(); @endphp
@if ($user->trashed())
    <div class="alert alert-error"><x-icon name="trash-2" class="w-5 h-5 mt-px" /><div><b>{{ __('এই অ্যাকাউন্টটি ডিলিট করা হয়েছে') }}</b> ({{ $user->deleted_at->format('d/m/Y') }})। {{ __('শুধু পুরনো হিসাব দেখার জন্য খোলা আছে।') }}</div></div>
@endif
<div class="grid lg:grid-cols-3 gap-4">
    {{-- প্রোফাইল --}}
    <div class="card lg:col-span-2 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold text-lg">{{ $p->business_name }}</h2>
            <div class="flex gap-1"><x-status :value="$p->verification_status" /> <x-status :value="$user->status" /></div>
        </div>
        <dl class="grid sm:grid-cols-2 gap-x-6 gap-y-2 text-sm">
            <div><dt class="text-slate-500">{{ __('মালিকের নাম') }}</dt><dd>{{ $p->owner_name }}</dd></div>
            <div><dt class="text-slate-500">{{ __('মোবাইল') }}</dt><dd>{{ $user->phone }} @if($user->phone_verified_at)<span class="badge bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300"><x-icon name="badge-check" class="w-3.5 h-3.5" /> OTP</span>@endif</dd></div>
            <div><dt class="text-slate-500">{{ __('NID নম্বর') }}</dt><dd>{{ $isAdmin ? $p->nid_no : $p->maskedNid() }}</dd></div>
            <div><dt class="text-slate-500">{{ __('ট্রেড লাইসেন্স') }}</dt><dd>{{ $p->trade_license_no ?: '—' }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-slate-500">{{ __('ঠিকানা') }}</dt><dd>{{ $p->address }}, {{ $p->upazila?->label }}, {{ $p->district?->label }}, {{ $p->division?->label }}</dd></div>
            <div><dt class="text-slate-500">{{ __('শপ') }}</dt><dd>{{ $p->shop?->name ?? __('— শপ নেই —') }}</dd></div>
            <div><dt class="text-slate-500">{{ __('রেজিস্ট্রেশন') }}</dt><dd>{{ $user->created_at->format('d M Y') }}</dd></div>
            @if ($p->verified_at)
                <div><dt class="text-slate-500">{{ __('ভেরিফাই করেছেন') }}</dt><dd>{{ $p->verifier?->name }} ({{ $p->verified_at->format('d M Y') }})</dd></div>
            @endif
            @if ($p->rejection_reason)
                <div><dt class="text-slate-500">{{ __('রিজেক্টের কারণ') }}</dt><dd class="text-red-700">{{ $p->rejection_reason }}</dd></div>
            @endif
        </dl>
        @if ($p->guarantor_name || $p->reference_name || $p->alt_phone || $p->shop_lat)
            <dl class="grid sm:grid-cols-2 gap-x-6 gap-y-2 text-sm rounded-xl bg-slate-50 dark:bg-white/[.03] p-3">
                @if ($p->guarantor_name)<div><dt class="text-slate-500">{{ __('গ্যারান্টর') }}</dt><dd>{{ $p->guarantor_name }} · {{ $p->guarantor_phone }} @if ($p->guarantor_relation)({{ $p->guarantor_relation }})@endif</dd></div>@endif
                @if ($p->reference_name)<div><dt class="text-slate-500">{{ __('রেফারেন্স') }}</dt><dd>{{ $p->reference_name }} · {{ $p->reference_phone }}</dd></div>@endif
                @if ($p->alt_phone)<div><dt class="text-slate-500">{{ __('বিকল্প মোবাইল') }}</dt><dd>{{ $p->alt_phone }}</dd></div>@endif
                @if ($p->shop_lat)<div><dt class="text-slate-500">{{ __('দোকানের লোকেশন') }}</dt><dd><a href="https://www.google.com/maps?q={{ $p->shop_lat }},{{ $p->shop_lng }}" target="_blank" rel="noopener" class="link-more"><x-icon name="map-pin" class="w-4 h-4" /> {{ __('ম্যাপে দেখুন') }}</a></dd></div>@endif
                @if ($p->terms_version)<div><dt class="text-slate-500">{{ __('শর্তে সম্মতি') }}</dt><dd>{{ $p->terms_version }} · {{ $p->terms_accepted_at?->format('d/m/Y') }}</dd></div>@endif
            </dl>
        @endif
        <div class="grid grid-cols-2 gap-3">
            <div>
                <div class="text-xs text-slate-500 mb-1">{{ __('দোকানদারের ছবি') }}</div>
                @if ($p->photo_path)<a target="_blank" href="{{ route('admin.files.show', ['photo', $p->id]) }}"><img src="{{ route('admin.files.show', ['photo', $p->id]) }}" class="rounded-lg border max-h-48"></a>@else<div class="text-sm text-slate-400">{{ __('নেই') }}</div>@endif
            </div>
            <div>
                <div class="text-xs text-slate-500 mb-1">{{ __('NID ছবি') }}</div>
                @if ($p->nid_photo_path)<a target="_blank" href="{{ route('admin.files.show', ['nid', $p->id]) }}"><img src="{{ route('admin.files.show', ['nid', $p->id]) }}" class="rounded-lg border max-h-48"></a>@else<div class="text-sm text-slate-400">{{ __('নেই') }}</div>@endif
            </div>
            @if ($p->shop_photo_path)
            <div>
                <div class="text-xs text-slate-500 mb-1">{{ __('দোকানের ছবি') }}</div>
                <a target="_blank" href="{{ route('admin.files.show', ['shop-photo', $p->id]) }}"><img src="{{ route('admin.files.show', ['shop-photo', $p->id]) }}" class="rounded-lg border max-h-48"></a>
            </div>
            @endif
        </div>

        {{-- ভেরিফিকেশন অ্যাকশন --}}
        <div class="flex flex-wrap gap-2 pt-2 border-t" x-data="{ reject: false }">
            @if ($p->verification_status !== 'approved')
                <form method="POST" action="{{ route('admin.shopkeepers.approve', $user) }}">@csrf<button class="btn-primary"><x-icon name="badge-check" class="w-4 h-4" /> {{ __('অনুমোদন করুন') }}</button></form>
            @endif
            @if ($p->verification_status !== 'rejected')
                <button type="button" class="btn-danger" @click="reject = !reject"><x-icon name="circle-x" class="w-4 h-4" /> {{ __('রিজেক্ট') }}</button>
            @endif
            @if (! $isAdmin && ! $p->manager_recommended && $p->verification_status === 'pending')
                <form method="POST" action="{{ route('admin.shopkeepers.recommend', $user) }}">@csrf<button class="btn">{{ __('ভেরিফাই সুপারিশ') }}</button></form>
            @endif
            @if ($isAdmin)
                <form method="POST" action="{{ route('admin.shopkeepers.account-status', $user) }}">@csrf
                    <button class="btn" onclick="return confirm({{ Js::from(__('নিশ্চিত?')) }})">{{ $user->status === 'blocked' ? __('অ্যাকাউন্ট চালু করুন') : __('অ্যাকাউন্ট ব্লক করুন') }}</button>
                </form>
            @endif
            <form x-show="reject" x-cloak method="POST" action="{{ route('admin.shopkeepers.reject', $user) }}" class="w-full flex gap-2">@csrf
                <input name="reason" class="input" placeholder="{{ __('রিজেক্টের কারণ লিখুন') }}" required>
                <button class="btn-danger">{{ __('পাঠান') }}</button>
            </form>
        </div>
    </div>

    {{-- ক্রেডিট ও ওয়ালেট --}}
    <div class="space-y-4">
        <div class="card space-y-2">
            <div class="flex justify-between items-center"><h3 class="card-title flex items-center gap-2">{{ __('ক্রেডিট') }}</h3><x-status :value="$account->status" /></div>
            <div class="text-sm grid grid-cols-2 gap-1">
                <span class="text-slate-500">{{ __('লিমিট') }}</span><span class="text-right"><x-money :amount="$account->credit_limit" /></span>
                <span class="text-slate-500">{{ __('ব্যবহৃত') }}</span><span class="text-right"><x-money :amount="$account->credit_used" /></span>
                <span class="text-slate-500">{{ __('বাকি লিমিট') }}</span><span class="text-right font-semibold"><x-money :amount="$account->available()" /></span>
                <span class="text-slate-500">{{ __('Overdue দিন') }}</span><span class="text-right {{ $overdueDays ? 'text-red-600 font-semibold' : '' }}">{{ $overdueDays }}</span>
            </div>
            @php $elig = app(\App\Services\CreditService::class)->eligibility($user); @endphp
            <div class="rounded-xl px-3 py-2 text-xs font-semibold {{ $elig['ok'] ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-amber-50 text-amber-800 dark:bg-amber-500/10 dark:text-amber-200' }}">
                {{ $elig['ok'] ? __('এই কাস্টমার এখন ফোন ও ল্যাপটপ — দুই জায়গা থেকেই ক্রেডিটে কিনতে পারবে।') : __('এখনো ক্রেডিটে কিনতে পারবে না:') . ' ' . $elig['reason'] }}
            </div>
            @if ($account->blocked_reason)<div class="text-xs text-red-600">{{ __('ব্লকের কারণ:') }} {{ $account->blocked_reason === 'overdue' ? __('কিস্তি বকেয়া (অটো)') : __('অ্যাডমিন') }}</div>@endif
            @if ($isAdmin)
                <form method="POST" action="{{ route('admin.shopkeepers.credit-limit', $user) }}" class="space-y-2 pt-2 border-t">@csrf
                    <label class="label">{{ __('নতুন ক্রেডিট লিমিট (৳)') }}</label>
                    <input type="number" step="0.01" min="0" name="credit_limit" value="{{ $account->credit_limit }}" class="input" required>
                    <input name="note" class="input" placeholder="{{ __('নোট (ঐচ্ছিক)') }}">
                    <label class="flex items-start gap-2 text-xs"><input type="checkbox" name="activate_now" value="1" class="check mt-0.5" @checked(! $elig['ok'])>
                        <span>{{ __('ক্রেডিট এখনই চালু করুন — NID ও ফিল্ড যাচাই বাকি থাকলেও অ্যাডমিনের অনুমতিতে চালু হবে, ক্রেডিট ব্লক থাকলে খুলে যাবে') }}</span></label>
                    <button class="btn-primary w-full">{{ __('লিমিট সেভ') }}</button>
                </form>
                <form method="POST" action="{{ route('admin.shopkeepers.credit-status', $user) }}">@csrf
                    <button class="btn w-full" onclick="return confirm({{ Js::from(__('নিশ্চিত?')) }})">{{ $account->status === 'active' ? __('ক্রেডিট ব্লক করুন') : __('ক্রেডিট চালু করুন') }}</button>
                </form>
            @endif
        </div>

        {{-- v4: ফিল্ড অফিসারের যাচাই (যাচাই + অনুমোদন ছাড়া ক্রেডিটে কেনা যায় না) --}}
        <div class="card space-y-2 text-sm">
            <div class="flex justify-between items-center"><h3 class="card-title flex items-center gap-2"><x-i3d name="man_technologist" class="w-6 h-6" /> {{ __('ক্রেডিট যাচাই') }}</h3>
                @if ($user->profile?->credit_verified_at)<span class="pill-ok">{{ __('যাচাইকৃত') }}</span>@else<span class="text-amber-600 font-semibold">{{ __('যাচাই হয়নি') }}</span>@endif</div>
            @if ($user->profile?->credit_verified_at)<div class="text-xs text-slate-500">{{ $user->profile->credit_verified_at->format('d/m/Y h:i A') }}</div>@endif
            @foreach ($fieldChecks as $fc)
                <a href="{{ route('admin.field.verifications.show', $fc) }}" class="flex items-center justify-between rounded-lg px-2 py-1.5 hover:bg-slate-50 dark:hover:bg-white/5">
                    <span class="font-mono text-xs">{{ $fc->ref_no }}</span><span class="text-xs text-slate-500">{{ $fc->officer?->name }}</span><x-status :value="$fc->status" />
                </a>
            @endforeach
            @if ($isAdmin && ! $fieldChecks->contains(fn ($f) => $f->isOpen()))
                <form method="POST" action="{{ route('admin.field.verifications.store') }}" class="space-y-2 pt-2 border-t border-slate-100 dark:border-white/5">@csrf
                    <input type="hidden" name="shopkeeper_id" value="{{ $user->id }}">
                    <label class="label">{{ __('ফিল্ড অফিসার পাঠান') }}</label>
                    <select name="officer_id" class="input"><option value="">{{ __('পরে ঠিক করব (ফিল্ড ম্যানেজার)') }}</option>@foreach ($officers as $o)<option value="{{ $o->id }}">{{ $o->name }}{{ $o->field_area ? ' · ' . $o->field_area : '' }}</option>@endforeach</select>
                    <select name="requested_limit" class="input"><option value="">{{ __('লিমিট (অফিসার সুপারিশ করবেন)') }}</option>@foreach ($limitOptions as $l)<option value="{{ $l }}">৳{{ number_format($l) }}</option>@endforeach</select>
                    <input type="date" name="due_date" class="input" min="{{ today()->toDateString() }}">
                    <button class="btn-primary w-full"><x-icon name="send" class="w-4 h-4" /> {{ __('যাচাই শুরু করুন') }}</button>
                </form>
            @endif
            @if ($isAdmin && $user->profile?->credit_verified_at)
                <form method="POST" action="{{ route('admin.shopkeepers.credit-revoke', $user) }}" class="flex gap-2 pt-2 border-t border-slate-100 dark:border-white/5">@csrf
                    <input name="reason" class="input" required maxlength="255" placeholder="{{ __('যাচাই বাতিলের কারণ') }}">
                    <button class="btn-danger" onclick="return confirm({{ Js::from(__('ক্রেডিট যাচাই বাতিল করলে নতুন ক্রেডিট কেনা বন্ধ হবে। নিশ্চিত?')) }})">{{ __('বাতিল') }}</button>
                </form>
            @endif
        </div>

        {{-- v4.1: এই দোকানদারের আলাদা ওয়ালেট প্রফিট রেট (ফাঁকা = সাধারণ রেট) --}}
        @if ($isAdmin && $user->profile)
            @php $perK = \App\Models\Setting::get('profit_mode') === 'per_thousand'; $defRate = \App\Services\ProfitService::defaultRate(); $myRate = $user->profile->profit_rate; @endphp
            <div class="card space-y-2 text-sm">
                <div class="flex justify-between items-center"><h3 class="card-title flex items-center gap-2"><x-i3d name="chart_increasing" class="w-6 h-6" /> {{ __('ওয়ালেট প্রফিট রেট') }}</h3>
                    <span class="font-bold {{ $myRate !== null ? 'text-violet-600' : '' }}">{{ rtrim(rtrim(number_format((float) ($myRate ?? $defRate), 4, '.', ''), '0'), '.') }}{{ $perK ? ' ৳/১০০০' : '%' }}</span></div>
                <div class="text-xs text-slate-500">{{ $myRate !== null ? __('এই দোকানদারের জন্য আলাদা রেট দেওয়া আছে') : __('সাধারণ রেট খাটছে') }}</div>
                @if (auth()->user()->isSuperAdmin())
                    <form method="POST" action="{{ route('admin.shopkeepers.profit-rate', $user) }}" class="flex gap-2 pt-2 border-t border-slate-100 dark:border-white/5">@csrf
                        <input type="number" step="0.0001" min="0" max="1000" name="profit_rate" value="{{ $myRate !== null ? rtrim(rtrim((string) $myRate, '0'), '.') : '' }}" class="input" placeholder="{{ __('ফাঁকা = সাধারণ') }}">
                        <button class="btn-primary">{{ __('সেভ') }}</button>
                    </form>
                @endif
            </div>
        @endif

        <div class="card space-y-2">
            <div class="flex justify-between"><h3 class="card-title flex items-center gap-2">{{ __('ওয়ালেট') }}</h3><span class="font-bold"><x-money :amount="$user->wallet_balance" /></span></div>
            @if (auth()->user()->isSuperAdmin())
                <form method="POST" action="{{ route('admin.shopkeepers.wallet-adjust', $user) }}" class="space-y-2 pt-2 border-t">@csrf
                    <label class="label">{{ __('ম্যানুয়াল অ্যাডজাস্টমেন্ট') }}</label>
                    <select name="type" class="input"><option value="credit">{{ __('জমা (+)') }}</option><option value="debit">{{ __('কর্তন (−)') }}</option></select>
                    <input type="number" step="0.01" min="1" name="amount" class="input" placeholder="{{ __('টাকা') }}" required>
                    <input name="note" class="input" placeholder="{{ __('কারণ (বাধ্যতামূলক)') }}" required>
                    <button class="btn-primary w-full" onclick="return confirm({{ Js::from(__('ওয়ালেট অ্যাডজাস্ট নিশ্চিত?')) }})">{{ __('সেভ') }}</button>
                </form>
            @endif
            <a href="{{ route('admin.reports.show', ['wallet-statement', 'user_id' => $user->id]) }}" class="text-sm text-brand-600 dark:text-brand-300">{{ __('পুরো স্টেটমেন্ট →') }}</a>
        </div>

        @if ($isAdmin)
            <div class="card">
                <form method="POST" action="{{ route('admin.shopkeepers.assign-shop', $user) }}" class="space-y-2">@csrf
                    <label class="label">{{ __('শপ অ্যাসাইন') }}</label>
                    <select name="shop_id" class="input">
                        @foreach ($shops as $s)<option value="{{ $s->id }}" @selected($p->shop_id === $s->id)>{{ $s->name }} ({{ $s->upazila?->label ?? '—' }})</option>@endforeach
                    </select>
                    <button class="btn w-full">{{ __('সেভ') }}</button>
                </form>
            </div>
        @endif
    </div>
</div>

<div class="card overflow-x-auto">
    <h3 class="card-title flex items-center gap-2 mb-3">{{ __('কিস্তি প্ল্যান') }}</h3>
    <table class="tbl">
        <thead><tr><th>{{ __('অর্ডার') }}</th><th>{{ __('মোট দেনা') }}</th><th>{{ __('দৈনিক') }}</th><th>{{ __('পরিশোধ') }}</th><th>{{ __('বাকি') }}</th><th>{{ __('সময়কাল') }}</th><th>{{ __('স্ট্যাটাস') }}</th></tr></thead>
        <tbody>
        @forelse ($plans as $plan)
            <tr>
                <td><a class="text-brand-600 dark:text-brand-300" href="{{ route('admin.plans.show', $plan) }}">{{ $plan->order->order_no }}</a></td>
                <td><x-money :amount="$plan->total_payable" /></td>
                <td><x-money :amount="$plan->daily_amount" /></td>
                <td><x-money :amount="$plan->paid_amount" /></td>
                <td><x-money :amount="$plan->remaining()" /></td>
                <td class="text-xs">{{ $plan->start_date->format('d/m/Y') }} – {{ $plan->end_date->format('d/m/Y') }}</td>
                <td><x-status :value="$plan->status" /></td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-slate-500">{{ __('কোনো প্ল্যান নেই') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="grid lg:grid-cols-3 gap-4">
    <div class="card overflow-x-auto">
        <h3 class="card-title flex items-center gap-2 mb-3">{{ __('সাম্প্রতিক অর্ডার') }}</h3>
        <table class="tbl"><tbody>
        @forelse ($orders as $o)
            <tr><td><a class="text-brand-600 dark:text-brand-300" href="{{ route('admin.orders.show', $o) }}">{{ $o->order_no }}</a></td><td><x-money :amount="$o->total" /></td><td><x-status :value="$o->status" /></td></tr>
        @empty <tr><td class="text-slate-500">{{ __('নেই') }}</td></tr> @endforelse
        </tbody></table>
    </div>
    <div class="card overflow-x-auto">
        <h3 class="card-title flex items-center gap-2 mb-3">{{ __('ওয়ালেট লেনদেন') }}</h3>
        <table class="tbl"><tbody>
        @forelse ($walletTx as $t)
            <tr><td class="text-xs">{{ $t->created_at->format('d/m H:i') }}</td><td><x-status :value="$t->reason" /></td>
                <td class="{{ $t->type === 'credit' ? 'text-brand-600 dark:text-brand-300' : 'text-red-700' }}">{{ $t->type === 'credit' ? '+' : '−' }}{{ $t->amount }}</td><td>{{ $t->balance_after }}</td></tr>
        @empty <tr><td class="text-slate-500">{{ __('নেই') }}</td></tr> @endforelse
        </tbody></table>
    </div>
    <div class="card overflow-x-auto">
        <h3 class="card-title flex items-center gap-2 mb-3">{{ __('ক্রেডিট লেনদেন') }}</h3>
        <table class="tbl"><tbody>
        @forelse ($creditTx as $t)
            <tr><td class="text-xs">{{ $t->created_at->format('d/m H:i') }}</td><td><x-status :value="$t->type" /></td><td>{{ $t->amount }}</td><td class="text-xs">{{ __('ব্যবহৃত:') }} {{ $t->used_after }}</td></tr>
        @empty <tr><td class="text-slate-500">{{ __('নেই') }}</td></tr> @endforelse
        </tbody></table>
    </div>
</div>

{{-- v6.1: অ্যাকাউন্ট পুরোপুরি ডিলিট (শুধু সুপার অ্যাডমিন) --}}
@if (auth()->user()->isSuperAdmin() && ! $user->trashed())
@php $delSvc = app(\App\Services\AccountDeletionService::class); $delBlock = $delSvc->blockers($user); $delBal = $delSvc->balances($user); @endphp
<details class="card border border-rose-200 dark:border-rose-500/30" @if ($errors->has('confirm_phone')) open @endif>
    <summary class="cursor-pointer card-title text-rose-700 dark:text-rose-300 flex items-center gap-2"><x-icon name="trash-2" class="w-5 h-5" /> {{ __('অ্যাকাউন্ট ডিলিট করুন') }}</summary>
    <div class="mt-3 space-y-3 text-sm">
        <p class="text-slate-600 dark:text-slate-400">{{ __('ডিলিট করলে এই দোকানদার/কাস্টমার আর লগইন করতে পারবে না, অ্যাডমিনের তালিকা থেকেও চলে যাবে। একই মোবাইল নম্বরে চাইলে আবার নতুন করে রেজিস্ট্রেশন করতে পারবে। আগে কোনো অর্ডার/পেমেন্ট থাকলে সেগুলোর হিসাব রিপোর্টে থেকে যাবে, নইলে সব কিছু একদম মুছে যাবে।') }}</p>
        @if ($delBlock)
            <div class="alert alert-error"><div>@foreach ($delBlock as $b)<div>{{ $b }}</div>@endforeach</div></div>
        @else
            <form method="POST" action="{{ route('admin.shopkeepers.destroy', $user) }}" class="space-y-3" onsubmit="return confirm({{ Js::from(__('নিশ্চিতভাবে এই অ্যাকাউন্ট ডিলিট করবেন? এটা ফেরানো যাবে না।')) }})">
                @csrf @method('DELETE')
                @if ($delBal)
                    <label class="alert alert-warn flex items-start gap-2"><input type="checkbox" name="forfeit" value="1" class="check mt-1" required>
                        <span>{{ __('এই অ্যাকাউন্টে ব্যালেন্স আছে:') }} @foreach ($delBal as $k => $amt)<b>{{ $k === 'wallet' ? __('মেইন') : __('রিওয়ার্ড') }} <x-money :amount="$amt" /></b>@if (! $loop->last), @endif @endforeach — {{ __('ডিলিট করলে এই টাকা আর ফেরত দেওয়া যাবে না। দরকার হলে আগে "ওয়ালেট সমন্বয়" দিয়ে ফেরত দিন।') }}</span></label>
                @endif
                <div class="grid sm:grid-cols-[1fr_auto] gap-2 items-end">
                    <div><label class="label">{{ __('নিশ্চিত করতে এই মোবাইল নম্বরটা লিখুন:') }} <b>{{ $user->phone }}</b></label><input name="confirm_phone" class="input" inputmode="numeric" autocomplete="off" required>
                        @error('confirm_phone')<div class="text-xs text-rose-600 mt-1">{{ $message }}</div>@enderror</div>
                    <button class="btn btn-danger"><x-icon name="trash-2" class="w-4 h-4" /> {{ __('পুরোপুরি ডিলিট') }}</button>
                </div>
            </form>
        @endif
    </div>
</details>
@endif
@endsection

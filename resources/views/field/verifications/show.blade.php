{{-- একটি ফিল্ড যাচাইয়ের বিস্তারিত: দোকানদার, ভিজিট রিপোর্ট (GPS/ছবি/চেকলিস্ট), টাইমলাইন ও রোল অনুযায়ী অ্যাকশন --}}
@extends('layouts.admin')
@php
    $u = auth()->user();
    $p = $fv->shopkeeper->profile;
    $acct = $fv->shopkeeper->creditAccount;
    $yes = fn ($b) => $b ? '<span class="text-emerald-600 font-semibold">✓ ' . e(__('হ্যাঁ')) . '</span>' : '<span class="text-rose-600 font-semibold">✗ ' . e(__('না')) . '</span>';
@endphp
@section('title', __('ক্রেডিট যাচাই') . ' ' . $fv->ref_no)
@section('subtitle', ($p?->business_name ?? $fv->shopkeeper->name) . ' · ' . $fv->shopkeeper->phone)
@section('actions')
    <x-status :value="$fv->status" />
    @if ($u->isFieldOfficer() && $fv->officer_id === $u->id && in_array($fv->status, ['assigned', 'returned'], true))
        <a href="{{ route('admin.field.verifications.visit', $fv) }}" class="btn-primary"><x-icon name="clipboard-check" class="w-4 h-4" /> {{ __('ভিজিট রিপোর্ট দিন') }}</a>
    @endif
    @if ($u->isAdmin())<a href="{{ route('admin.shopkeepers.show', $fv->shopkeeper) }}" class="btn">{{ __('দোকানদারের প্রোফাইল') }}</a>@endif
@endsection
@section('content')
<div class="grid xl:grid-cols-[1fr_400px] gap-5 items-start">
<div class="space-y-5">
    {{-- দোকানদার --}}
    <div class="card">
        <div class="flex items-start gap-4">
            <x-i3d name="convenience_store" class="w-14 h-14 shrink-0" />
            <div class="flex-1 grid sm:grid-cols-2 gap-x-6 gap-y-2 text-sm">
                <div><span class="text-slate-500">{{ __('দোকান') }}</span><div class="font-bold">{{ $p?->business_name }}</div></div>
                <div><span class="text-slate-500">{{ __('মালিক') }}</span><div class="font-semibold">{{ $p?->owner_name ?? $fv->shopkeeper->name }}</div></div>
                <div><span class="text-slate-500">{{ __('মোবাইল') }}</span><div><a href="tel:{{ $fv->shopkeeper->phone }}" class="text-brand-600 dark:text-brand-300 font-semibold">{{ $fv->shopkeeper->phone }}</a></div></div>
                <div><span class="text-slate-500">NID</span><div class="font-mono">{{ $u->isAdmin() ? $p?->nid_no : $p?->maskedNid() }}</div></div>
                <div class="sm:col-span-2"><span class="text-slate-500">{{ __('ঠিকানা') }}</span><div>{{ $p?->address }}, {{ $p?->upazila?->label }}, {{ $p?->upazila?->district?->label }}</div></div>
                <div><span class="text-slate-500">{{ __('শপ') }}</span><div>{{ $p?->shop?->name ?? '—' }}</div></div>
                <div><span class="text-slate-500">{{ __('অ্যাকাউন্ট') }}</span><div><x-status :value="$p?->verification_status ?? 'pending'" /></div></div>
                @if ($p?->trade_license_no)<div><span class="text-slate-500">{{ __('ট্রেড লাইসেন্স') }}</span><div>{{ $p->trade_license_no }}</div></div>@endif
                @if ($p?->guarantor_name)<div><span class="text-slate-500">{{ __('জামিনদার') }}</span><div>{{ $p->guarantor_name }} · {{ $p->guarantor_phone }}</div></div>@endif
            </div>
        </div>
        <div class="flex flex-wrap gap-2 mt-4">
            @if ($p?->shop_lat)<a href="https://www.google.com/maps/dir/?api=1&destination={{ $p->shop_lat }},{{ $p->shop_lng }}" target="_blank" rel="noopener" class="btn btn-sm"><x-icon name="map-pin" class="w-3.5 h-3.5" /> {{ __('দোকানের লোকেশনে যান') }}</a>@endif
            @if ($fv->requested_limit)<span class="badge bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300">{{ __('চাওয়া লিমিট') }}: <x-money :amount="$fv->requested_limit" /></span>@endif
            @if ($acct)<span class="badge bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300">{{ __('বর্তমান লিমিট') }}: <x-money :amount="$acct->credit_limit" /> · {{ __('ব্যবহৃত') }} <x-money :amount="$acct->credit_used" /></span>@endif
        </div>
        @if ($fv->instructions)<div class="mt-3 rounded-xl bg-sky-50 dark:bg-sky-500/10 p-3 text-sm"><b>{{ __('নির্দেশনা') }}:</b> {{ $fv->instructions }}</div>@endif
        @if ($fv->return_note)<div class="mt-3 rounded-xl bg-amber-50 dark:bg-amber-500/10 p-3 text-sm text-amber-800 dark:text-amber-200"><b>{{ __('আবার ভিজিটের কারণ') }}:</b> {{ $fv->return_note }}</div>@endif
    </div>

    @include('field.verifications.partials.nid-kyc')

    {{-- ভিজিট রিপোর্ট --}}
    @forelse ($fv->visits as $v)
        <div class="card space-y-4">
            <div class="flex flex-wrap items-center gap-3">
                <div class="card-title flex-1">{{ __('ভিজিট রিপোর্ট') }} · {{ $v->visited_at->format('d M Y, h:i A') }}</div>
                <span class="text-sm text-slate-500">{{ $v->officer->name }}</span>
                <x-status :value="$v->result" />
            </div>
            <div class="grid sm:grid-cols-4 gap-3 text-sm">
                <div class="rounded-xl bg-slate-50 dark:bg-white/[.03] p-3"><div class="text-xs text-slate-500">{{ __('দোকান আছে') }}</div>{!! $yes($v->shop_exists) !!}</div>
                <div class="rounded-xl bg-slate-50 dark:bg-white/[.03] p-3"><div class="text-xs text-slate-500">{{ __('মালিক উপস্থিত') }}</div>{!! $yes($v->owner_present) !!}</div>
                <div class="rounded-xl bg-slate-50 dark:bg-white/[.03] p-3"><div class="text-xs text-slate-500">{{ __('NID মিলেছে') }}</div>{!! $yes($v->nid_matched) !!}</div>
                <div class="rounded-xl bg-slate-50 dark:bg-white/[.03] p-3"><div class="text-xs text-slate-500">{{ __('ট্রেড লাইসেন্স দেখা') }}</div>{!! $yes($v->trade_license_seen) !!}</div>
            </div>
            <dl class="grid sm:grid-cols-3 gap-x-6 gap-y-2 text-sm">
                <div><dt class="text-slate-500">{{ __('ব্যবসার ধরন') }}</dt><dd>{{ $v->business_type ?: '—' }}</dd></div>
                <div><dt class="text-slate-500">{{ __('দোকান') }}</dt><dd>{{ $v->shop_ownership === 'own' ? __('নিজের') : ($v->shop_ownership === 'rented' ? __('ভাড়া') : '—') }}</dd></div>
                <div><dt class="text-slate-500">{{ __('ব্যবসার বয়স') }}</dt><dd>{{ $v->years_in_business !== null ? __(':n বছর', ['n' => $v->years_in_business]) : '—' }}</dd></div>
                <div><dt class="text-slate-500">{{ __('মাসিক বিক্রি (আনুমানিক)') }}</dt><dd>@if ($v->monthly_sales !== null)<x-money :amount="$v->monthly_sales" />@else — @endif</dd></div>
                <div><dt class="text-slate-500">{{ __('মালামালের মূল্য') }}</dt><dd>@if ($v->stock_value !== null)<x-money :amount="$v->stock_value" />@else — @endif</dd></div>
                <div><dt class="text-slate-500">{{ __('কর্মচারী') }}</dt><dd>{{ $v->employees ?? '—' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-slate-500">{{ __('প্রতিবেশী/রেফারেন্স') }}</dt><dd>{{ $v->neighbor_reference ?: '—' }}</dd></div>
                <div><dt class="text-slate-500">{{ __('অফিসারের রেটিং') }}</dt><dd class="text-amber-500">{{ $v->rating ? str_repeat('★', $v->rating) . str_repeat('☆', 5 - $v->rating) : '—' }}</dd></div>
            </dl>
            @if ($v->notes)<div class="rounded-xl bg-slate-50 dark:bg-white/[.03] p-3 text-sm">{{ $v->notes }}</div>@endif
            <div class="flex flex-wrap items-center gap-3">
                @if ($v->recommended_limit)<div class="rounded-2xl px-4 py-2 bg-linear-to-br from-emerald-500 to-teal-600 text-white"><div class="text-[11px] text-white/80">{{ __('সুপারিশকৃত লিমিট') }}</div><div class="text-lg font-extrabold"><x-money :amount="$v->recommended_limit" /></div></div>@endif
                @if ($v->mapUrl())<a href="{{ $v->mapUrl() }}" target="_blank" rel="noopener" class="btn btn-sm"><x-icon name="map-pin" class="w-3.5 h-3.5" /> GPS {{ $v->lat }}, {{ $v->lng }} @if ($v->gps_accuracy)(±{{ $v->gps_accuracy }}m)@endif</a>@endif
            </div>
            @if ($v->photos)
                <div class="grid grid-cols-3 sm:grid-cols-6 gap-2">
                    @foreach ($v->photos as $i => $ph)
                        <a href="{{ route('admin.field.visits.photo', [$v, $i]) }}" target="_blank" class="block aspect-square rounded-xl overflow-hidden bg-slate-100"><img src="{{ route('admin.field.visits.photo', [$v, $i]) }}" alt="" class="w-full h-full object-cover" loading="lazy"></a>
                    @endforeach
                </div>
            @endif
        </div>
    @empty
        <div class="card text-center py-10 text-slate-500"><x-i3d name="delivery_truck" class="w-14 h-14 mx-auto mb-2" />{{ __('এখনো ভিজিট রিপোর্ট জমা হয়নি') }}</div>
    @endforelse
</div>

<div class="space-y-5">
    {{-- অ্যাকশন --}}
    @if (($u->isAdmin() || $u->isFieldManager()) && in_array($fv->status, ['requested', 'assigned', 'returned'], true) && $officers->isNotEmpty())
        <form method="POST" action="{{ route('admin.field.verifications.assign', $fv) }}" class="card space-y-3">@csrf
            <div class="card-title">{{ $fv->officer ? __('অফিসার বদলান') : __('ফিল্ড অফিসারকে দিন') }}</div>
            <select name="officer_id" class="input" required>@foreach ($officers as $o)<option value="{{ $o->id }}" @selected($fv->officer_id === $o->id)>{{ $o->name }} · {{ $o->field_area ?: $o->phone }} ({{ __(':n টি বাকি', ['n' => $o->open_count]) }})</option>@endforeach</select>
            <div><label class="label">{{ __('কবের মধ্যে ভিজিট') }}</label><input type="date" name="due_date" value="{{ $fv->due_date?->toDateString() ?? now()->addDays(2)->toDateString() }}" min="{{ today()->toDateString() }}" class="input"></div>
            <textarea name="instructions" rows="2" class="input" placeholder="{{ __('অফিসারের জন্য নির্দেশনা (ঐচ্ছিক)') }}">{{ $fv->instructions }}</textarea>
            <button class="btn-primary w-full">{{ __('অ্যাসাইন করুন') }}</button>
        </form>
    @endif

    @if (($u->isAdmin() || $u->isFieldManager()) && $fv->status === 'submitted')
        <div class="card space-y-3" x-data="{ back: false }">
            <div class="card-title">{{ __('রিপোর্ট রিভিউ') }}</div>
            <form method="POST" action="{{ route('admin.field.verifications.forward', $fv) }}" class="space-y-2" x-show="!back">@csrf
                <input name="note" class="input" maxlength="255" placeholder="{{ __('অ্যাডমিনের জন্য মন্তব্য (ঐচ্ছিক)') }}">
                <button class="btn-primary w-full"><x-icon name="send" class="w-4 h-4" /> {{ __('অনুমোদনের জন্য অ্যাডমিনকে পাঠান') }}</button>
            </form>
            <button type="button" class="btn w-full" x-show="!back" @click="back = true">↩ {{ __('অফিসারকে আবার ভিজিটে পাঠান') }}</button>
            <form method="POST" action="{{ route('admin.field.verifications.send-back', $fv) }}" class="space-y-2" x-show="back" x-cloak>@csrf
                <input name="note" class="input" required maxlength="255" placeholder="{{ __('কী আবার দেখতে হবে?') }}">
                <div class="flex gap-2"><button class="btn-primary flex-1">{{ __('ফেরত পাঠান') }}</button><button type="button" class="btn" @click="back = false">{{ __('বাতিল') }}</button></div>
            </form>
        </div>
    @endif

    @if ($u->isAdmin() && in_array($fv->status, ['submitted', 'reviewed'], true))
        <div class="card space-y-3 border-emerald-300! dark:border-emerald-500/30!" x-data="{ limit: {{ (float) ($fv->recommended_limit ?: ($fv->requested_limit ?: 0)) }}, rej: false }">
            <div class="card-title flex items-center gap-2"><x-i3d name="check_mark_button" class="w-7 h-7" /> {{ __('অ্যাডমিন অনুমোদন') }}</div>
            @if ($fv->status === 'submitted' && \App\Models\Setting::enabled('field_manager_review'))<div class="text-xs text-amber-700 dark:text-amber-300">{{ __('ফিল্ড ম্যানেজারের রিভিউ এখনো হয়নি; চাইলে সরাসরি অনুমোদন দিতে পারেন।') }}</div>@endif
            <form method="POST" action="{{ route('admin.field.verifications.approve', $fv) }}" class="space-y-3" x-show="!rej">@csrf
                <div><label class="label">{{ __('চূড়ান্ত ক্রেডিট লিমিট (৳)') }}</label><input type="number" name="approved_limit" x-model.number="limit" min="1" step="1" class="input text-lg font-bold" required></div>
                <div class="flex flex-wrap gap-1.5">@foreach ($limits as $l)<button type="button" class="badge bg-slate-100 text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 dark:bg-white/5 dark:text-slate-300" @click="limit = {{ $l }}">৳{{ number_format($l) }}</button>@endforeach</div>
                <input name="note" class="input" maxlength="255" placeholder="{{ __('মন্তব্য (ঐচ্ছিক)') }}">
                <button class="btn-primary w-full">{{ __('অনুমোদন দিন ও ক্রেডিট চালু করুন') }}</button>
            </form>
            <button type="button" class="btn w-full text-rose-600" x-show="!rej" @click="rej = true">{{ __('বাতিল করুন') }}</button>
            <form method="POST" action="{{ route('admin.field.verifications.reject', $fv) }}" class="space-y-2" x-show="rej" x-cloak>@csrf
                <input name="note" class="input" required maxlength="255" placeholder="{{ __('বাতিলের কারণ (দোকানদার SMS এ পাবে)') }}">
                <div class="flex gap-2"><button class="btn-danger flex-1">{{ __('বাতিল নিশ্চিত') }}</button><button type="button" class="btn" @click="rej = false">{{ __('ফিরে যান') }}</button></div>
            </form>
        </div>
    @endif

    {{-- টাইমলাইন --}}
    <div class="card">
        <div class="card-title mb-3">{{ __('টাইমলাইন') }}</div>
        <ol class="space-y-3 text-sm">
            <li class="flex gap-3"><span class="mt-1 w-2.5 h-2.5 rounded-full bg-slate-300 shrink-0"></span><div><b>{{ __('যাচাই খোলা হয়েছে') }}</b><div class="text-xs text-slate-500">{{ $fv->created_at->format('d/m/Y h:i A') }}</div></div></li>
            @if ($fv->assigned_at)<li class="flex gap-3"><span class="mt-1 w-2.5 h-2.5 rounded-full bg-blue-400 shrink-0"></span><div><b>{{ __('অফিসারকে দেওয়া') }}: {{ $fv->officer?->name }}</b><div class="text-xs text-slate-500">{{ $fv->assigned_at->format('d/m/Y h:i A') }} · {{ $fv->assigner?->name }}</div></div></li>@endif
            @if ($fv->submitted_at)<li class="flex gap-3"><span class="mt-1 w-2.5 h-2.5 rounded-full bg-amber-400 shrink-0"></span><div><b>{{ __('রিপোর্ট জমা') }}</b><div class="text-xs text-slate-500">{{ $fv->submitted_at->format('d/m/Y h:i A') }}</div></div></li>@endif
            @if ($fv->reviewed_at)<li class="flex gap-3"><span class="mt-1 w-2.5 h-2.5 rounded-full bg-violet-400 shrink-0"></span><div><b>{{ $fv->status === 'returned' ? __('ফেরত পাঠানো') : __('ম্যানেজার রিভিউ') }}</b><div class="text-xs text-slate-500">{{ $fv->reviewed_at->format('d/m/Y h:i A') }} · {{ $fv->reviewer?->name }}</div>@if ($fv->review_note)<div class="text-xs">{{ $fv->review_note }}</div>@endif</div></li>@endif
            @if ($fv->decided_at)<li class="flex gap-3"><span class="mt-1 w-2.5 h-2.5 rounded-full {{ $fv->status === 'approved' ? 'bg-emerald-500' : 'bg-rose-500' }} shrink-0"></span><div><b>{{ $fv->status === 'approved' ? __('অনুমোদিত') . ' · ৳' . number_format((float) $fv->approved_limit) : __('বাতিল') }}</b><div class="text-xs text-slate-500">{{ $fv->decided_at->format('d/m/Y h:i A') }} · {{ $fv->decider?->name }}</div>@if ($fv->decision_note)<div class="text-xs">{{ $fv->decision_note }}</div>@endif</div></li>@endif
        </ol>
    </div>

    @if ($previous->isNotEmpty())
        <div class="card">
            <div class="card-title mb-2">{{ __('আগের যাচাই') }}</div>
            @foreach ($previous as $pv)
                <a href="{{ route('admin.field.verifications.show', $pv) }}" class="flex items-center justify-between py-1.5 text-sm"><span class="font-mono text-xs">{{ $pv->ref_no }}</span><x-status :value="$pv->status" /></a>
            @endforeach
        </div>
    @endif
</div>
</div>
@endsection

{{--
| v5.0 সুপার অ্যাডমিন: ব্যবসার নিয়ম — লোনের মেয়াদ ও %, রিওয়ার্ড, মিনিমাম অর্ডার, ক্রেডিট বৃদ্ধি,
| জেলাভিত্তিক প্রোডাক্ট, সাপ্লায়ার পেমেন্ট, হোম পেজের Get App লেখা। কন্ট্রোলার: Admin/BusinessSettingController
--}}
@extends('layouts.admin')
@section('title', __('ব্যবসার নিয়ম'))
@section('subtitle', __('লোন, রিওয়ার্ড, মিনিমাম অর্ডার, ক্রেডিট বৃদ্ধি, জেলা ও সাপ্লায়ার — সব এক জায়গায়'))
@section('content')
@php $on = fn ($k) => (string) ($v[$k] ?? '0') === '1'; @endphp
<form method="POST" action="{{ route('admin.business.update') }}" class="space-y-5">@csrf @method('PUT')
    @if ($errors->any())<div class="alert alert-error"><div>@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>@endif

    {{-- ১) লোনের মেয়াদ --}}
    <div class="card space-y-4" x-data="{ rows: {{ Js::from(old('tenors', $tenors)) }} }">
        <div class="flex items-center gap-3"><x-i3d name="hourglass_not_done" class="w-10 h-10" /><div><div class="card-title">{{ __('ক্রেডিট লোনের মেয়াদ') }}</div><div class="text-sm text-slate-500">{{ __('প্রতিটি মেয়াদের আলাদা চার্জ %; মেয়াদের আগে পুরো শোধ করলে রিওয়ার্ড %') }}</div></div></div>
        <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="loan_tenor_enabled" value="1" class="check" @checked($on('loan_tenor_enabled'))> {{ __('মেয়াদভিত্তিক লোন চালু (বন্ধ থাকলে আগের মতো দৈনিক কিস্তির পরিমাণ বেছে নেবে)') }}</label>
        <div class="overflow-x-auto">
            <table class="tbl">
                <thead><tr><th>{{ __('মেয়াদ (দিন)') }}</th><th>{{ __('চার্জ %') }}</th><th>{{ __('আগাম শোধের রিওয়ার্ড %') }}</th><th>{{ __('উদাহরণ: ৳১০,০০০') }}</th><th></th></tr></thead>
                <tbody>
                    <template x-for="(r, i) in rows" :key="i">
                        <tr>
                            <td><input type="number" min="1" max="365" class="input w-28" :name="`tenors[${i}][days]`" x-model.number="r.days"></td>
                            <td><input type="number" step="0.01" min="0" max="100" class="input w-28" :name="`tenors[${i}][percent]`" x-model.number="r.percent"></td>
                            <td><input type="number" step="0.01" min="0" max="100" class="input w-28" :name="`tenors[${i}][reward]`" x-model.number="r.reward"></td>
                            <td class="text-sm text-slate-500" x-text="'৳' + (10000 * (1 + (+r.percent || 0) / 100)).toFixed(0) + ' · ' + {{ Js::from(__('রিওয়ার্ড')) }} + ' ৳' + (10000 * (+r.reward || 0) / 100).toFixed(0)"></td>
                            <td><button type="button" class="btn btn-sm text-rose-600" @click="rows.splice(i, 1)"><x-icon name="trash-2" class="w-3.5 h-3.5" /></button></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
        <button type="button" class="btn btn-sm" @click="rows.push({ days: '', percent: 0, reward: 0 })" x-show="rows.length < 8"><x-icon name="plus" class="w-4 h-4" /> {{ __('মেয়াদ যোগ করুন') }}</button>
        <div class="grid sm:grid-cols-2 gap-4">
            <div><label class="label">{{ __('কত দিন আগে শোধ করলে "আগাম" ধরা হবে') }}</label><input type="number" name="loan_early_days" value="{{ old('loan_early_days', $v['loan_early_days']) }}" min="0" max="60" class="input"><div class="text-xs text-slate-500 mt-1">{{ __('০ দিলে শেষ তারিখের দিন বা আগে শোধ করলেই রিওয়ার্ড') }}</div></div>
            <div><label class="label">{{ __('কিস্তি কখন শুরু') }}</label>
                <select name="installment_start" class="input">
                    <option value="after_delivery" @selected($v['installment_start'] === 'after_delivery')>{{ __('ডেলিভারি কমপ্লিট হওয়ার পর (সুপারিশকৃত)') }}</option>
                    <option value="on_confirm" @selected($v['installment_start'] === 'on_confirm')>{{ __('অর্ডার কনফার্ম হলেই') }}</option>
                </select></div>
        </div>
    </div>

    {{-- v6.0: সাধারণ কাস্টমার --}}
    <div class="card space-y-4" x-data="{ rows: {{ Js::from(old('ctenors', $customerTenors)) }} }">
        <div class="flex items-center gap-3"><x-i3d name="bust_in_silhouette" class="w-10 h-10" /><div><div class="card-title">{{ __('সাধারণ কাস্টমার') }}</div><div class="text-sm text-slate-500">{{ __('দোকানদারের মতোই কেনে — প্রোডাক্ট, দাম ও ক্রেডিট আলাদা। প্রোডাক্টের দাম: প্রোডাক্ট এডিট → "সাধারণ কাস্টমারের দাম"') }}</div></div></div>
        <div class="grid sm:grid-cols-2 gap-3">
            <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="customer_enabled" value="1" class="check" @checked($on('customer_enabled'))> {{ __('রেজিস্ট্রেশনে "সাধারণ কাস্টমার" অপশন দেখাও') }}</label>
            <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="customer_credit_enabled" value="1" class="check" @checked($on('customer_credit_enabled'))> {{ __('সাধারণ কাস্টমার ক্রেডিট/কিস্তিতে কিনতে পারবে') }}</label>
        </div>
        <div class="text-sm font-semibold">{{ __('কাস্টমারের লোনের মেয়াদ ও চার্জ (সব সারি মুছে দিলে দোকানদারেরটাই)') }}</div>
        <div class="overflow-x-auto">
            <table class="tbl">
                <thead><tr><th>{{ __('মেয়াদ (দিন)') }}</th><th>{{ __('চার্জ %') }}</th><th>{{ __('আগাম শোধের রিওয়ার্ড %') }}</th><th>{{ __('উদাহরণ: ৳১০,০০০') }}</th><th></th></tr></thead>
                <tbody>
                    <template x-for="(r, i) in rows" :key="i">
                        <tr>
                            <td><input type="number" min="1" max="365" class="input w-28" :name="`ctenors[${i}][days]`" x-model.number="r.days"></td>
                            <td><input type="number" step="0.01" min="0" max="100" class="input w-28" :name="`ctenors[${i}][percent]`" x-model.number="r.percent"></td>
                            <td><input type="number" step="0.01" min="0" max="100" class="input w-28" :name="`ctenors[${i}][reward]`" x-model.number="r.reward"></td>
                            <td class="text-sm text-slate-500" x-text="'৳' + (10000 * (1 + (+r.percent || 0) / 100)).toFixed(0)"></td>
                            <td><button type="button" class="btn btn-sm text-rose-600" @click="rows.splice(i, 1)"><x-icon name="trash-2" class="w-3.5 h-3.5" /></button></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
        <button type="button" class="btn btn-sm" @click="rows.push({ days: '', percent: 0, reward: 0 })" x-show="rows.length < 8"><x-icon name="plus" class="w-4 h-4" /> {{ __('মেয়াদ যোগ করুন') }}</button>
        <div class="grid sm:grid-cols-3 gap-4">
            <div><label class="label">{{ __('ক্রেডিট লিমিটের অপশন (কমা দিয়ে)') }}</label><input name="credit_limit_options_customer" value="{{ old('credit_limit_options_customer', $v['credit_limit_options_customer']) }}" class="input" placeholder="1000,2000,5000"></div>
            <div><label class="label">{{ __('মিনিমাম অর্ডার — মেইন/অনলাইন (৳)') }}</label><input type="number" step="0.01" min="0" name="min_order_amount_customer" value="{{ old('min_order_amount_customer', $v['min_order_amount_customer']) }}" class="input" placeholder="{{ __('খালি = দোকানদারেরটা') }}"></div>
            <div><label class="label">{{ __('মিনিমাম অর্ডার — ক্রেডিট (৳)') }}</label><input type="number" step="0.01" min="0" name="min_order_credit_customer" value="{{ old('min_order_credit_customer', $v['min_order_credit_customer']) }}" class="input" placeholder="{{ __('খালি = দোকানদারেরটা') }}"></div>
        </div>
    </div>

    {{-- v6.0: লগইন, স্বাগতম SMS, NID --}}
    <div class="card space-y-3">
        <div class="flex items-center gap-3"><x-i3d name="locked" class="w-10 h-10" /><div><div class="card-title">{{ __('লগইন, স্বাগতম SMS ও NID') }}</div><div class="text-sm text-slate-500">{{ __('SMS গেটওয়ে (MRAM): সেটআপ → SMS') }}</div></div></div>
        <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="otp_login" value="1" class="check" @checked($on('otp_login'))> {{ __('দোকানদার/কাস্টমার মোবাইল + OTP দিয়ে লগইন (পাসওয়ার্ড লাগবে না)') }}</label>
        <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="welcome_sms" value="1" class="check" @checked($on('welcome_sms'))> {{ __('নতুন অ্যাকাউন্টে স্বাগতম SMS') }}</label>
        <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="credit_requires_nid" value="1" class="check" @checked($on('credit_requires_nid'))> {{ __('ক্রেডিট/কিস্তির আগে NID জমা + অ্যাডমিন অনুমোদন বাধ্যতামূলক') }}</label>
        <div class="text-xs text-slate-500">{{ __('NID আবেদন দেখতে') }}: <a href="{{ route('admin.kyc.index') }}" class="text-brand-600 font-semibold">{{ __('NID যাচাই (ক্রেডিট/কিস্তি)') }}</a></div>
    </div>

    {{-- ২) রিওয়ার্ড --}}
    <div class="card space-y-4">
        <div class="flex items-center gap-3"><x-i3d name="gem_stone" class="w-10 h-10" /><div><div class="card-title">{{ __('রিওয়ার্ড') }}</div><div class="text-sm text-slate-500">{{ __('দোকানদার রিওয়ার্ড জমিয়ে মেইন ব্যালেন্সে নিতে পারবে') }}</div></div></div>
        <div class="grid sm:grid-cols-2 gap-2">
            <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="reward_enabled" value="1" class="check" @checked($on('reward_enabled'))> {{ __('রিওয়ার্ড চালু') }}</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="profit_to_reward" value="1" class="check" @checked($on('profit_to_reward'))> {{ __('মেইন ব্যালেন্সে টাকা রাখার প্রফিট রিওয়ার্ডে যাবে') }}</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="cashback_to_reward" value="1" class="check" @checked($on('cashback_to_reward'))> {{ __('ক্যাশব্যাক অফার রিওয়ার্ডে যাবে') }}</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="reward_purchase_credit" value="1" class="check" @checked($on('reward_purchase_credit'))> {{ __('ক্রেডিট কেনাকাটাতেও রিওয়ার্ড (পুরো শোধের পর)') }}</label>
        </div>
        <div class="grid sm:grid-cols-3 gap-4">
            <div><label class="label">{{ __('কমপক্ষে কত ঘণ্টা টাকা রাখতে হবে') }}</label><input type="number" name="reward_hold_hours" value="{{ old('reward_hold_hours', $v['reward_hold_hours']) }}" min="0" max="720" class="input"><div class="text-xs text-slate-500 mt-1">{{ __('হার ও সময়কাল') }} → <a href="{{ route('admin.profit.index') }}" class="text-brand-600">{{ __('ওয়ালেট প্রফিট') }}</a></div></div>
            <div><label class="label">{{ __('কেনাকাটার রিওয়ার্ড %') }}</label><input type="number" step="0.01" name="reward_purchase_percent" value="{{ old('reward_purchase_percent', $v['reward_purchase_percent']) }}" min="0" max="50" class="input"></div>
            <div><label class="label">{{ __('মেইন ব্যালেন্সে নিতে সর্বনিম্ন (৳)') }}</label><input type="number" step="0.01" name="reward_min_convert" value="{{ old('reward_min_convert', $v['reward_min_convert']) }}" min="0" class="input"></div>
        </div>
    </div>

    <div class="grid xl:grid-cols-2 gap-5">
        {{-- ৩) মিনিমাম অর্ডার --}}
        <div class="card space-y-4">
            <div class="flex items-center gap-3"><x-i3d name="package" class="w-10 h-10" /><div class="card-title">{{ __('মিনিমাম অর্ডার') }}</div></div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div><label class="label">{{ __('মেইন ব্যালেন্স / অনলাইন / ক্যাশ (৳)') }}</label><input type="number" step="0.01" name="min_order_amount" value="{{ old('min_order_amount', $v['min_order_amount']) }}" min="0" class="input"></div>
                <div><label class="label">{{ __('ক্রেডিট অর্ডার (৳)') }}</label><input type="number" step="0.01" name="min_order_credit" value="{{ old('min_order_credit', $v['min_order_credit']) }}" min="0" class="input"></div>
            </div>
            <div class="text-xs text-slate-500">{{ __('০ মানে কোনো সীমা নেই। ডিসকাউন্টের পরের সাবটোটাল ধরা হয়।') }}</div>
        </div>
        {{-- ৪) ক্রেডিট বৃদ্ধি --}}
        <div class="card space-y-4">
            <div class="flex items-center gap-3"><x-i3d name="bank" class="w-10 h-10" /><div class="card-title">{{ __('লেনদেনে ক্রেডিট লিমিট বৃদ্ধি') }}</div></div>
            <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="credit_grow_enabled" value="1" class="check" @checked($on('credit_grow_enabled'))> {{ __('চালু — ডেলিভারি হওয়া কেনাকাটা ও সময়মতো শোধ করা লোনে লিমিট বাড়বে') }}</label>
            <div class="grid sm:grid-cols-2 gap-4">
                <div><label class="label">{{ __('লেনদেনের কত % লিমিটে যোগ') }}</label><input type="number" step="0.01" name="credit_grow_percent" value="{{ old('credit_grow_percent', $v['credit_grow_percent']) }}" min="0" max="100" class="input"></div>
                <div><label class="label">{{ __('সর্বোচ্চ লিমিট (৳)') }}</label><input type="number" step="1" name="credit_grow_cap" value="{{ old('credit_grow_cap', $v['credit_grow_cap']) }}" min="0" class="input"></div>
            </div>
        </div>
        {{-- ৫) জেলা --}}
        <div class="card space-y-3">
            <div class="flex items-center gap-3"><x-i3d name="globe_with_meridians" class="w-10 h-10" /><div class="card-title">{{ __('জেলাভিত্তিক প্রোডাক্ট') }}</div></div>
            <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="district_products_only" value="1" class="check" @checked($on('district_products_only'))> {{ __('দোকানদার শুধু নিজের জেলার + সারা বাংলাদেশের প্রোডাক্ট দেখবে') }}</label>
            <div class="text-xs text-slate-500">{{ __('জেলা নির্ধারণ হয় রেজিস্ট্রেশনের জেলা থেকে। প্রোডাক্টের ফর্মে "এলাকা" দিয়ে সারা বাংলাদেশ বা নির্দিষ্ট জেলা/থানা বাছাই করুন।') }}</div>
        </div>
        {{-- ৬) সাপ্লায়ার --}}
        <div class="card space-y-3">
            <div class="flex items-center gap-3"><x-i3d name="convenience_store" class="w-10 h-10" /><div class="card-title">{{ __('সাপ্লায়ার পেমেন্ট') }}</div></div>
            <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="supplier_settle_enabled" value="1" class="check" @checked($on('supplier_settle_enabled'))> {{ __('প্রতিদিন রাত ১:৩০ এ ডেলিভারি হওয়া সাপ্লাইয়ের টাকা "ট্রান্সফার পেন্ডিং" হবে') }}</label>
            <div><label class="label">{{ __('সাপ্লায়ারের সর্বনিম্ন উইথড্র (৳)') }}</label><input type="number" step="0.01" name="supplier_min_withdraw" value="{{ old('supplier_min_withdraw', $v['supplier_min_withdraw']) }}" min="0" class="input"></div>
        </div>
    </div>

    {{-- ৭) হোম পেজ --}}
    <div class="card space-y-3">
        <div class="flex items-center gap-3"><x-i3d name="mobile_phone" class="w-10 h-10" /><div><div class="card-title">{{ __('হোম পেজের Get App অংশ') }}</div><div class="text-sm text-slate-500">{{ __('হোম পেজের ব্যানার') }} → <a href="{{ route('admin.banners.index') }}" class="text-brand-600">{{ __('ব্যানার') }}</a> ({{ __('জায়গা: হোম পেজ') }})</div></div></div>
        <div><label class="label">{{ __('শিরোনাম') }}</label><input name="home_getapp_title" value="{{ old('home_getapp_title', $v['home_getapp_title']) }}" maxlength="120" class="input"></div>
        <div><label class="label">{{ __('বিবরণ') }}</label><textarea name="home_getapp_text" rows="2" maxlength="300" class="input">{{ old('home_getapp_text', $v['home_getapp_text']) }}</textarea></div>
    </div>

    <div class="flex justify-end"><button class="btn-primary"><x-icon name="save" class="w-4 h-4" /> {{ __('সেভ করুন') }}</button></div>
</form>
@endsection

{{--
| v6.1 সুপার অ্যাডমিন: OTP ও SMS নিয়ন্ত্রণ (কন্ট্রোলার: Admin/SiteController@otp)
|   ১. সিস্টেমের OTP (রেজিস্ট্রেশন, লগইন, পাসওয়ার্ড রিসেট, অ্যাডমিন লগইন, ডেলিভারি কোড) — অন/অফ
|   ২. "পেজে ঢোকার আগে OTP" — তৈরি করা ৫টা + যত খুশি নতুন পেজ যোগ, প্রতিটা অন/অফ, কত মিনিট মনে রাখবে
|   ৩. কোন SMS যাবে — প্রতিটা SMS অন/অফ (লেখা বদলাতে: সেটআপ → SMS)
--}}
@extends('layouts.admin')
@section('title', __('OTP ও SMS নিয়ন্ত্রণ'))
@section('subtitle', __('কোথায় কোথায় OTP যায় — সব এক জায়গায়। যেকোনোটা অন/অফ করুন, নতুন জায়গা যোগ করুন।'))
@section('content')
<form method="POST" action="{{ route('admin.otp.update') }}" class="space-y-5" x-data="{ gates: {{ Js::from($gates) }}, add() { this.gates.push({ id: '', label: '', path: '', minutes: 30, on: true, preset: false }) } }">
    @csrf @method('PUT')
    @if ($errors->any())<div class="alert alert-error"><div>@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>@endif

    <div class="card space-y-4">
        <div class="flex items-center gap-3"><x-i3d name="locked" class="w-10 h-10" /><div><div class="card-title">{{ __('১. সিস্টেমের OTP') }}</div><div class="text-sm text-slate-500">{{ __('এই জায়গাগুলোতে মোবাইলে ৬ ডিজিটের OTP যায়') }}</div></div></div>
        <div class="divide-y divide-slate-100 dark:divide-white/5">
            @foreach ($builtin as $k => [$label, $desc, $setting])
                <label class="flex items-center justify-between gap-4 py-3 cursor-pointer">
                    <span><span class="block font-bold text-slate-900 dark:text-white">{{ __($label) }}</span><span class="block text-xs text-slate-500">{{ __($desc) }}</span></span>
                    <input type="checkbox" name="builtin[{{ $k }}]" value="1" class="toggle" @checked(\App\Support\OtpPoints::on($k))>
                </label>
            @endforeach
            <div class="flex flex-wrap items-center justify-between gap-4 py-3">
                <span><span class="block font-bold text-slate-900 dark:text-white">{{ __('ডেলিভারি কোড') }}</span><span class="block text-xs text-slate-500">{{ __('পণ্য বুঝে পেলে ক্রেতার ফোনে কোড যায়, ডেলিভারি ম্যান সেটা দিয়ে ডেলিভারি সম্পন্ন করে') }}</span></span>
                <select name="delivery_otp_mode" class="input w-auto">
                    <option value="credit" @selected($deliveryMode === 'credit')>{{ __('শুধু ক্রেডিট অর্ডারে') }}</option>
                    <option value="all" @selected($deliveryMode === 'all')>{{ __('সব অর্ডারে') }}</option>
                    <option value="none" @selected($deliveryMode === 'none')>{{ __('বন্ধ') }}</option>
                </select>
            </div>
            <label class="flex items-center justify-between gap-4 py-3 cursor-pointer">
                <span><span class="block font-bold text-slate-900 dark:text-white">{{ __('রেজিস্ট্রেশনে পাসওয়ার্ড বাধ্যতামূলক') }}</span><span class="block text-xs text-slate-500">{{ __('চালু: কাস্টমার পাসওয়ার্ড বাছাই করবে (পরে পাসওয়ার্ড বা OTP দুইভাবেই লগইন)। বন্ধ: পাসওয়ার্ড ঐচ্ছিক।') }}</span></span>
                <input type="checkbox" name="register_password" value="1" class="toggle" @checked(\App\Models\Setting::enabled('register_password'))>
            </label>
        </div>
    </div>

    <div class="card space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3"><x-i3d name="shield" class="w-10 h-10" /><div><div class="card-title">{{ __('২. পেজে ঢোকার আগে OTP') }}</div><div class="text-sm text-slate-500">{{ __('চালু করা পেজ খুলতে আগে মোবাইলের OTP লাগবে। একবার দিলে যত মিনিট লিখবেন তত মিনিট আর চাইবে না।') }}</div></div></div>
            <button type="button" class="btn-primary" @click="add()"><x-icon name="plus" class="w-4 h-4" /> {{ __('নতুন জায়গা যোগ করুন') }}</button>
        </div>
        <div class="overflow-x-auto">
            <table class="tbl">
                <thead><tr><th>{{ __('চালু') }}</th><th>{{ __('নাম') }}</th><th>{{ __('পেজের লিংক') }}</th><th>{{ __('কত মিনিট মনে রাখবে') }}</th><th></th></tr></thead>
                <tbody>
                    <template x-for="(g, i) in gates" :key="i">
                        <tr>
                            <td><input type="hidden" :name="`gates[${i}][id]`" :value="g.id"><input type="checkbox" class="toggle" :name="`gates[${i}][on]`" value="1" x-model="g.on"></td>
                            <td><input class="input min-w-[180px]" :name="`gates[${i}][label]`" x-model="g.label" :readonly="g.preset" placeholder="{{ __('যেমন: অর্ডার তালিকা') }}"></td>
                            <td><div class="flex items-center gap-1"><span class="text-slate-400 text-sm">/</span><input class="input min-w-[160px]" :name="`gates[${i}][path]`" x-model="g.path" :readonly="g.preset" list="otp-suggest" placeholder="orders"></div></td>
                            <td><input type="number" min="1" max="1440" class="input w-24" :name="`gates[${i}][minutes]`" x-model.number="g.minutes"></td>
                            <td><button type="button" class="btn btn-sm text-rose-600" x-show="!g.preset" @click="gates.splice(i, 1)"><x-icon name="trash-2" class="w-3.5 h-3.5" /></button></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
        <datalist id="otp-suggest">@foreach ($suggest as $path => $lbl)<option value="{{ $path }}">{{ __($lbl) }}</option>@endforeach</datalist>
        <p class="text-xs text-slate-500">{{ __('পেজের লিংক: ওয়েবসাইটের ঠিকানার পরের অংশ। যেমন wholesaleclub.online/orders হলে লিখুন orders। পুরো লিংক পেস্ট করলেও চলবে। লগইন/রেজিস্ট্রেশন পেজে দেওয়া যায় না।') }}</p>
    </div>

    <div class="card space-y-4">
        <div class="flex items-center gap-3"><x-i3d name="envelope" class="w-10 h-10" /><div><div class="card-title">{{ __('৩. কোন SMS যাবে') }}</div><div class="text-sm text-slate-500">{{ __('বন্ধ করলে সেই SMS আর যাবে না। OTP ও ডেলিভারি কোড সবসময় যায়। লেখা বদলাতে:') }} <a href="{{ route('admin.integrations.edit', 'sms') }}" class="link-more">{{ __('সেটআপ → SMS') }}</a></div></div></div>
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-2">
            @foreach ($labels as $key => $lbl)
                @continue(str_starts_with($key, 'otp'))
                <label class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 dark:border-white/10 px-3 py-2.5 cursor-pointer">
                    <span class="text-sm font-semibold">{{ __($lbl) }}</span>
                    <input type="checkbox" name="sms[{{ $key }}]" value="1" class="toggle" @checked(\App\Models\Setting::get('sms_off_' . $key) !== '1')>
                </label>
            @endforeach
        </div>
    </div>

    <div class="flex justify-end"><button class="btn-primary px-8!">{{ __('সেভ করুন') }}</button></div>
</form>
@endsection

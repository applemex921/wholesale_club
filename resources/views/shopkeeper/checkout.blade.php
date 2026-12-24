{{--
| চেকআউট (PDF 6.3, 6.5 + v1.1)
|   বাম: ১. প্রোডাক্ট (পরিমাণ +/-) → ২. আপনার তথ্য → ৩. পেমেন্ট মেথড (ওয়ালেট / অনলাইন / বিকাশ-নগদ-রকেট / ব্যাংক / ক্রেডিট)
|        ক্রেডিট বাছলে: দৈনিক কিস্তি + ছবি + সিগনেচার + শর্তাবলী
|   ডান: অর্ডার সারাংশ + কুপন কোড + অর্ডার সাবমিট (মোবাইলে নিচে স্টিকি বার)
| JS: checkoutPage, cameraCapture, signatureBox, filePreview (resources/js/app.js)
--}}
@extends('layouts.shop')
@section('title', __('চেকআউট'))
@section('hide_mnav', '1')
@push('px')<script>if(window.fbq)fbq('track','InitiateCheckout',{currency:'BDT'});if(window.gtag)gtag('event','begin_checkout',{currency:'BDT'});</script>@endpush
@section('content')
@php
    $f = fn ($k) => \App\Support\Features::on($k);
    // v6.0: তিন ব্যালেন্স — মেইন, ক্রেডিট, রিওয়ার্ড; যেটা দিয়ে কিনবে সেটা থেকেই কাটা হবে
    $rewardPay = $f('sk.pay_reward') && \App\Services\RewardService::enabled();
    $balances = array_filter([
        $f('sk.pay_wallet') ? ['wallet', __('মেইন ব্যালেন্স'), (float) $user->wallet_balance, 'from-brand-600 to-violet-600'] : null,
        $f('sk.pay_credit') ? ['credit', __('ক্রেডিট ব্যালেন্স'), $eligibility['ok'] ? (float) $account->available() : 0.0, 'from-amber-500 to-orange-500'] : null,
        $rewardPay ? ['reward', __('রিওয়ার্ড ব্যালেন্স'), (float) $user->reward_balance, 'from-emerald-500 to-teal-600'] : null,
    ]);
    $mobileMethods = $manualMethods->where('kind', 'mobile');
    $bankMethods = $manualMethods->where('kind', 'bank');
    $opts = [
        'lines' => $lines,
        'type' => old('payment_type', ''),
        'gateway' => old('online_gateway', array_key_first($gateways) ?? ''),
        'method' => old('payment_method_id', ''),
        'daily' => old('daily_amount', ''),
        'tenor' => old('tenor_days', ''),
        'tenorMode' => $tenorMode,
        'tenors' => $tenors,
        'minCash' => $minCash,
        'minCredit' => $minCredit,
        'coupon' => old('coupon_code', ''),
        'couponUrl' => route('checkout.coupon'),
        'chargeType' => $chargeType,
        'chargePercent' => $chargePercent,
        'chargeFixed' => $chargeFixed,
        'downPercent' => $downPercent,
        'netError' => __('নেটওয়ার্ক সমস্যা, আবার চেষ্টা করুন।'),
    ] + $charges;
@endphp

{{-- ধাপ নির্দেশক --}}
<div class="flex items-center gap-2 sm:gap-4 text-xs sm:text-sm font-semibold mb-1">
    <a href="{{ $mode === 'buy' ? route('catalog') : route('cart.index') }}" class="flex items-center gap-2 text-emerald-600"><span class="w-7 h-7 rounded-full bg-emerald-500 text-white grid place-items-center"><x-icon name="check" class="w-4 h-4" /></span>{{ $mode === 'buy' ? __('প্রোডাক্ট') : __('কার্ট') }}</a>
    <span class="flex-1 h-0.5 bg-linear-to-r from-emerald-400 to-brand-500 rounded"></span>
    <span class="flex items-center gap-2 text-brand-600 dark:text-brand-300"><span class="w-7 h-7 rounded-full bg-linear-to-br from-brand-600 to-violet-600 text-white grid place-items-center">2</span>{{ __('চেকআউট') }}</span>
    <span class="flex-1 h-0.5 bg-slate-200 dark:bg-white/10 rounded"></span>
    <span class="flex items-center gap-2 text-slate-400"><span class="w-7 h-7 rounded-full bg-slate-200 dark:bg-white/10 grid place-items-center">3</span>{{ __('সম্পন্ন') }}</span>
</div>

<form method="POST" action="{{ route('checkout.place') }}" enctype="multipart/form-data" x-data="checkoutPage({{ Js::from($opts) }})"
      @submit="submitting = true" class="grid lg:grid-cols-[1fr_380px] gap-5 items-start pb-28 lg:pb-0">
    @csrf
    <input type="hidden" name="mode" value="{{ $mode }}">
    <input type="hidden" name="client_key" value="{{ old('client_key', $clientKey) }}">
    <template x-for="l in lines" :key="l.id"><input type="hidden" :name="'items[' + l.id + ']'" :value="l.qty"></template>

    <div class="space-y-5 min-w-0">
        @if ($errors->any())
            <div class="alert alert-error"><x-icon name="circle-alert" class="w-5 h-5 shrink-0" /><div>@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>
        @endif

        {{-- ১. প্রোডাক্ট --}}
        <section class="card p-0! overflow-hidden">
            <div class="flex items-center gap-3 px-5 py-4 border-b border-slate-100 dark:border-white/[.06]">
                <img src="{{ asset('images/3d/shopping_cart.webp') }}" alt="" class="w-9 h-9" loading="lazy">
                <div class="flex-1"><h2 class="card-title">{{ __('১. আপনার প্রোডাক্ট') }}</h2><p class="card-sub">{{ __('এখানেই পরিমাণ বাড়ানো-কমানো যাবে') }}</p></div>
                <span class="badge bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-200"><span x-text="count"></span>&nbsp;{{ __('টি') }}</span>
            </div>
            <div class="divide-y divide-slate-100 dark:divide-white/[.06]">
                <template x-for="l in lines" :key="l.id">
                    <div class="flex items-center gap-3 sm:gap-4 px-4 sm:px-5 py-4" x-show="l.qty > 0" x-transition>
                        <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-slate-50 dark:bg-white/5 overflow-hidden grid place-items-center shrink-0">
                            <template x-if="l.image"><img :src="l.image" :alt="l.name" class="w-full h-full object-cover" loading="lazy"></template>
                            <template x-if="!l.image"><img src="{{ asset('images/3d/package.webp') }}" alt="" class="w-10 h-10"></template>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="font-bold text-slate-900 dark:text-white truncate" x-text="l.name"></div>
                            <div class="text-sm mt-0.5"><span class="font-semibold text-brand-600 dark:text-brand-300" x-text="money(l.price)"></span> <span class="text-slate-400">/ <span x-text="l.unit"></span></span>
                                <template x-if="l.compare && l.compare > l.price"><s class="ml-1 text-xs text-slate-400" x-text="money(l.compare)"></s></template></div>
                            <div class="text-[11px] text-slate-500 mt-0.5">{{ __('স্টকে') }} <span x-text="l.stock"></span> <span x-show="l.moq > 1">· {{ __('সর্বনিম্ন') }} <span x-text="l.moq"></span></span></div>
                        </div>
                        <div class="flex flex-col items-end gap-2">
                            <div class="inline-flex items-center rounded-xl border border-slate-200 dark:border-white/10 overflow-hidden">
                                <button type="button" class="w-9 h-9 grid place-items-center hover:bg-slate-50 dark:hover:bg-white/5 disabled:opacity-40" @click="dec(l)" :disabled="l.qty - l.step < l.moq" aria-label="-"><x-icon name="minus" class="w-4 h-4" /></button>
                                <input type="number" inputmode="numeric" class="w-12 h-9 text-center text-sm font-bold bg-transparent outline-none [appearance:textfield]" x-model.number="l.qty" @change="fix(l)">
                                <button type="button" class="w-9 h-9 grid place-items-center hover:bg-slate-50 dark:hover:bg-white/5 disabled:opacity-40" @click="inc(l)" :disabled="l.qty + l.step > l.stock" aria-label="+"><x-icon name="plus" class="w-4 h-4" /></button>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="font-extrabold text-slate-900 dark:text-white" x-text="money(l.price * l.qty)"></span>
                                <button type="button" class="text-slate-400 hover:text-rose-600" x-show="active.length > 1" @click="remove(l)" title="{{ __('মুছুন') }}"><x-icon name="trash-2" class="w-4 h-4" /></button>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </section>

        {{-- ২. আপনার তথ্য --}}
        <section class="card space-y-4">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/3d/bust_in_silhouette.webp') }}" alt="" class="w-9 h-9" loading="lazy">
                <div><h2 class="card-title">{{ __('২. আপনার তথ্য ও ডেলিভারি ঠিকানা') }}</h2><p class="card-sub">{{ __('প্রোফাইল থেকে বসানো আছে, দরকার হলে বদলান') }}</p></div>
            </div>
            <div class="grid sm:grid-cols-2 gap-3">
                <div><label class="label">{{ __('আপনার নাম *') }}</label><input name="customer_name" value="{{ old('customer_name', $user->name) }}" class="input" required maxlength="120"></div>
                @if ($user->isCustomer())
                    <input type="hidden" name="business_name" value="{{ $user->profile?->business_name ?: $user->name }}">
                @else
                <div><label class="label">{{ __('দোকানের নাম *') }}</label><input name="business_name" value="{{ old('business_name', $user->profile?->business_name) }}" class="input" required maxlength="150"></div>
                @endif
                <div><label class="label">{{ __('মোবাইল *') }}</label><input name="contact_phone" value="{{ old('contact_phone', $user->phone) }}" class="input" required inputmode="tel" pattern="01[3-9][0-9]{8}"></div>
                <div><label class="label">{{ __('বিকল্প মোবাইল') }}</label><input name="alt_phone" value="{{ old('alt_phone', $user->profile?->alt_phone) }}" class="input" inputmode="tel" pattern="01[3-9][0-9]{8}" placeholder="01XXXXXXXXX"></div>
            </div>
            {{-- v6.1 পূর্ণ ডেলিভারি ঠিকানা: বিভাগ → জেলা → উপজেলা, এলাকা/পাড়া, বাসা নং, ঠিকানার নোট (প্রোফাইল থেকে বসানো) --}}
            @php $pu = $user->profile?->upazila; @endphp
            <div class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white pt-1"><x-icon name="map-pin" class="w-4 h-4 text-rose-500" /> {{ __('ডেলিভারি ঠিকানা') }}</div>
            <div x-data="locationPicker({ division: '{{ old('division_id', $pu?->district?->division_id) }}', district: '{{ old('district_id', $pu?->district_id) }}', upazila: '{{ old('upazila_id', $pu?->id) }}' })" class="grid sm:grid-cols-3 gap-3">
                <div>
                    <label class="label">{{ __('বিভাগ *') }}</label>
                    <select name="division_id" x-model="division" @change="loadDistricts()" class="input" required>
                        <option value="">{{ __('বাছাই করুন') }}</option>
                        @foreach ($divisions as $d)<option value="{{ $d->id }}">{{ $d->label }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="label">{{ __('জেলা *') }}</label>
                    <select name="district_id" x-model="district" @change="loadUpazilas()" class="input" required>
                        <option value="">{{ __('বাছাই করুন') }}</option>
                        <template x-for="d in districts" :key="d.id"><option :value="d.id" x-text="d.label" :selected="d.id == district"></option></template>
                    </select>
                    @error('district_id')<div class="err">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="label">{{ __('উপজেলা / থানা *') }}</label>
                    <select name="upazila_id" x-model="upazila" class="input" required>
                        <option value="">{{ __('বাছাই করুন') }}</option>
                        <template x-for="u in upazilas" :key="u.id"><option :value="u.id" x-text="u.label" :selected="u.id == upazila"></option></template>
                    </select>
                    @error('upazila_id')<div class="err">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="grid sm:grid-cols-2 gap-3">
                <div><label class="label">{{ __('এলাকা / পাড়া / গ্রাম, রোড *') }}</label><input name="address" value="{{ old('address', $user->profile?->address) }}" class="input" required maxlength="255" placeholder="{{ __('যেমন: পূর্ব পাড়া, কলেজ রোড') }}">@error('address')<div class="err">{{ $message }}</div>@enderror</div>
                <div><label class="label">{{ __('বাসা / দোকান / হোল্ডিং নম্বর') }}</label><input name="house_no" value="{{ old('house_no') }}" class="input" maxlength="120" placeholder="{{ __('যেমন: বাসা ১২, ২য় তলা') }}"></div>
                <div class="sm:col-span-2"><label class="label">{{ __('ঠিকানার নোট (চেনার চিহ্ন)') }}</label><input name="address_note" value="{{ old('address_note') }}" class="input" maxlength="255" placeholder="{{ __('যেমন: মসজিদের পাশে, নীল গেট') }}"></div>
                <div class="sm:col-span-2"><label class="label">{{ __('অর্ডার নোট (ঐচ্ছিক)') }}</label><textarea name="note" rows="2" class="input" maxlength="500" placeholder="{{ __('যেমন: বিকেলে ডেলিভারি দিন') }}">{{ old('note') }}</textarea></div>
            </div>
            <div class="flex flex-wrap gap-2 text-xs">
                <span class="badge bg-slate-100 text-slate-600 dark:bg-white/5 dark:text-slate-300"><x-icon name="store" class="w-3.5 h-3.5" /> {{ $user->profile?->shop?->name }}</span>
            </div>
        </section>

        {{-- ৩. পেমেন্ট মেথড --}}
        @php
            $methods = array_filter([
                $f('sk.pay_wallet') ? ['wallet', 'purse', __('মেইন ব্যালেন্স'), __('ব্যালেন্স:') . ' ৳' . number_format((float) $user->wallet_balance, 2), $cashAllowed] : null,
                $rewardPay ? ['reward', 'wrapped_gift', __('রিওয়ার্ড ব্যালেন্স'), __('ব্যালেন্স:') . ' ৳' . number_format((float) $user->reward_balance, 2), $cashAllowed && (float) $user->reward_balance > 0] : null,
                $f('sk.pay_gateway') && $gateways ? ['gateway', 'credit_card', __('অনলাইন পেমেন্ট'), __('বিকাশ / নগদ / কার্ড — সাথে সাথে'), $cashAllowed] : null,
                $f('sk.pay_manual') && $mobileMethods->isNotEmpty() ? ['manual_mobile', 'mobile_phone', __('বিকাশ / নগদ / রকেট'), __('সেন্ড মানি করে TrxID দিন'), $cashAllowed] : null,
                $f('sk.pay_manual') && $bankMethods->isNotEmpty() ? ['manual_bank', 'bank', __('ব্যাংক / কার্ড'), __('ট্রান্সফার করে রসিদ দিন'), $cashAllowed] : null,
                $f('sk.pay_credit') ? ['credit', 'spiral_calendar', __('ক্রেডিট ব্যালেন্স (কিস্তিতে)'), $eligibility['ok'] ? __('ব্যবহারযোগ্য:') . ' ৳' . number_format((float) $account->available(), 0) : __('এখন বন্ধ'), $eligibility['ok']] : null,
            ]);
        @endphp
        <section class="card space-y-4" x-data="{ pick: '{{ old('payment_type') === 'manual' ? (optional($manualMethods->firstWhere('id', (int) old('payment_method_id')))->kind === 'bank' ? 'manual_bank' : 'manual_mobile') : old('payment_type') }}' }"
                 x-init="$watch('pick', v => { type = v.startsWith('manual') ? 'manual' : v; if (!v.startsWith('manual')) method = ''; })">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/3d/money_bag.webp') }}" alt="" class="w-9 h-9" loading="lazy">
                <div><h2 class="card-title">{{ __('৩. পেমেন্ট মেথড') }}</h2><p class="card-sub">{{ __('কীভাবে টাকা দেবেন বাছাই করুন') }}</p></div>
            </div>
            <input type="hidden" name="payment_type" :value="type">
            @if ($f('sk.pay_credit') && ! $eligibility['ok'])
                <div class="alert alert-warn text-sm"><x-icon name="info" class="w-5 h-5 shrink-0" /><div>{{ __('ক্রেডিটে কেনা যাবে না:') }} {{ $eligibility['reason'] }} @feature('sk.credit')<a href="{{ route('credit.index') }}" class="link-more">{{ __('ক্রেডিট অ্যাকাউন্ট') }} →</a>@endfeature</div></div>
            @endif
            @if (count($balances) > 1)
                {{-- v6.0: তিনটা ব্যালেন্স — চাপলে সেটা দিয়েই পেমেন্ট বাছাই হয় --}}
                <div class="grid grid-cols-3 gap-2">
                    @foreach ($balances as [$bk, $bl, $bv, $bg])
                        <button type="button" @click="if (!$el.disabled) pick = '{{ $bk }}'" @disabled(! collect($methods)->first(fn ($m) => $m[0] === $bk && $m[4]))
                                class="rounded-2xl p-2.5 sm:p-3 text-left text-white bg-linear-to-br {{ $bg }} shadow-md disabled:opacity-60 transition"
                                :class="pick === '{{ $bk }}' ? 'ring-4 ring-offset-2 ring-brand-300 dark:ring-offset-slate-900' : ''">
                            <div class="text-[10px] sm:text-xs opacity-90 leading-tight">{{ $bl }}</div>
                            <div class="font-extrabold text-sm sm:text-lg tracking-tight">৳{{ number_format($bv, 0) }}</div>
                        </button>
                    @endforeach
                </div>
                <p class="text-xs text-slate-500 -mt-1">{{ __('যে ব্যালেন্স দিয়ে কিনবেন, টাকা সেখান থেকেই কাটা হবে। ক্রেডিট ব্যালেন্স দিয়ে কিনলে যত টাকার কেনাকাটা, ঠিক ততটাই কিস্তিতে রূপান্তর হবে।') }}</p>
            @endif
            <div class="grid grid-cols-2 xl:grid-cols-3 gap-3">
                @foreach ($methods as [$value, $icon, $label, $sub, $enabled])
                    <label class="relative rounded-2xl border-2 p-3.5 sm:p-4 transition {{ $enabled ? 'cursor-pointer hover:border-brand-300 hover:-translate-y-0.5' : 'opacity-50 cursor-not-allowed' }}"
                           :class="pick === '{{ $value }}' ? 'border-brand-500 bg-brand-50/70 shadow-lg shadow-brand-500/10 dark:bg-brand-500/10' : 'border-slate-200 dark:border-white/10'">
                        <input type="radio" value="{{ $value }}" x-model="pick" class="sr-only" @disabled(! $enabled)>
                        <span class="absolute top-3 right-3 w-5 h-5 rounded-full border-2 grid place-items-center transition" :class="pick === '{{ $value }}' ? 'border-brand-600 bg-brand-600' : 'border-slate-300 dark:border-white/20'"><x-icon name="check" class="w-3 h-3 text-white" /></span>
                        <img src="{{ asset('images/3d/' . $icon . '.webp') }}" alt="" class="w-11 h-11 drop-shadow" loading="lazy">
                        <div class="mt-2 font-bold text-sm text-slate-900 dark:text-white leading-snug">{{ $label }}</div>
                        <div class="text-[11px] text-slate-500 mt-0.5 leading-snug">{{ $sub }}</div>
                    </label>
                @endforeach
            </div>
            @if ($rewardPay)
                <div x-show="pick === 'reward' && total > {{ (float) $user->reward_balance }}" x-cloak class="alert alert-warn text-sm"><x-icon name="info" class="w-5 h-5 shrink-0" /><div>{{ __('রিওয়ার্ড ব্যালেন্সে যথেষ্ট টাকা নেই। অন্য ব্যালেন্স বাছাই করুন বা পরিমাণ কমান।') }}</div></div>
            @endif
            <div x-show="pick === 'credit'" x-cloak class="rounded-xl bg-amber-50 dark:bg-amber-500/10 text-amber-900 dark:text-amber-200 text-xs px-3 py-2">{{ __('এই কেনাকাটার টাকা আপনার ক্রেডিট ব্যালেন্স থেকে কাটবে এবং পুরোটাই কিস্তিতে রূপান্তর হবে। নিচে মেয়াদ/দৈনিক কিস্তি বাছাই করুন।') }}</div>
            @unless ($cashAllowed)<div class="alert alert-warn">{{ __('অনুমোদনের আগে অর্ডার করা যাবে না।') }}</div>@endunless

            {{-- অনলাইন: কোন গেটওয়ে --}}
            <div x-show="pick === 'gateway'" x-cloak x-transition class="rounded-2xl bg-slate-50 dark:bg-white/[.03] p-4 space-y-3">
                <div class="text-sm font-semibold">{{ __('কোন মাধ্যমে পেমেন্ট করবেন?') }}</div>
                <div class="grid sm:grid-cols-2 gap-2">
                    @foreach ($gateways as $gk => $gl)
                        <label class="flex items-center gap-3 rounded-xl border-2 px-3 py-2.5 cursor-pointer bg-white dark:bg-slate-900" :class="gateway === '{{ $gk }}' ? 'border-brand-500' : 'border-transparent'">
                            <input type="radio" name="online_gateway" value="{{ $gk }}" x-model="gateway" class="check">
                            <img src="{{ \App\Services\PaymentService::gatewayLogo($gk) }}" alt="" class="h-7 w-10 object-contain">
                            <span class="text-sm font-semibold">{{ __($gl) }}@if ($fn = \App\Support\GatewayCatalog::feeNote($gk))<span class="block text-[11px] font-normal text-slate-500">{{ $fn }}</span>@endif</span>
                        </label>
                    @endforeach
                </div>
                <p class="text-xs text-slate-500">{{ __('“অর্ডার করুন” চাপলে পেমেন্ট পেজ খুলবে। :min মিনিটের মধ্যে পেমেন্ট না হলে অর্ডার নিজে থেকে বাতিল হবে।', ['min' => \App\Models\Setting::get('online_order_expiry_minutes', 30)]) }}</p>
            </div>

            {{-- ম্যানুয়াল (মোবাইল ব্যাংকিং / ব্যাংক) --}}
            <template x-if="pick === 'manual_mobile' || pick === 'manual_bank'">
                <div class="rounded-2xl bg-slate-50 dark:bg-white/[.03] p-4 space-y-4" x-transition>
                    <div class="text-sm font-semibold">{{ __('কোন অ্যাকাউন্টে টাকা পাঠাবেন?') }}</div>
                    <div class="grid sm:grid-cols-2 gap-3">
                        @foreach ($manualMethods as $m)
                            <label x-show="pick === 'manual_{{ $m->kind }}'" class="relative flex gap-3 rounded-2xl border-2 p-3 cursor-pointer bg-white dark:bg-slate-900 transition"
                                   :class="method == '{{ $m->id }}' ? 'border-brand-500 shadow-md' : 'border-transparent'">
                                <input type="radio" name="payment_method_id" value="{{ $m->id }}" x-model="method" class="sr-only">
                                <span class="w-12 h-12 rounded-xl grid place-items-center shrink-0 overflow-hidden" style="background: {{ $m->color() }}14">
                                    @if ($m->logoUrl())<img src="{{ $m->logoUrl() }}" alt="" class="w-9 h-9 object-contain">@else<img src="{{ asset('images/3d/' . ($m->kind === 'bank' ? 'bank' : 'mobile_phone') . '.webp') }}" alt="" class="w-8 h-8">@endif
                                </span>
                                <span class="min-w-0">
                                    <span class="block font-bold text-sm text-slate-900 dark:text-white">{{ $m->name }}</span>
                                    <span class="block text-xs text-slate-500">{{ __($m->providerLabel()) }}@if ($m->account_type) · {{ __(['personal' => 'পার্সোনাল', 'agent' => 'এজেন্ট', 'merchant' => 'মার্চেন্ট'][$m->account_type] ?? $m->account_type) }}@endif</span>
                                    <span class="block font-mono font-bold text-[15px] mt-0.5" style="color: {{ $m->color() }}">{{ $m->account_number }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @foreach ($manualMethods as $m)
                        <div x-show="method == '{{ $m->id }}'" x-cloak class="rounded-xl border border-dashed border-brand-300 bg-white dark:bg-slate-900 p-4 text-sm space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-bold">{{ $m->name }}:</span>
                                <span class="font-mono font-extrabold text-lg" style="color: {{ $m->color() }}">{{ $m->account_number }}</span>
                                <button type="button" class="btn btn-sm" x-data="{ c: false }" @click="navigator.clipboard?.writeText('{{ $m->account_number }}'); c = true; setTimeout(() => c = false, 1500)"><x-icon name="copy" class="w-3.5 h-3.5" /><span x-text="c ? {{ Js::from(__('কপি হয়েছে')) }} : {{ Js::from(__('কপি')) }}"></span></button>
                            </div>
                            @if ($m->account_name)<div>{{ __('অ্যাকাউন্টের নাম:') }} <b>{{ $m->account_name }}</b></div>@endif
                            @if ($m->bank_name)<div>{{ __('ব্যাংক:') }} <b>{{ $m->bank_name }}</b>@if ($m->branch), {{ $m->branch }}@endif @if ($m->routing_no) · {{ __('রাউটিং:') }} {{ $m->routing_no }}@endif</div>@endif
                            @if ($m->instructions)<div class="whitespace-pre-line text-slate-600 dark:text-slate-300">{{ $m->instructions }}</div>@endif
                            @if ($m->imageUrl())<img src="{{ $m->imageUrl() }}" alt="" class="max-h-56 rounded-lg border" loading="lazy">@endif
                            <div class="font-semibold text-brand-700 dark:text-brand-300">{{ __('পাঠাতে হবে:') }} <span x-text="money(total)"></span></div>
                        </div>
                    @endforeach
                    <div class="grid sm:grid-cols-2 gap-3" x-show="method">
                        <div><label class="label">{{ __('ট্রানজ্যাকশন আইডি (TrxID) *') }}</label><input name="trx_id" value="{{ old('trx_id') }}" class="input font-mono uppercase" maxlength="40" placeholder="8N7A6D5C4B" :required="!!method"></div>
                        <div><label class="label">{{ __('যে নম্বর/অ্যাকাউন্ট থেকে পাঠিয়েছেন') }}</label><input name="sender_number" value="{{ old('sender_number') }}" class="input" maxlength="40" placeholder="01XXXXXXXXX"></div>
                        <div class="sm:col-span-2" x-data="filePreview()">
                            <label class="label">{{ __('স্ক্রিনশট / রসিদ (ছবি বা PDF)') }}</label>
                            <label class="flex items-center gap-3 rounded-xl border-2 border-dashed border-slate-300 dark:border-white/15 bg-white dark:bg-slate-900 px-4 py-3 cursor-pointer hover:border-brand-400">
                                <img src="{{ asset('images/3d/receipt.webp') }}" alt="" class="w-8 h-8">
                                <span class="text-sm text-slate-500" x-text="name || {{ Js::from(__('ফাইল বাছাই করুন (সর্বোচ্চ ৫ MB)')) }}"></span>
                                <input type="file" name="proof" accept="image/*,application/pdf" class="sr-only" @change="pick">
                            </label>
                            <img :src="url" x-show="url" class="mt-2 max-h-40 rounded-lg border" alt="">
                        </div>
                    </div>
                    <p class="text-xs text-slate-500">{{ __('টাকা পাঠানোর পর TrxID দিয়ে অর্ডার করুন। অফিস যাচাই করলেই অর্ডার কনফার্ম হবে ও SMS পাবেন।') }}</p>
                </div>
            </template>
        </section>

        {{-- ক্রেডিট অংশ --}}
        <div x-show="type === 'credit'" x-cloak class="space-y-5">
            @if ($tenorMode)
            {{-- v5.0: লোনের মেয়াদ — প্রতিটির আলাদা চার্জ %, মেয়াদের আগে শোধ করলে রিওয়ার্ড --}}
            <section class="card space-y-3">
                <h2 class="card-title flex items-center gap-2"><img src="{{ asset('images/3d/tear-off_calendar.webp') }}" alt="" class="w-7 h-7">{{ __('৪. লোনের মেয়াদ বেছে নিন') }}</h2>
                <div class="grid sm:grid-cols-3 gap-3">
                    @foreach ($tenors as $t)
                        <label class="relative rounded-2xl border-2 p-4 cursor-pointer transition" :class="String(tenor) === '{{ $t['days'] }}' ? 'border-brand-500 bg-brand-50 dark:bg-brand-500/10 shadow-lg shadow-brand-500/10' : 'border-slate-200 dark:border-white/10 hover:border-brand-300'">
                            <input type="radio" name="tenor_days" value="{{ $t['days'] }}" x-model="tenor" class="sr-only">
                            <div class="text-2xl font-extrabold">{{ __(':d দিন', ['d' => $t['days']]) }}</div>
                            <div class="text-xs text-slate-500">{{ __('চার্জ') }} {{ rtrim(rtrim(number_format($t['percent'], 2), '0'), '.') }}%</div>
                            <div class="mt-2 text-sm">{{ __('প্রতিদিন') }} <b x-text="money(tenorDaily({{ Js::from($t) }}))"></b></div>
                            <div class="text-xs text-slate-500">{{ __('মোট') }} <span x-text="money(creditAmount + tenorCharge({{ Js::from($t) }}))"></span></div>
                            @if ($t['reward'] > 0)<div class="mt-2 inline-flex items-center gap-1 rounded-full bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-200 px-2 py-0.5 text-[11px] font-semibold"><x-icon name="gift" class="w-3 h-3" /> {{ __('আগে শোধে রিওয়ার্ড') }} <span x-text="money(tenorReward({{ Js::from($t) }}))"></span></div>@endif
                        </label>
                    @endforeach
                </div>
                <div class="alert alert-info" x-show="tenorObj">
                    <x-icon name="info" class="w-5 h-5 shrink-0" />
                    <div>
                        {{ __('মোট পরিশোধ') }} <b x-text="money(payable)"></b>
                        <span x-show="charge > 0">({{ __('চার্জ') }} <b x-text="money(charge)"></b> {{ __('সহ') }})</span> ·
                        <b x-text="installments"></b> {{ __('টি কিস্তি') }} · {{ __('প্রতিদিন') }} <b x-text="money(dailyEff)"></b>
                        <span x-show="last != dailyEff">, {{ __('শেষ কিস্তি') }} <b x-text="money(last)"></b></span>
                        <div class="mt-1">{{ __('কিস্তি শুরু হবে ডেলিভারি কমপ্লিট হওয়ার পরদিন থেকে।') }}</div>
                        <div x-show="down > 0" class="mt-1">{{ __('অগ্রিম (ডাউন-পেমেন্ট) ওয়ালেট থেকে কাটবে:') }} <b x-text="money(down)"></b></div>
                    </div>
                </div>
            </section>
            @else
            <section class="card space-y-3">
                <h2 class="card-title flex items-center gap-2"><img src="{{ asset('images/3d/tear-off_calendar.webp') }}" alt="" class="w-7 h-7">{{ __('৪. দৈনিক কিস্তির পরিমাণ') }}</h2>
                <div class="flex flex-wrap gap-2">
                    @foreach ($presets as $p)
                        <button type="button" class="btn" :class="daily == '{{ $p }}' && 'border-brand-500! bg-brand-50! text-brand-700! dark:bg-brand-500/15! dark:text-brand-200!'" @click="daily = '{{ $p }}'">৳{{ $p }}</button>
                    @endforeach
                </div>
                <div>
                    <label class="label">{{ __('অথবা নিজে লিখুন (:min – :max টাকা)', ['min' => $minDaily, 'max' => $maxDaily]) }}</label>
                    <input type="number" name="daily_amount" x-model="daily" min="{{ $minDaily }}" max="{{ $maxDaily }}" step="1" class="input sm:w-48" :required="type === 'credit'">
                </div>
                <div class="alert alert-info" x-show="installments > 0">
                    <x-icon name="info" class="w-5 h-5 shrink-0" />
                    <div>
                        {{ __('মোট পরিশোধ') }} <b x-text="money(payable)"></b>
                        <span x-show="charge > 0">({{ __('সার্ভিস চার্জ') }} <b x-text="money(charge)"></b> {{ __('সহ') }})</span> ·
                        <b x-text="installments"></b> {{ __('টি কিস্তি') }} · {{ __('প্রতিদিন') }} <b x-text="'৳' + daily"></b>
                        <span x-show="last != daily">, {{ __('শেষ কিস্তি') }} <b x-text="'৳' + last"></b></span>
                        <div x-show="down > 0" class="mt-1">{{ __('অগ্রিম (ডাউন-পেমেন্ট) ওয়ালেট থেকে কাটবে:') }} <b x-text="money(down)"></b></div>
                    </div>
                </div>
            </section>
            @endif

            {{-- v6.1 সেলফি: ফোনে সরাসরি সামনের ক্যামেরা খোলে (HTTPS না থাকলেও চলে); ল্যাপটপে ওয়েবক্যাম; চাইলে গ্যালারি থেকে ছবি --}}
            <section class="card space-y-3" x-data="cameraCapture()">
                <h2 class="card-title flex items-center gap-2"><img src="{{ asset('images/3d/bust_in_silhouette.webp') }}" alt="" class="w-7 h-7">{{ __('৫. আপনার ছবি (সেলফি)') }}</h2>
                <input type="hidden" name="photo_data" x-ref="input">
                <div x-show="!photo" class="space-y-3">
                    <video x-ref="video" x-show="stream" playsinline muted autoplay class="w-full max-w-sm rounded-xl bg-black"></video>
                    <div class="grid sm:grid-cols-2 gap-2" x-show="!stream">
                        <label class="btn-primary justify-center cursor-pointer py-3!"><x-icon name="camera" class="w-5 h-5" /> {{ __('ফোনের ক্যামেরায় সেলফি তুলুন') }}
                            <input type="file" accept="image/*" capture="user" class="sr-only" @change="fromFile($event)"></label>
                        <button type="button" class="btn justify-center py-3!" @click="start()"><x-icon name="video" class="w-5 h-5" /> {{ __('ওয়েবক্যাম / লাইভ ক্যামেরা') }}</button>
                    </div>
                    <button type="button" class="btn-primary" @click="snap()" x-show="stream"><x-icon name="camera" class="w-4 h-4" /> {{ __('ছবি তুলুন') }}</button>
                    <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-600 dark:text-brand-300 cursor-pointer" x-show="!stream"><x-icon name="image" class="w-4 h-4" /> {{ __('অথবা গ্যালারি থেকে ছবি দিন') }}
                        <input type="file" accept="image/*" class="sr-only" @change="fromFile($event)"></label>
                </div>
                <div x-show="photo" class="space-y-2">
                    <img :src="photo" class="w-full max-w-xs rounded-xl border" alt="">
                    <button type="button" class="btn btn-sm" @click="retake()"><x-icon name="rotate-ccw" class="w-4 h-4" /> {{ __('আবার তুলুন') }}</button>
                </div>
                <div class="err" x-show="error" x-text="error"></div>
                @error('photo_data')<div class="err">{{ $message }}</div>@enderror
            </section>

            {{-- v6.1 সিগনেচার: স্ক্রিনে আঙুল/মাউস দিয়ে, অথবা কাগজে সাইন করে তার ছবি আপলোড --}}
            <section class="card space-y-3" x-data="signatureBox()">
                <h2 class="card-title flex items-center gap-2"><img src="{{ asset('images/3d/memo.webp') }}" alt="" class="w-7 h-7">{{ __('৬. সিগনেচার') }}</h2>
                <input type="hidden" name="signature_data" x-ref="input">
                <div class="seg w-full sm:w-auto">
                    <button type="button" :class="mode === 'draw' && 'on'" @click="setMode('draw')" class="flex-1">{{ __('স্ক্রিনে সাইন') }}</button>
                    <button type="button" :class="mode === 'upload' && 'on'" @click="setMode('upload')" class="flex-1">{{ __('সাইনের ছবি আপলোড') }}</button>
                </div>
                <div x-show="mode === 'draw'" class="space-y-2">
                    <canvas x-ref="canvas" class="w-full h-44 border-2 border-dashed border-slate-300 rounded-xl bg-white touch-none"></canvas>
                    <button type="button" class="btn btn-sm" @click="clear()">{{ __('মুছে আবার দিন') }}</button>
                </div>
                <div x-show="mode === 'upload'" x-cloak class="space-y-2">
                    <p class="text-xs text-slate-500">{{ __('সাদা কাগজে কালো/নীল কলমে সাইন করে ছবি তুলুন বা গ্যালারি থেকে দিন। ছবি অটো পরিষ্কার করে বসবে।') }}</p>
                    <label class="btn justify-center cursor-pointer w-full sm:w-auto"><x-icon name="upload" class="w-4 h-4" /> {{ __('সাইনের ছবি বাছাই করুন') }}
                        <input type="file" accept="image/*" class="sr-only" @change="fromFile($event)"></label>
                    <img x-show="preview" :src="preview" class="h-28 rounded-xl border bg-white p-2" alt="">
                </div>
                <div class="err" x-show="error" x-text="error"></div>
                @error('signature_data')<div class="err">{{ $message }}</div>@enderror
            </section>

            <section class="card space-y-3">
                <h2 class="card-title flex items-center gap-2"><img src="{{ asset('images/3d/scroll.webp') }}" alt="" class="w-7 h-7">{{ __('৭. শর্তাবলী') }}</h2>
                <div class="text-sm text-slate-700 dark:text-slate-300 whitespace-pre-line bg-slate-50 dark:bg-white/[.03] rounded-xl p-3 max-h-48 overflow-y-auto">{{ $terms }}</div>
                <label class="flex items-start gap-2 text-sm">
                    <input type="checkbox" name="terms" value="1" class="check mt-1" @checked(old('terms'))>
                    <span>{{ \App\Support\Agreement::get('agr_checkout_text') }} <a href="{{ route('terms') }}" target="_blank" class="link-more">{{ __('পূর্ণ শর্তাবলী') }}</a></span>
                </label>
            </section>
        </div>
    </div>

    {{-- ===== অর্ডার সারাংশ ===== --}}
    <aside class="lg:sticky lg:top-24 space-y-4">
        <div class="card p-0! overflow-hidden">
            <div class="relative px-5 py-4 text-white bg-linear-to-r from-[#3a55f5] via-[#5a4bf1] to-[#8a3ef0]">
                <div class="text-xs text-white/75">{{ __('অর্ডার সারাংশ') }}</div>
                <div class="text-3xl font-extrabold tracking-tight mt-1" x-text="money(type === 'credit' ? payable : total)"></div>
                <div class="text-xs text-white/75 mt-0.5"><span x-text="count"></span> {{ __('টি পণ্য') }}</div>
                <img src="{{ asset('images/3d/shopping_bags.webp') }}" alt="" class="absolute right-4 top-3 w-14 h-14 drop-shadow-lg">
            </div>
            <div class="p-5 space-y-3 text-sm">
                <template x-for="l in active" :key="'s' + l.id">
                    <div class="flex justify-between gap-3"><span class="text-slate-600 dark:text-slate-300 truncate"><span x-text="l.name"></span> × <span x-text="l.qty"></span></span><span class="font-semibold whitespace-nowrap" x-text="money(l.price * l.qty)"></span></div>
                </template>
                <div class="border-t border-dashed border-slate-200 dark:border-white/10 pt-3 space-y-2">
                    <div class="flex justify-between"><span class="text-slate-500">{{ __('সাবটোটাল') }}</span><span class="font-semibold" x-text="money(subtotal)"></span></div>
                    <div class="flex justify-between text-emerald-600" x-show="saving > 0"><span>{{ __('আপনার সাশ্রয়') }}</span><span x-text="money(saving)"></span></div>
                    <div class="flex justify-between text-emerald-600" x-show="discount > 0"><span>{{ __('কুপন ছাড়') }} (<span x-text="coupon?.code"></span>)</span><span x-text="'− ' + money(discount)"></span></div>
                    <div class="flex justify-between" x-show="type === 'credit' && down > 0"><span class="text-slate-500">{{ __('ডাউন-পেমেন্ট (ওয়ালেট)') }}</span><span x-text="money(down)"></span></div>
                    <div class="flex justify-between" x-show="cashCharge > 0"><span class="text-slate-500">{{ __('সার্ভিস চার্জ') }}</span><span x-text="money(cashCharge)"></span></div>
                    <div class="flex justify-between" x-show="charge > 0"><span class="text-slate-500">{{ __('সার্ভিস চার্জ (কিস্তি)') }}</span><span x-text="money(charge)"></span></div>
                    <div class="flex justify-between"><span class="text-slate-500">{{ __('ডেলিভারি চার্জ') }}</span><span x-show="delivery > 0" x-text="money(delivery)"></span><span x-show="delivery <= 0" class="text-emerald-600 font-semibold">{{ __('ফ্রি') }}</span></div>
                    <div class="flex justify-between text-xs"><span class="text-slate-500 flex items-center gap-1"><x-icon name="truck" class="w-3.5 h-3.5" /> {{ __('সম্ভাব্য ডেলিভারি') }}</span><span class="font-semibold"><span x-text="dateLabel"></span> (<span x-text="days"></span> {{ __('দিন') }})</span></div>
                    <div class="flex justify-between text-xs text-violet-600 dark:text-violet-300" x-show="cashback > 0"><span class="flex items-center gap-1"><x-icon name="gift" class="w-3.5 h-3.5" /> {{ __('ক্যাশব্যাক পাবেন (আনুমানিক)') }}</span><span class="font-semibold" x-text="money(cashback)"></span></div>
                    @if ($charges['freeAbove'] > 0)<div class="text-[11px] text-slate-500" x-show="delivery > 0">{{ __(':amount টাকার বেশি কিনলে ডেলিভারি ফ্রি', ['amount' => number_format($charges['freeAbove'])]) }}</div>@endif
                </div>
                <div class="flex justify-between items-end border-t border-slate-200 dark:border-white/10 pt-3">
                    <span class="font-bold">{{ __('মোট') }}</span><span class="text-2xl font-extrabold text-slate-900 dark:text-white" x-text="money(type === 'credit' ? payable : total)"></span>
                </div>

                @if ($couponsEnabled)
                    <div class="rounded-xl bg-slate-50 dark:bg-white/[.03] p-3 space-y-2">
                        <div class="flex items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300"><img src="{{ asset('images/3d/admission_tickets.webp') }}" alt="" class="w-5 h-5"> {{ __('কুপন কোড আছে?') }}</div>
                        <div class="flex gap-2" x-show="!coupon">
                            <input x-model="code" @keydown.enter.prevent="applyCoupon()" class="input uppercase font-mono py-2!" placeholder="WELCOME100" maxlength="30">
                            <button type="button" class="btn-primary py-2! px-3!" @click="applyCoupon()" :disabled="busy || !code"><span x-show="!busy">{{ __('প্রয়োগ') }}</span><span x-show="busy">…</span></button>
                        </div>
                        <div x-show="coupon" class="flex items-center justify-between rounded-lg bg-emerald-50 dark:bg-emerald-500/10 px-3 py-2">
                            <span class="font-mono font-bold text-emerald-700 dark:text-emerald-300" x-text="coupon?.code"></span>
                            <button type="button" class="text-xs text-rose-600 font-semibold" @click="removeCoupon()">{{ __('সরান') }}</button>
                        </div>
                        <input type="hidden" name="coupon_code" :value="coupon ? coupon.code : ''">
                        <div class="text-xs" :class="couponErr ? 'text-rose-600' : 'text-emerald-600'" x-text="couponMsg"></div>
                    </div>
                @endif

                <div class="alert alert-error text-sm" x-show="belowMin" x-cloak><x-icon name="circle-alert" class="w-5 h-5 shrink-0" /><div>{{ __('সর্বনিম্ন অর্ডার') }} <b x-text="money(minOrder)"></b> — {{ __('আরও') }} <b x-text="money(minOrder - net)"></b> {{ __('এর পণ্য যোগ করুন।') }}</div></div>
                <button class="hidden lg:flex btn-primary w-full py-3.5! text-base!" :disabled="!canSubmit">
                    <x-icon name="lock" class="w-4 h-4" />
                    <span x-text="submitting ? {{ Js::from(__('অপেক্ষা করুন...')) }} : (type === 'gateway' ? {{ Js::from(__('পেমেন্ট করে অর্ডার করুন')) }} : (type === 'credit' ? {{ Js::from(__('ক্রেডিটে অর্ডার কনফার্ম করুন')) }} : {{ Js::from(__('অর্ডার সাবমিট করুন')) }}))">{{ __('অর্ডার সাবমিট করুন') }}</span>
                </button>
                <p class="text-xs text-center text-slate-500" x-show="!type">{{ __('পেমেন্ট মেথড বাছাই করুন') }}</p>
                <a href="{{ $mode === 'buy' ? route('catalog') : route('cart.index') }}" class="btn w-full">{{ $mode === 'buy' ? __('← প্রোডাক্টে ফিরুন') : __('← কার্টে ফিরুন') }}</a>
            </div>
        </div>
        <div class="grid grid-cols-3 gap-2 text-center text-[11px] text-slate-500">
            <div class="card p-3!"><img src="{{ asset('images/3d/shield.webp') }}" alt="" class="w-7 h-7 mx-auto"><div class="mt-1">{{ __('নিরাপদ পেমেন্ট') }}</div></div>
            <div class="card p-3!"><img src="{{ asset('images/3d/delivery_truck.webp') }}" alt="" class="w-7 h-7 mx-auto"><div class="mt-1">{{ __('দ্রুত ডেলিভারি') }}</div></div>
            <div class="card p-3!"><img src="{{ asset('images/3d/headphone.webp') }}" alt="" class="w-7 h-7 mx-auto"><div class="mt-1">{{ __('সহায়তা') }}</div></div>
        </div>
    </aside>

    {{-- মোবাইলে নিচে স্টিকি সাবমিট বার --}}
    <div class="m-paybar lg:hidden fixed inset-x-0 bottom-0 z-40 bg-white/95 dark:bg-slate-900/95 backdrop-blur border-t border-slate-200 dark:border-white/10 px-4 pt-3 flex items-center gap-3 shadow-[0_-10px_30px_-12px_rgba(15,23,42,.35)]">
        <div class="flex-1 min-w-0"><div class="text-[11px] text-slate-500 truncate" x-text="!type ? {{ Js::from(__('আগে পেমেন্ট মেথড বাছাই করুন')) }} : {{ Js::from(__('মোট')) }}">{{ __('মোট') }}</div><div class="text-lg font-extrabold" x-text="money(type === 'credit' ? payable : total)"></div></div>
        <button class="btn-primary py-3! px-4! shrink-0" :disabled="!canSubmit"><x-icon name="lock" class="w-4 h-4" />
            <span x-text="submitting ? {{ Js::from(__('অপেক্ষা করুন...')) }} : (type === 'gateway' ? {{ Js::from(__('পেমেন্ট করে অর্ডার')) }} : (type === 'credit' ? {{ Js::from(__('ক্রেডিটে অর্ডার')) }} : {{ Js::from(__('অর্ডার করুন')) }}))">{{ __('অর্ডার করুন') }}</span></button>
    </div>
</form>
@endsection

{{-- ফিল্ড অফিসারের ভিজিট রিপোর্ট ফর্ম (মোবাইলে ব্যবহারের জন্য): GPS, ছবি, চেকলিস্ট, ব্যবসার তথ্য, লিমিট সুপারিশ --}}
@extends('layouts.admin')
@php $p = $fv->shopkeeper->profile; @endphp
@section('title', __('ভিজিট রিপোর্ট'))
@section('subtitle', ($p?->business_name ?? '') . ' · ' . $fv->ref_no)
@section('content')
<form method="POST" action="{{ route('admin.field.verifications.visit.store', $fv) }}" enctype="multipart/form-data" class="grid xl:grid-cols-[1fr_380px] gap-5 items-start"
      x-data="fieldVisit({{ Js::from(['needGps' => \App\Models\Setting::enabled('field_require_gps'), 'limit' => old('recommended_limit', $fv->requested_limit ? (int) $fv->requested_limit : null), 'result' => old('result', 'recommend')]) }})">
    @csrf
    <div class="space-y-5">
        @if ($errors->any())<div class="alert alert-error"><x-icon name="circle-alert" class="w-5 h-5" /><div>@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>@endif
        @if ($fv->return_note)<div class="alert alert-warn"><x-icon name="undo-2" class="w-5 h-5" /> <div><b>{{ __('আবার দেখতে হবে') }}:</b> {{ $fv->return_note }}</div></div>@endif

        @include('field.verifications.partials.nid-kyc')

        {{-- ১. লোকেশন --}}
        <div class="card space-y-3">
            <div class="card-title flex items-center gap-2"><span class="w-7 h-7 rounded-full bg-brand-600 text-white grid place-items-center text-sm">১</span> {{ __('দোকানের লোকেশন (GPS)') }}</div>
            <input type="hidden" name="lat" :value="lat"><input type="hidden" name="lng" :value="lng"><input type="hidden" name="gps_accuracy" :value="acc">
            <div class="flex flex-wrap items-center gap-3">
                <button type="button" class="btn-primary" @click="locate()" :disabled="busy"><x-icon name="map-pin" class="w-4 h-4" /> <span x-text="lat ? {{ Js::from(__('আবার লোকেশন নিন')) }} : {{ Js::from(__('এখনকার লোকেশন নিন')) }}"></span></button>
                <template x-if="lat"><a :href="'https://www.google.com/maps?q=' + lat + ',' + lng" target="_blank" class="text-sm text-emerald-600 font-semibold">✓ <span x-text="lat.toFixed(6) + ', ' + lng.toFixed(6)"></span> <span class="text-slate-500" x-text="'(±' + acc + 'm)'"></span></a></template>
                <span class="text-sm text-rose-600" x-show="err" x-text="err"></span>
            </div>
            <p class="text-xs text-slate-500">{{ __('দোকানের সামনে দাঁড়িয়ে লোকেশন নিন। ফোনের লোকেশন (GPS) চালু রাখুন।') }}</p>
        </div>

        {{-- ২. ছবি --}}
        <div class="card space-y-3">
            <div class="card-title flex items-center gap-2"><span class="w-7 h-7 rounded-full bg-brand-600 text-white grid place-items-center text-sm">২</span> {{ __('ছবি (দোকান, সাইনবোর্ড, মালিক, মালামাল)') }}</div>
            <input type="file" name="photos[]" accept="image/*" capture="environment" multiple class="input" @change="preview($event)">
            <div class="grid grid-cols-3 sm:grid-cols-6 gap-2"><template x-for="u in shots"><img :src="u" class="aspect-square object-cover rounded-xl" alt=""></template></div>
            <p class="text-xs text-slate-500">{{ __('সর্বোচ্চ ৬টি ছবি, প্রতিটি ৩ MB পর্যন্ত।') }}</p>
        </div>

        {{-- ৩. চেকলিস্ট --}}
        <div class="card space-y-3">
            <div class="card-title flex items-center gap-2"><span class="w-7 h-7 rounded-full bg-brand-600 text-white grid place-items-center text-sm">৩</span> {{ __('যাচাই চেকলিস্ট') }}</div>
            <div class="grid sm:grid-cols-2 gap-2">
                @foreach (['shop_exists' => __('দোকান আসলেই আছে ও চালু'), 'owner_present' => __('মালিকের সাথে দেখা হয়েছে'), 'nid_matched' => __('NID কার্ড মিলিয়ে দেখা হয়েছে'), 'trade_license_seen' => __('ট্রেড লাইসেন্স দেখা হয়েছে')] as $k => $label)
                    <label class="flex items-center gap-3 rounded-xl border border-slate-200 dark:border-white/10 p-3 text-sm cursor-pointer has-[:checked]:border-emerald-400 has-[:checked]:bg-emerald-50 dark:has-[:checked]:bg-emerald-500/10">
                        <input type="checkbox" name="{{ $k }}" value="1" class="check" @checked(old($k))> {{ $label }}</label>
                @endforeach
            </div>
        </div>

        {{-- ৪. ব্যবসার তথ্য --}}
        <div class="card grid sm:grid-cols-3 gap-3">
            <div class="sm:col-span-3 card-title flex items-center gap-2"><span class="w-7 h-7 rounded-full bg-brand-600 text-white grid place-items-center text-sm">৪</span> {{ __('ব্যবসার তথ্য') }}</div>
            <div><label class="label">{{ __('ব্যবসার ধরন') }}</label><input name="business_type" value="{{ old('business_type') }}" class="input" maxlength="100" list="biz-types" placeholder="{{ __('মুদি দোকান') }}">
                <datalist id="biz-types">@foreach ([__('মুদি দোকান'), __('ফার্মেসি'), __('কসমেটিকস'), __('স্টেশনারি'), __('হার্ডওয়্যার'), __('চা-স্টল'), __('রেস্টুরেন্ট'), __('পাইকারি')] as $b)<option value="{{ $b }}">@endforeach</datalist></div>
            <div><label class="label">{{ __('দোকানের মালিকানা') }}</label><select name="shop_ownership" class="input"><option value="">—</option><option value="own" @selected(old('shop_ownership') === 'own')>{{ __('নিজের') }}</option><option value="rented" @selected(old('shop_ownership') === 'rented')>{{ __('ভাড়া') }}</option></select></div>
            <div><label class="label">{{ __('কত বছরের ব্যবসা') }}</label><input type="number" name="years_in_business" value="{{ old('years_in_business') }}" min="0" max="100" class="input"></div>
            <div><label class="label">{{ __('মাসিক বিক্রি আনুমানিক (৳)') }}</label><input type="number" name="monthly_sales" value="{{ old('monthly_sales') }}" min="0" class="input"></div>
            <div><label class="label">{{ __('দোকানের মালামালের মূল্য (৳)') }}</label><input type="number" name="stock_value" value="{{ old('stock_value') }}" min="0" class="input"></div>
            <div><label class="label">{{ __('কর্মচারী') }}</label><input type="number" name="employees" value="{{ old('employees') }}" min="0" max="1000" class="input"></div>
            <div class="sm:col-span-3"><label class="label">{{ __('প্রতিবেশী/রেফারেন্সের মতামত') }}</label><input name="neighbor_reference" value="{{ old('neighbor_reference') }}" class="input" maxlength="191" placeholder="{{ __('পাশের দোকানদার কী বললেন') }}"></div>
        </div>
    </div>

    {{-- ৫. সিদ্ধান্ত --}}
    <div class="card space-y-4 xl:sticky xl:top-24">
        <div class="card-title flex items-center gap-2"><span class="w-7 h-7 rounded-full bg-brand-600 text-white grid place-items-center text-sm">৫</span> {{ __('আপনার সুপারিশ') }}</div>
        <div class="grid gap-2">
            @foreach (['recommend' => [__('ক্রেডিট দেওয়া যায়'), 'border-emerald-500 bg-emerald-50 dark:bg-emerald-500/10'], 'not_recommend' => [__('ক্রেডিট দেওয়া ঠিক হবে না'), 'border-rose-500 bg-rose-50 dark:bg-rose-500/10'], 'revisit' => [__('আবার ভিজিট দরকার'), 'border-amber-500 bg-amber-50 dark:bg-amber-500/10']] as $k => [$label, $c])
                <label class="flex items-center gap-3 rounded-xl border-2 p-3 cursor-pointer text-sm font-semibold" :class="result === '{{ $k }}' ? '{{ $c }}' : 'border-slate-200 dark:border-white/10'">
                    <input type="radio" name="result" value="{{ $k }}" x-model="result" class="check"> {{ $label }}</label>
            @endforeach
        </div>
        <div x-show="result === 'recommend'" class="space-y-2">
            <label class="label">{{ __('সুপারিশকৃত ক্রেডিট লিমিট') }}</label>
            <div class="grid grid-cols-2 gap-2">
                @foreach ($limits as $l)
                    <button type="button" class="rounded-xl border-2 py-2.5 font-extrabold" :class="limit == {{ $l }} ? 'border-emerald-500 bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'border-slate-200 dark:border-white/10'" @click="limit = {{ $l }}">৳{{ number_format($l) }}</button>
                @endforeach
            </div>
            <input type="number" name="recommended_limit" x-model.number="limit" min="1" class="input" placeholder="{{ __('অন্য পরিমাণ') }}">
        </div>
        <div><label class="label">{{ __('রেটিং') }}</label>
            <div class="flex gap-1 text-2xl" x-data="{ r: {{ (int) old('rating', 0) }} }"><input type="hidden" name="rating" :value="r || ''">
                <template x-for="i in 5"><button type="button" @click="r = i" :class="i <= r ? 'text-amber-400' : 'text-slate-300'">★</button></template></div></div>
        <div><label class="label">{{ __('মন্তব্য') }}</label><textarea name="notes" rows="3" class="input" maxlength="2000">{{ old('notes') }}</textarea></div>
        <button class="btn-primary w-full py-3!" :disabled="needGps && !lat" ><x-icon name="send" class="w-4 h-4" /> {{ __('রিপোর্ট জমা দিন') }}</button>
        <p class="text-xs text-rose-600" x-show="needGps && !lat">{{ __('জমা দেওয়ার আগে লোকেশন নিন।') }}</p>
    </div>
</form>
<script>
    function fieldVisit(cfg) {
        return {
            needGps: cfg.needGps, limit: cfg.limit, result: cfg.result,
            lat: null, lng: null, acc: null, err: '', busy: false, shots: [],
            locate() {
                if (!navigator.geolocation) { this.err = {{ Js::from(__('এই ফোনে লোকেশন সাপোর্ট নেই।')) }}; return; }
                this.busy = true; this.err = '';
                navigator.geolocation.getCurrentPosition(
                    (p) => { this.lat = p.coords.latitude; this.lng = p.coords.longitude; this.acc = Math.round(p.coords.accuracy); this.busy = false; },
                    () => { this.err = {{ Js::from(__('লোকেশন পাওয়া যায়নি। লোকেশন পারমিশন দিন ও আবার চেষ্টা করুন।')) }}; this.busy = false; },
                    { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 });
            },
            preview(e) { this.shots = Array.from(e.target.files).slice(0, 6).map((f) => URL.createObjectURL(f)); },
        };
    }
</script>
@endsection

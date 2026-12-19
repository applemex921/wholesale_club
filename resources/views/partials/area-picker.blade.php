{{--
| v5.0 এলাকা বাছাই — ব্যানার, ক্যাশব্যাক অফার, কুপন, নোটিশ ও প্রোডাক্ট ফর্মে।
|   @include('partials.area-picker', ['model' => $banner])                 সারা বাংলাদেশ / নির্দিষ্ট জেলা·থানা·শপ
|   @include('partials.area-picker', ['model' => $product, 'lockDistrict' => $district])  জোনাল ম্যানেজার: শুধু নিজের জেলা
| সেভ হয় HasAreaTargets::syncAreasFrom() দিয়ে (area_scope, area_districts[], area_upazilas[], area_shops[])।
--}}
@php
    $lockDistrict = $lockDistrict ?? null;
    $opts = \App\Support\AreaOptions::all();
    $init = [
        'scope' => old('area_scope', $model->area_scope ?? 'all'),
        'districts' => $opts['districts'], 'upazilas' => $opts['upazilas'], 'shops' => $opts['shops'],
        'selD' => old('area_districts', $model->areaIds('district_id')),
        'selU' => old('area_upazilas', $model->areaIds('upazila_id')),
        'selS' => old('area_shops', $model->areaIds('shop_id')),
    ];
@endphp
@if ($lockDistrict)
    <div class="rounded-2xl border border-brand-200 dark:border-brand-500/30 bg-brand-50/60 dark:bg-brand-500/10 p-3 text-sm flex items-center gap-2">
        <x-icon name="map-pin" class="w-4 h-4 text-brand-600" />
        {{ __('এলাকা: শুধু :d জেলা (আপনার জোন)', ['d' => $lockDistrict->label]) }}
    </div>
@else
<div x-data="areaPicker({{ Js::from($init) }})" class="rounded-2xl border border-slate-200 dark:border-white/10 p-4 space-y-3">
    <div class="flex flex-wrap items-center gap-2">
        <span class="font-semibold flex items-center gap-1.5"><x-icon name="map" class="w-4 h-4 text-brand-600" /> {{ __('কোন এলাকায় দেখাবে') }}</span>
        <label class="cursor-pointer inline-flex items-center gap-1.5 rounded-xl border px-3 py-1.5 text-sm" :class="scope === 'all' ? 'border-emerald-400 bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-200' : 'border-slate-200 dark:border-white/10'">
            <input type="radio" name="area_scope" value="all" x-model="scope" class="sr-only"> <x-icon name="globe" class="w-4 h-4" /> {{ __('সারা বাংলাদেশ') }}</label>
        <label class="cursor-pointer inline-flex items-center gap-1.5 rounded-xl border px-3 py-1.5 text-sm" :class="scope === 'custom' ? 'border-brand-400 bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-200' : 'border-slate-200 dark:border-white/10'">
            <input type="radio" name="area_scope" value="custom" x-model="scope" class="sr-only"> <x-icon name="map-pin" class="w-4 h-4" /> {{ __('নির্দিষ্ট জেলা / থানা / শপ') }}</label>
        <span x-show="scope === 'custom'" class="text-xs text-slate-500" x-text="selD.length + {{ Js::from(' ' . __('জেলা') . ' · ') }} + selU.length + {{ Js::from(' ' . __('থানা') . ' · ') }} + selS.length + {{ Js::from(' ' . __('শপ')) }}"></span>
    </div>

    <template x-if="scope === 'custom'">
        <div class="space-y-4">
            <template x-for="id in selD" :key="'d' + id"><input type="hidden" name="area_districts[]" :value="id"></template>
            <template x-for="id in selU" :key="'u' + id"><input type="hidden" name="area_upazilas[]" :value="id"></template>
            <template x-for="id in selS" :key="'s' + id"><input type="hidden" name="area_shops[]" :value="id"></template>

            {{-- জেলা --}}
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    <b class="text-sm">{{ __('জেলা') }}</b>
                    <input x-model="qD" class="input py-1.5! w-44" placeholder="{{ __('জেলা খুঁজুন') }}">
                    <button type="button" class="btn btn-sm" @click="allDistricts()">{{ __('সব ৬৪ জেলা') }}</button>
                    <button type="button" class="btn btn-sm" @click="selD = []">{{ __('মুছুন') }}</button>
                </div>
                <div class="max-h-64 overflow-y-auto scroll-thin space-y-2 pr-1">
                    <template x-for="[div, rows] in divisions" :key="div">
                        <div>
                            <div class="text-xs font-semibold text-slate-500 flex items-center gap-2"><span x-text="div"></span>
                                <button type="button" class="text-brand-600" @click="division(rows, true)">{{ __('সব') }}</button>
                                <button type="button" class="text-slate-400" @click="division(rows, false)">{{ __('কোনোটাই না') }}</button></div>
                            <div class="flex flex-wrap gap-1.5 mt-1">
                                <template x-for="d in rows" :key="d.id">
                                    <button type="button" @click="toggle('selD', d.id)" class="rounded-lg border px-2 py-1 text-xs"
                                        :class="selD.includes(d.id) ? 'bg-brand-600 border-brand-600 text-white' : 'border-slate-200 dark:border-white/10'" x-text="d.n"></button>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- থানা / উপজেলা --}}
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    <b class="text-sm">{{ __('থানা / উপজেলা') }}</b>
                    <input x-model="qU" class="input py-1.5! w-52" placeholder="{{ __('থানা খুঁজুন (ঐচ্ছিক)') }}">
                    <span class="text-xs text-slate-500">{{ __('বাছাই করা জেলার থানাগুলো নিচে আসবে; শুধু থানা বাছাই করলে শুধু সেই থানায় দেখাবে') }}</span>
                </div>
                <div class="flex flex-wrap gap-1.5 max-h-40 overflow-y-auto scroll-thin">
                    <template x-for="u in upaList" :key="u.id">
                        <button type="button" @click="toggle('selU', u.id)" class="rounded-lg border px-2 py-1 text-xs"
                            :class="selU.includes(u.id) ? 'bg-violet-600 border-violet-600 text-white' : 'border-slate-200 dark:border-white/10'" x-text="u.n"></button>
                    </template>
                    <span x-show="!upaList.length" class="text-xs text-slate-400">{{ __('জেলা বাছাই করুন বা থানার নাম লিখুন') }}</span>
                </div>
            </div>

            {{-- শপ --}}
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    <b class="text-sm">{{ __('নির্দিষ্ট শপ') }}</b>
                    <input x-model="qS" class="input py-1.5! w-52" placeholder="{{ __('শপ খুঁজুন') }}">
                </div>
                <div class="flex flex-wrap gap-1.5 max-h-40 overflow-y-auto scroll-thin">
                    <template x-for="s in shopList" :key="s.id">
                        <button type="button" @click="toggle('selS', s.id)" class="rounded-lg border px-2 py-1 text-xs"
                            :class="selS.includes(s.id) ? 'bg-emerald-600 border-emerald-600 text-white' : 'border-slate-200 dark:border-white/10'" x-text="s.n"></button>
                    </template>
                </div>
            </div>
            <p class="text-xs text-slate-500">{{ __('যেকোনো একটা মিললেই দেখাবে: বাছাই করা জেলার সবাই, বাছাই করা থানার সবাই, বা বাছাই করা শপের দোকানদার।') }}</p>
        </div>
    </template>
</div>
@endif

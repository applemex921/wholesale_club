{{--
| v5.0: জেলা → থানা বাছাই (জোনাল ম্যানেজার, ফিল্ড অফিসার, ডেলিভারি ম্যান, সাপ্লায়ার ফর্মে)। AJAX লাগে না।
|   @include('partials.district-thana', ['district' => 12, 'upazila' => 90, 'withUpazila' => true, 'lockDistrict' => null, 'required' => false])
| ফিল্ডের নাম: district_id, upazila_id
--}}
@php
    $opts = \App\Support\AreaOptions::all();
    $lockDistrict = $lockDistrict ?? null;
    $withUpazila = $withUpazila ?? true;
    $required = $required ?? false;
    $d0 = (int) old('district_id', $lockDistrict?->id ?? ($district ?? 0));
    $u0 = (int) old('upazila_id', $upazila ?? 0);
@endphp
@once<script>window.__ups = {{ Js::from($opts['upazilas']) }};</script>@endonce
<div x-data="{ d: {{ $d0 ?: 'null' }}, u: {{ $u0 ?: 'null' }}, ups: window.__ups || [] }" class="grid {{ $withUpazila ? 'sm:grid-cols-2' : '' }} gap-3">
    <div>
        <label class="label">{{ __('জেলা') }}{{ $required ? ' *' : '' }}</label>
        @if ($lockDistrict)
            <input type="hidden" name="district_id" value="{{ $lockDistrict->id }}">
            <div class="input bg-slate-50 dark:bg-white/5">{{ $lockDistrict->label }}</div>
        @else
            <select name="district_id" x-model.number="d" @change="u = null" class="input" @required($required)>
                <option value="">{{ __('বাছাই করুন') }}</option>
                @foreach (collect($opts['districts'])->groupBy('v') as $div => $rows)
                    <optgroup label="{{ $div }}">@foreach ($rows as $r)<option value="{{ $r['id'] }}" @selected($d0 === $r['id'])>{{ $r['n'] }}</option>@endforeach</optgroup>
                @endforeach
            </select>
        @endif
        @error('district_id')<div class="err">{{ $message }}</div>@enderror
    </div>
    @if ($withUpazila)
    <div>
        <label class="label">{{ __('থানা / উপজেলা') }}{{ $required ? ' *' : '' }}</label>
        <select name="upazila_id" x-model.number="u" class="input" @required($required)>
            <option value="">{{ __('বাছাই করুন') }}</option>
            <template x-for="x in ups.filter(x => x.d === d)" :key="x.id"><option :value="x.id" x-text="x.n" :selected="x.id === u"></option></template>
        </select>
        @error('upazila_id')<div class="err">{{ $message }}</div>@enderror
    </div>
    @endif
</div>

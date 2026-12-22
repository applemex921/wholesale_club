{{-- v6.0: একটি NID আবেদন — ছবি দেখে অনুমোদন (লিমিটসহ) বা বাতিল (Admin\KycController) --}}
@extends('layouts.admin')
@section('title', __('NID যাচাই') . ' #' . $kyc->id)
@section('content')
<div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
    <div class="card xl:col-span-2 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <div class="card-title">{{ $user->name }} @if ($user->isCustomer())<span class="badge bg-sky-100 text-sky-700">{{ __('সাধারণ কাস্টমার') }}</span>@else<span class="badge bg-amber-100 text-amber-700">{{ __('দোকানদার') }}</span>@endif</div>
                <div class="card-sub">{{ $user->phone }} · {{ $user->profile?->upazila?->label }}, {{ $user->profile?->district?->label }} @if ($user->profile?->shop) · {{ $user->profile->shop->name }}@endif</div>
            </div>
            <x-status :value="$kyc->status" />
        </div>
        <div class="grid sm:grid-cols-2 gap-3 text-sm">
            <div class="rounded-xl bg-slate-50 dark:bg-white/5 p-3"><div class="text-xs text-slate-500">{{ __('NID নম্বর') }}</div><div class="font-mono font-bold text-lg">{{ $kyc->nid_no ?? '—' }}</div></div>
            <div class="rounded-xl bg-slate-50 dark:bg-white/5 p-3"><div class="text-xs text-slate-500">{{ __('আবেদনকৃত লিমিট') }}</div><div class="font-bold text-lg">@if ($kyc->requested_limit)<x-money :amount="$kyc->requested_limit" />@else — @endif</div></div>
        </div>
        <div class="grid sm:grid-cols-3 gap-3">
            @foreach (['front' => [__('NID সামনে'), $kyc->nid_front_path], 'back' => [__('NID পেছনে'), $kyc->nid_back_path], 'selfie' => [__('সেলফি'), $kyc->selfie_path]] as $t => [$lbl, $path])
                <div>
                    <div class="text-xs font-semibold text-slate-500 mb-1">{{ $lbl }}</div>
                    @if ($path)
                        <a href="{{ route('admin.kyc.file', [$kyc, $t]) }}" target="_blank"><img src="{{ route('admin.kyc.file', [$kyc, $t]) }}" alt="{{ $lbl }}" class="w-full h-44 object-cover rounded-xl border border-slate-200 dark:border-white/10"></a>
                    @else
                        <div class="w-full h-44 rounded-xl border-2 border-dashed border-slate-200 dark:border-white/10 grid place-items-center text-xs text-slate-400">{{ __('দেওয়া হয়নি') }}</div>
                    @endif
                </div>
            @endforeach
        </div>
        @if (! $kyc->isPending())
            <div class="rounded-xl border border-slate-100 dark:border-white/5 p-3 text-sm">
                {{ __('সিদ্ধান্ত') }}: <b>{{ $kyc->decider?->name }}</b> · {{ $kyc->decided_at?->format('d/m/Y h:i A') }}
                @if ($kyc->approved_limit) · {{ __('লিমিট') }} <x-money :amount="$kyc->approved_limit" />@endif
                @if ($kyc->note)<div class="mt-1 text-slate-600 dark:text-slate-300">{{ $kyc->note }}</div>@endif
            </div>
        @endif
        @if ($history->isNotEmpty())
            <div class="text-sm"><div class="font-semibold mb-1">{{ __('আগের আবেদন') }}</div>
                @foreach ($history as $h)<div class="flex justify-between border-t border-slate-100 dark:border-white/5 py-1.5"><a class="text-brand-600 hover:underline" href="{{ route('admin.kyc.show', $h) }}">#{{ $h->id }} · {{ $h->created_at->format('d/m/Y') }}</a><span><x-status :value="$h->status" /> {{ $h->note }}</span></div>@endforeach
            </div>
        @endif
        <a href="{{ route('admin.shopkeepers.show', $user) }}" class="btn btn-sm"><x-icon name="user" class="w-4 h-4" /> {{ __('পুরো প্রোফাইল') }}</a>
    </div>

    @if ($kyc->isPending())
    <div class="space-y-5">
        @if ($needsField)
            {{-- v6.0: NID যাচাই করেন ফিল্ড অফিসার (পরিদর্শনে আসল কার্ড দেখে); অ্যাডমিন ফিল্ড রিপোর্ট দেখে লিমিট দেন --}}
            @php $kycFv = \App\Models\FieldVerification::where('shopkeeper_id', $user->id)->latest('id')->with('officer:id,name,phone')->first(); @endphp
            <div class="card space-y-3">
                <div class="card-title flex items-center gap-2"><x-icon name="map-pin" class="w-5 h-5 text-brand-500" /> {{ __('ফিল্ড অফিসারের পরিদর্শন') }}</div>
                <p class="text-sm text-slate-600 dark:text-slate-300">{{ __('এই NID যাচাই করবেন ফিল্ড অফিসার — গ্রাহকের কাছে গিয়ে আসল NID কার্ড মিলিয়ে রিপোর্ট দেবেন। রিপোর্ট আসার পর ফিল্ড যাচাই পেজ থেকে লিমিট দিয়ে অনুমোদন করুন, তখন NID ও ক্রেডিট ব্যালেন্স একসাথে চালু হবে।') }}</p>
                @if ($kycFv)
                    <div class="rounded-xl border border-slate-100 dark:border-white/5 p-3 text-sm space-y-1">
                        <div class="flex items-center justify-between"><span class="font-mono text-xs">{{ $kycFv->ref_no }}</span><x-status :value="$kycFv->status" /></div>
                        @if ($kycFv->officer)<div>{{ __('ফিল্ড অফিসার') }}: {{ $kycFv->officer->name }} · {{ $kycFv->officer->phone }}</div>@else<div class="text-amber-600">{{ __('এখনো কোনো অফিসার দেওয়া হয়নি') }}</div>@endif
                    </div>
                    <a href="{{ route('admin.field.verifications.show', $kycFv) }}" class="btn-primary w-full"><x-icon name="arrow-right" class="w-4 h-4" /> {{ __('ফিল্ড যাচাই খুলুন') }}</a>
                @endif
            </div>
        @else
        <form method="POST" action="{{ route('admin.kyc.approve', $kyc) }}" class="card space-y-3">
            @csrf
            <div class="card-title flex items-center gap-2"><x-icon name="badge-check" class="w-5 h-5 text-emerald-500" /> {{ __('অনুমোদন দিন') }}</div>
                <div><label class="label">{{ __('ক্রেডিট লিমিট (৳) *') }}</label>
                    <input type="number" name="limit" min="1" step="1" class="input" value="{{ old('limit', (int) $kyc->requested_limit ?: '') }}" required>
                    <div class="mt-2 flex flex-wrap gap-1.5">@foreach ($limitOptions as $opt)<button type="button" class="badge bg-slate-100 text-slate-600 dark:bg-white/5 dark:text-slate-300" onclick="this.form.limit.value={{ (int) $opt }}">৳{{ number_format($opt) }}</button>@endforeach</div>
                    @error('limit')<div class="err">{{ $message }}</div>@enderror</div>
            <textarea name="note" rows="2" class="input" placeholder="{{ __('নোট (ঐচ্ছিক)') }}"></textarea>
            <button class="btn-primary w-full"><x-icon name="circle-check" class="w-4 h-4" /> {{ __('অনুমোদন করুন') }}</button>
        </form>
        @endif
        <form method="POST" action="{{ route('admin.kyc.reject', $kyc) }}" class="card space-y-3">
            @csrf
            <div class="card-title flex items-center gap-2"><x-icon name="circle-x" class="w-5 h-5 text-rose-500" /> {{ __('বাতিল করুন') }}</div>
            <input name="reason" class="input" placeholder="{{ __('কারণ (গ্রাহক SMS এ পাবে)') }}" required maxlength="300">
            @error('reason')<div class="err">{{ $message }}</div>@enderror
            <button class="btn w-full text-rose-600"><x-icon name="x" class="w-4 h-4" /> {{ __('বাতিল') }}</button>
        </form>
    </div>
    @endif
</div>
@endsection

{{--
| v6.0: গ্রাহকের জমা দেওয়া NID (ক্রেডিট ব্যালেন্স যাচাই) — ফিল্ড অফিসার পরিদর্শনে আসল কার্ডের সাথে মিলিয়ে নেবেন
| $fv = FieldVerification
--}}
@php $kycReq = \App\Models\KycRequest::where('user_id', $fv->shopkeeper_id)->whereIn('status', ['pending', 'approved'])->latest('id')->first(); @endphp
@if ($kycReq)
<div class="card space-y-3 ring-2 {{ $kycReq->isPending() ? 'ring-amber-300/70 dark:ring-amber-400/30' : 'ring-emerald-300/60 dark:ring-emerald-400/20' }}">
    <div class="flex items-center justify-between gap-3 flex-wrap">
        <div class="card-title flex items-center gap-2"><x-icon name="id-card" class="w-5 h-5 text-brand-500" /> {{ __('গ্রাহকের জমা দেওয়া NID') }}
            <span class="badge {{ $fv->shopkeeper->isCustomer() ? 'bg-sky-100 text-sky-700 dark:bg-sky-500/15 dark:text-sky-200' : 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-200' }}">{{ $fv->shopkeeper->accountTypeLabel() }}</span></div>
        @if ($kycReq->isPending())<span class="badge bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-200">{{ __('পরিদর্শনে যাচাই বাকি') }}</span>@else<span class="pill-ok">{{ __('যাচাইকৃত') }}</span>@endif
    </div>
    <div class="text-sm"><span class="text-slate-500">{{ __('NID নম্বর') }}:</span> <b class="font-mono tracking-wider">{{ $kycReq->nid_no }}</b></div>
    <div class="grid grid-cols-3 gap-2">
        @foreach (['front' => [$kycReq->nid_front_path, __('NID সামনে')], 'back' => [$kycReq->nid_back_path, __('NID পেছনে')], 'selfie' => [$kycReq->selfie_path, __('সেলফি')]] as $side => [$path, $lbl])
            @if ($path)
                <a href="{{ route('admin.field.kyc.file', [$kycReq, $side]) }}" target="_blank" class="block">
                    <span class="block text-[11px] font-semibold text-slate-500 mb-1">{{ $lbl }}</span>
                    <img src="{{ route('admin.field.kyc.file', [$kycReq, $side]) }}" alt="" class="h-24 w-full object-cover rounded-xl ring-1 ring-slate-200 dark:ring-white/10" loading="lazy">
                </a>
            @endif
        @endforeach
    </div>
    @if ($kycReq->isPending())
        <p class="text-xs text-slate-500">{{ __('পরিদর্শনে গিয়ে গ্রাহকের আসল NID কার্ড হাতে নিয়ে নম্বর, ছবি ও মুখ মিলিয়ে নিন। মিললে রিপোর্টে "NID কার্ড মিলিয়ে দেখা হয়েছে" টিক দিন — তবেই অ্যাডমিন ক্রেডিট ব্যালেন্স চালু করতে পারবেন।') }}</p>
    @endif
</div>
@endif

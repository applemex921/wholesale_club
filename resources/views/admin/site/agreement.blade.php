{{--
| v6.1 সুপার অ্যাডমিন: ক্রেডিট এগ্রিমেন্ট এডিটর (কন্ট্রোলার: Admin/SiteController@agreement)
|   "ঘর পূরণ করে" মোড: শিরোনাম, ভূমিকা, শর্তাবলী, নিজের অংশ, রং, ফন্ট, কোন অংশ দেখাবে, সাইনের লেখা
|   "পুরো ডিজাইন নিজে" মোড: নিজের HTML — {name}, {total}, {selfie} এর মতো ঘরে আসল তথ্য বসে
| "নমুনা PDF দেখুন" → সর্বশেষ ক্রেডিট অর্ডার দিয়ে PDF (কিছু সেভ/বদল হয় না)। চেকআউটের "শর্তাবলী" বক্সেও একই লেখা দেখায়।
--}}
@extends('layouts.admin')
@section('title', __('ক্রেডিট এগ্রিমেন্ট'))
@section('subtitle', __('ক্রেডিট নেওয়ার সময়ের এগ্রিমেন্টে কী লেখা থাকবে আর দেখতে কেমন হবে — A থেকে Z এখান থেকে বদলান'))
@section('actions')<a href="{{ route('admin.agreement.preview') }}" target="_blank" class="btn"><x-icon name="eye" class="w-4 h-4" /> {{ __('নমুনা PDF দেখুন') }}</a>@endsection
@section('content')
<form method="POST" action="{{ route('admin.agreement.update') }}" class="grid xl:grid-cols-[1fr_340px] gap-5 items-start" x-data="{ mode: {{ Js::from(old('agr_mode', $mode)) }} }">
    @csrf @method('PUT')
    <div class="space-y-5">
        @if ($errors->any())<div class="alert alert-error"><div>@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>@endif
        <div class="card">
            <div class="seg w-full">
                <label class="flex-1 text-center cursor-pointer" :class="mode === 'builder' && 'on'"><input type="radio" name="agr_mode" value="builder" x-model="mode" class="sr-only">{{ __('ঘর পূরণ করে (সহজ)') }}</label>
                <label class="flex-1 text-center cursor-pointer" :class="mode === 'html' && 'on'"><input type="radio" name="agr_mode" value="html" x-model="mode" class="sr-only">{{ __('পুরো ডিজাইন নিজে (HTML)') }}</label>
            </div>
        </div>

        <div x-show="mode === 'builder'" class="space-y-5">
            <div class="card space-y-4">
                <div class="card-title">{{ __('লেখা') }}</div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div><label class="label">{{ __('শিরোনাম') }}</label><input name="agr_title" value="{{ old('agr_title', $v['agr_title']) }}" class="input"></div>
                    <div><label class="label">{{ __('ক্রেতার অংশের শিরোনাম') }}</label><input name="agr_party_heading" value="{{ old('agr_party_heading', $v['agr_party_heading']) }}" class="input"></div>
                </div>
                <div><label class="label">{{ __('শুরুর লেখা (ভূমিকা)') }}</label><textarea name="agr_intro" rows="3" class="input">{{ old('agr_intro', $v['agr_intro']) }}</textarea>
                    <div class="text-xs text-slate-500 mt-1">{{ __('বসাতে পারেন:') }} <code>{company}</code> <code>{name}</code> <code>{phone}</code> <code>{order_no}</code> <code>{agreement_no}</code></div></div>
                <div><label class="label">{{ __('শর্তাবলীর শিরোনাম') }}</label><input name="agr_terms_heading" value="{{ old('agr_terms_heading', $v['agr_terms_heading']) }}" class="input"></div>
                <div><label class="label">{{ __('শর্তাবলী (প্রতি লাইনে একটা শর্ত)') }}</label><textarea name="agr_terms" rows="8" class="input">{{ old('agr_terms', $v['agr_terms']) }}</textarea>
                    <div class="text-xs text-slate-500 mt-1">{{ __('চেকআউটে ক্রেডিট বাছাই করলে "শর্তাবলী" বক্সেও এই লেখাই দেখাবে।') }}</div></div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div><label class="label">{{ __('নিজের বাড়তি অংশ — শিরোনাম (ঐচ্ছিক)') }}</label><input name="agr_extra_heading" value="{{ old('agr_extra_heading', $v['agr_extra_heading']) }}" class="input" placeholder="{{ __('যেমন: জামিনদারের তথ্য') }}"></div>
                    <div><label class="label">{{ __('নিচের লেখা / ফুটার (ঐচ্ছিক)') }}</label><input name="agr_footer" value="{{ old('agr_footer', $v['agr_footer']) }}" class="input"></div>
                </div>
                <div><label class="label">{{ __('নিজের বাড়তি অংশ — লেখা') }}</label><textarea name="agr_extra_text" rows="3" class="input">{{ old('agr_extra_text', $v['agr_extra_text']) }}</textarea></div>
                <div><label class="label">{{ __('চেকআউটে সম্মতির লেখা (টিক বক্সের পাশে)') }}</label><input name="agr_checkout_text" value="{{ old('agr_checkout_text', $v['agr_checkout_text']) }}" class="input"></div>
            </div>
            <div class="card space-y-4">
                <div class="card-title">{{ __('সাইন ও স্ট্যাম্প') }}</div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div><label class="label">{{ __('ক্রেতার সাইনের নিচের লেখা') }}</label><input name="agr_sign_second" value="{{ old('agr_sign_second', $v['agr_sign_second']) }}" class="input"></div>
                    <div><label class="label">{{ __('কোম্পানির সাইনের নিচের লেখা') }}</label><input name="agr_sign_first" value="{{ old('agr_sign_first', $v['agr_sign_first']) }}" class="input"></div>
                </div>
                <div><label class="label">{{ __('স্ট্যাম্পের লেখা (প্রতি লাইনে)') }}</label><textarea name="agr_stamp_text" rows="3" class="input">{{ old('agr_stamp_text', $v['agr_stamp_text']) }}</textarea></div>
            </div>
        </div>

        <div x-show="mode === 'html'" x-cloak class="card space-y-3" x-data="{ html: {{ Js::from(old('agr_html', $html)) }} }">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div><div class="card-title">{{ __('পুরো ডিজাইন (HTML)') }}</div><div class="text-sm text-slate-500">{{ __('PDF সাধারণ HTML টেবিল বোঝে (flex/grid চলে না)। নিচের ঘরগুলো লিখলে আসল তথ্য বসে যাবে।') }}</div></div>
                <button type="button" class="btn btn-sm" @click="if (!html || confirm({{ Js::from(__('এখনকার লেখা মুছে নমুনা বসবে। ঠিক আছে?')) }})) html = {{ Js::from($sample) }}"><x-icon name="sparkles" class="w-4 h-4" /> {{ __('নমুনা ডিজাইন বসান') }}</button>
            </div>
            <textarea name="agr_html" rows="22" class="input font-mono text-xs!" x-model="html" spellcheck="false"></textarea>
            <div class="flex flex-wrap gap-1.5">
                @foreach ($vars as $ph => $lbl)
                    <button type="button" class="badge bg-slate-100 text-slate-700 dark:bg-white/5 dark:text-slate-300 hover:bg-brand-50" title="{{ __($lbl) }}" @click="html = (html || '') + {{ Js::from($ph) }}">{{ $ph }} <span class="text-slate-400 ml-1">{{ __($lbl) }}</span></button>
                @endforeach
            </div>
        </div>
    </div>

    <div class="space-y-5 xl:sticky xl:top-24">
        <div class="card space-y-4" x-show="mode === 'builder'">
            <div class="card-title">{{ __('ডিজাইন') }}</div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label">{{ __('মূল রং') }}</label><input type="color" name="agr_color" value="{{ old('agr_color', $v['agr_color']) }}" class="input h-11 p-1!"></div>
                <div><label class="label">{{ __('হালকা রং') }}</label><input type="color" name="agr_accent" value="{{ old('agr_accent', $v['agr_accent']) }}" class="input h-11 p-1!"></div>
            </div>
            <div><label class="label">{{ __('লেখার সাইজ (pt)') }}</label><input type="number" step="0.5" min="7" max="14" name="agr_font_size" value="{{ old('agr_font_size', $v['agr_font_size']) }}" class="input"></div>
            <div class="space-y-2">
                <div class="label">{{ __('কোন অংশ দেখাবে') }}</div>
                @foreach (\App\Support\Agreement::TOGGLES as $k => $lbl)
                    <label class="flex items-center justify-between gap-3 text-sm"><span>{{ __($lbl) }}</span><input type="checkbox" name="{{ $k }}" value="1" class="toggle" @checked($v[$k] === '1')></label>
                @endforeach
            </div>
        </div>
        <div class="card space-y-2">
            <button class="btn-primary w-full">{{ __('সেভ করুন') }}</button>
            <button class="btn w-full" name="preview" value="1"><x-icon name="eye" class="w-4 h-4" /> {{ __('সেভ করে নমুনা PDF দেখুন') }}</button>
            <button class="btn w-full text-rose-600!" name="reset" value="1" onclick="return confirm({{ Js::from(__('সব লেখা ও ডিজাইন শুরুর অবস্থায় ফিরবে। নিশ্চিত?')) }})">{{ __('শুরুর অবস্থায় ফেরান') }}</button>
            <p class="text-xs text-slate-500">{{ __('বদল শুধু নতুন ক্রেডিট অর্ডারে খাটবে। পুরনো এগ্রিমেন্ট বদলাতে ভাউচার পেজ থেকে "আবার তৈরি" চাপুন।') }}</p>
        </div>
    </div>
</form>
@endsection

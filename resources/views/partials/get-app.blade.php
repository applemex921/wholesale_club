{{--
| হেডারের "অ্যাপ নিন / ফ্রি ডাউনলোড" বাটন + পপআপ। v5.1: যেটা সেট করা আছে শুধু সেটাই দেখায় (সর্বোচ্চ ৩টা) —
|   ১. "ফোনের অ্যাপ (Android APK)"     → সেটআপে রিলিজ APK দিলে। চাপলেই APK ডাউনলোড।
|   ২. "ডাউনলোড অ্যাপ"                  → সেটআপে Laravel PWA Kit (.zip) দিলে (v6.0: আগে লেখা ছিল "ল্যাপটপ / কম্পিউটার অ্যাপ")। চাপলেই ব্রাউজারের Install বক্স
|                                         (না এলে সেই ডিভাইসের ধাপগুলো দেখায়; আইফোনে Share → Add to Home Screen)।
|   ৩. "Google Play Store থেকে ডাউনলোড" → সেটআপে প্লে-স্টোর লিংক দিলে।
| ফাইল/লিংক সেট করার জায়গা: সুপার অ্যাডমিন → সেটআপ → অ্যাপ ডাউনলোড। কিট zip কখনো ডাউনলোড হয় না।
| নিজেদের অ্যাপের (APK/WebView) ভেতরে এবং ইনস্টল করা অ্যাপে এই বাটন দেখায় না — Brand::inApp() দেখুন।
--}}
@php
    // যেটা সেট করা আছে শুধু সেটাই দেখায়: APK দিলে ফোনের অ্যাপ, কিট দিলে "ডাউনলোড অ্যাপ", লিংক দিলে Play Store
    $app = \App\Support\Brand::app();
    $opts = array_filter([
        'apk' => $app['apk'] ? [__('ফোনের অ্যাপ (Android APK)'), __('চাপলেই ফোনে ডাউনলোড হয়ে ইনস্টল'), trim(($app['apk_size'] ?? '') . ($app['version'] ? ' · v' . $app['version'] : ''), ' ·'), 'mobile_phone_with_arrow', 'from-emerald-500 to-teal-600', __('ডাউনলোড')] : null,
        'web' => $app['kit'] ? [__('ডাউনলোড অ্যাপ'), __('এক ক্লিকে ডাউনলোড ও ইনস্টল, সাথে সাথে খুলবে'), '', 'mobile_phone_with_arrow', 'from-sky-500 to-indigo-600', __('ডাউনলোড')] : null,
    ]);
    $total = count($opts) + ($app['playstore'] ? 1 : 0);
    $cols = [1 => '', 2 => 'sm:grid-cols-2', 3 => 'sm:grid-cols-3'][$total] ?? '';
    $span = [1 => '', 2 => 'sm:col-span-2', 3 => 'sm:col-span-3'][$total] ?? '';
@endphp
@if ($app['enabled'] && $total > 0)
<div x-data="getApp(@js(['apk' => $app['apk'], 'kit' => (bool) $app['kit'], 'seen' => (bool) auth()->user()?->app_seen_at, 'play' => $app['playstore']]))" x-show="!standalone" @open-get-app.window="open = true" @install-web.window="open = true; installWeb()" class="get-app-wrap relative {{ $class ?? '' }}">
    <button type="button" @click="open = true" class="get-app-btn" aria-haspopup="dialog">
        <span class="get-app-ico"><img src="{{ \App\Support\Brand::logo() }}" alt="" class="w-full h-full object-contain"></span>
        <span class="hidden sm:block text-left leading-tight"><span class="block text-[13px] font-extrabold">{{ __('অ্যাপ নিন') }}</span><span class="block text-[10px] text-white/80 font-semibold">{{ __('ফ্রি ডাউনলোড') }}</span></span>
        <span class="w-6 h-6 rounded-full bg-white/25 grid place-items-center"><x-icon name="download" class="w-3.5 h-3.5" /></span>
    </button>
    <template x-teleport="body">
        <div x-show="open" x-cloak class="fixed inset-0 z-[80] flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true" @keydown.escape.window="open = false">
            <div x-show="open" x-transition.opacity class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm" @click="open = false"></div>
            <div x-show="open" x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="opacity-0 translate-y-8 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 class="relative w-full sm:max-w-2xl rounded-t-3xl sm:rounded-3xl bg-white dark:bg-slate-900 shadow-2xl overflow-hidden max-h-[92vh] overflow-y-auto">
                <div class="relative px-6 pt-6 pb-16 text-white bg-linear-to-br from-[#3a55f5] via-[#7c3aed] to-[#db2777] overflow-hidden">
                    <div class="absolute -right-10 -top-10 w-48 h-48 rounded-full bg-white/10"></div>
                    <div class="absolute right-24 bottom-[-60px] w-40 h-40 rounded-full bg-white/10"></div>
                    <button type="button" @click="open = false" class="absolute right-4 top-4 z-30 w-10 h-10 rounded-full cursor-pointer bg-white/20 hover:bg-white/30 grid place-items-center" aria-label="{{ __('বন্ধ করুন') }}"><x-icon name="x" class="w-4 h-4" /></button>
                    <div class="relative flex items-center gap-4">
                        <img src="{{ \App\Support\Brand::logo() }}" alt="" class="w-16 h-16 object-contain drop-shadow-lg">
                        <div><div class="text-xl font-extrabold">{{ \App\Support\Brand::name() }}</div><div class="text-sm text-white/85">{{ __('যেকোনো ডিভাইসে আরও দ্রুত — আপনার পছন্দের অ্যাপ নিন') }}</div></div>
                    </div>
                </div>
                <div class="-mt-10 px-4 sm:px-6 pb-6 relative grid {{ $cols }} gap-3">
                    @foreach ($opts as $key => [$title, $sub, $meta, $icon, $grad, $btn])
                        <button type="button" @click="choose('{{ $key }}')"
                           class="group relative flex sm:flex-col items-center text-left sm:text-center gap-3 rounded-2xl bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-white/10 p-4 shadow-lg shadow-slate-900/5 hover:-translate-y-1 hover:shadow-xl transition"
                           :class="'{{ $key }}' === (device === 'android' ? 'apk' : 'web') && 'ring-2 ring-brand-500'">
                            <span x-show="'{{ $key }}' === (device === 'android' ? 'apk' : 'web')" class="absolute -top-2.5 right-3 sm:left-1/2 sm:right-auto sm:-translate-x-1/2 rounded-full bg-brand-600 text-white text-[10px] font-bold px-2 py-0.5 whitespace-nowrap">{{ __('আপনার ডিভাইসের জন্য') }}</span>
                            <span class="w-14 h-14 sm:w-16 sm:h-16 shrink-0 rounded-2xl grid place-items-center bg-linear-to-br {{ $grad }} shadow-lg"><x-i3d :name="$icon" class="w-10 h-10 sm:w-11 sm:h-11" /></span>
                            <span class="flex-1 min-w-0">
                                <span class="block font-extrabold text-slate-900 dark:text-white">{{ $title }}</span>
                                <span class="block text-xs text-slate-500">{{ $sub }}</span>
                                @if ($meta)<span class="block text-[11px] text-slate-400 mt-0.5">{{ $meta }}</span>@endif
                            </span>
                            <span class="sm:mt-1 inline-flex items-center gap-1.5 rounded-xl px-3 py-2 text-xs font-bold text-white bg-linear-to-r {{ $grad }} group-hover:brightness-110">
                                <x-icon name="download" class="w-3.5 h-3.5" /> <span class="hidden sm:inline">{{ $btn }}</span></span>
                        </button>
                    @endforeach
                    @if ($app['playstore'])
                        <a href="{{ $app['playstore'] }}" target="_blank" rel="noopener" @click="if (!choose('play')) $event.preventDefault()"
                           class="group relative flex sm:flex-col items-center sm:text-center gap-3 rounded-2xl bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-white/10 p-4 shadow-lg shadow-slate-900/5 hover:-translate-y-1 hover:shadow-xl transition">
                            <span class="w-14 h-14 sm:w-16 sm:h-16 shrink-0 rounded-2xl grid place-items-center bg-linear-to-br from-amber-500 to-rose-500 shadow-lg">
                                <svg viewBox="0 0 24 24" class="w-9 h-9 bg-white rounded-xl p-1.5"><path fill="#34A853" d="M3.6 1.8 13.8 12 3.6 22.2c-.4-.2-.6-.6-.6-1.1V2.9c0-.5.2-.9.6-1.1z"/><path fill="#FBBC04" d="m17.2 8.6-3.4 3.4 3.4 3.4 3.8-2.2c.7-.4.7-1.5 0-1.9z"/><path fill="#4285F4" d="M3.6 1.8c.3-.2.8-.2 1.2 0l12.4 6.8-3.4 3.4z"/><path fill="#EA4335" d="m13.8 12 3.4 3.4-12.4 6.8c-.4.2-.9.2-1.2 0z"/></svg>
                            </span>
                            <span class="flex-1 min-w-0">
                                <span class="block font-extrabold text-slate-900 dark:text-white">{{ __('Google Play Store থেকে ডাউনলোড') }}</span>
                                <span class="block text-xs text-slate-500">{{ __('নিরাপদ ও অটো-আপডেট') }}</span>
                            </span>
                            <span class="sm:mt-1 inline-flex items-center gap-1.5 rounded-xl px-3 py-2 text-xs font-bold text-white bg-linear-to-r from-amber-500 to-rose-500 group-hover:brightness-110">
                                <x-icon name="external-link" class="w-3.5 h-3.5" /> <span class="hidden sm:inline">{{ __('খুলুন') }}</span></span>
                        </a>
                    @endif
                    {{-- v6.1: এই ফোন/কম্পিউটারে বা এই অ্যাকাউন্টে আগে অ্যাপ ইনস্টল করা থাকলে আগে জিজ্ঞেস করে --}}
                    <div x-show="ask" x-cloak x-transition class="{{ $span }} rounded-2xl border-2 border-amber-300 bg-amber-50 dark:bg-amber-500/10 dark:border-amber-500/40 p-4 text-sm space-y-3">
                        <div class="flex items-start gap-3">
                            <x-i3d name="mobile_phone_with_arrow" class="w-10 h-10 shrink-0" />
                            <div>
                                <div class="font-extrabold text-amber-900 dark:text-amber-200">{{ __('আপনার আগে থেকেই অ্যাপটি ডাউনলোড করা আছে।') }}</div>
                                <div class="text-amber-800/90 dark:text-amber-200/80">{{ __('আপনি কি আবার ডাউনলোড করতে চান?') }}</div>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="btn-primary" @click="confirmAgain()"><x-icon name="download" class="w-4 h-4" /> {{ __('হ্যাঁ, আবার ডাউনলোড করুন') }}</button>
                            <button type="button" class="btn" @click="ask = null; open = false">{{ __('না') }}</button>
                        </div>
                    </div>
                    {{-- ব্রাউজার এক ক্লিকে ইনস্টল না দিলে: ধাপগুলো --}}
                    <div x-show="help" x-cloak x-transition class="{{ $span }} rounded-2xl bg-slate-50 dark:bg-white/[.04] p-4 text-sm space-y-2">
                        <div class="font-bold flex items-center gap-2"><x-i3d name="sparkles" class="w-6 h-6" /> {{ __('এভাবে ইনস্টল করুন') }}</div>
                        <ol class="list-decimal ps-5 space-y-1 text-slate-600 dark:text-slate-300" x-show="device === 'ios'">
                            <li>{{ __('Safari তে নিচের Share (□↑) বাটনে চাপুন') }}</li>
                            <li>{{ __('“Add to Home Screen” বাছাই করুন') }}</li>
                            <li>{{ __('উপরে ডানে “Add” চাপুন — হোমস্ক্রিনে অ্যাপ চলে আসবে') }}</li>
                        </ol>
                        <ol class="list-decimal ps-5 space-y-1 text-slate-600 dark:text-slate-300" x-show="device === 'android'">
                            <li>{{ __('Chrome এর উপরে ডানে ⋮ মেনুতে চাপুন') }}</li>
                            <li>{{ __('“Install app” বা “Add to Home screen” চাপুন') }}</li>
                        </ol>
                        <ol class="list-decimal ps-5 space-y-1 text-slate-600 dark:text-slate-300" x-show="device === 'desktop'">
                            <li>{{ __('Chrome বা Edge এ ঠিকানার ঘরের ডানে ইনস্টল (⊕) আইকনে চাপুন') }}</li>
                            <li>{{ __('অথবা ⋮ মেনু → “Cast, save and share” → “Install page as app”') }}</li>
                            <li>{{ __('“Install” চাপুন — ডেস্কটপ ও স্টার্ট মেনুতে অ্যাপ চলে আসবে') }}</li>
                        </ol>
                    </div>
                    <div x-show="waiting" x-cloak class="{{ $span }} rounded-2xl bg-sky-50 dark:bg-sky-500/10 text-sky-700 dark:text-sky-300 p-3 text-sm font-semibold">{{ __('ইনস্টল প্রস্তুত হচ্ছে… এক মুহূর্ত') }}</div>
                    <div x-show="installed" x-cloak class="{{ $span }} rounded-2xl bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 p-3 text-sm font-semibold">{{ __('অ্যাপটি এই ডিভাইসে আগেই ইনস্টল করা আছে। হোমস্ক্রিন, ডেস্কটপ বা স্টার্ট মেনু থেকে খুলুন, অথবা ঠিকানার ঘরের ডানে “অ্যাপে খুলুন” আইকনে চাপুন।') }}</div>
                    <div x-show="done" x-cloak class="{{ $span }} rounded-2xl bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 p-3 text-sm font-semibold">{{ __('অ্যাপ ইনস্টল হচ্ছে — হোমস্ক্রিন / ডেস্কটপে দেখুন।') }}</div>
            </div>
        </div>
    </template>
</div>
@endif

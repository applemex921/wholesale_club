{{-- v6.0: লগইন/রেজিস্ট্রেশন পেজের বড় "অ্যাপ নিন" ব্যানার — হেডারের একই পপআপ খোলে (open-get-app)। অ্যাপের ভেতরে দেখায় না। --}}
@php $ga = \App\Support\Brand::app(); @endphp
@if ($ga['enabled'] && ($ga['apk'] || $ga['playstore'] || $ga['kit']) && ! \App\Support\Brand::inApp())
<button type="button" x-data @click="$dispatch('open-get-app')" class="get-app-wrap mt-5 w-full group relative overflow-hidden rounded-3xl p-4 sm:p-5 text-left text-white bg-linear-to-r from-[#1e1b4b] via-[#4c1d95] to-[#7c3aed] ring-1 ring-white/10 shadow-[0_20px_40px_-20px_rgba(76,29,149,.9)]">
    <span class="absolute -right-10 -top-10 w-40 h-40 rounded-full bg-fuchsia-500/30 blur-2xl"></span>
    <span class="relative flex items-center gap-4">
        <span class="grid place-items-center w-14 h-14 rounded-2xl bg-white/10 ring-1 ring-white/20 shrink-0"><img src="{{ \App\Support\Brand::logo() }}" alt="" class="w-11 h-11 object-contain"></span>
        <span class="flex-1 min-w-0">
            <span class="block text-[11px] font-bold text-amber-200">{{ __('ফ্রি ডাউনলোড') }}</span>
            <span class="block text-lg font-extrabold leading-tight">{{ __('আমাদের অ্যাপ নিন') }}</span>
            <span class="block text-xs text-white/75">{{ __('এক ট্যাপে অর্ডার, কিস্তির নোটিফিকেশন, রিওয়ার্ড') }}</span>
        </span>
        <span class="btn-gold px-3! py-2.5! shrink-0"><x-icon name="download" class="w-4 h-4" /> <span class="hidden sm:inline">{{ __('অ্যাপ নিন') }}</span></span>
    </span>
</button>
@endif

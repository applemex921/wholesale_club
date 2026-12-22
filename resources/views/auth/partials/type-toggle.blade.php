{{-- v6.0: সাধারণ কাস্টমার / দোকানদার বাছাই (লগইন ও রেজিস্ট্রেশন পেজে দেশের উপরে)। Alpine: x-model="type" --}}
<div>
    <label class="label">{{ __('আপনি কে?') }}</label>
    <div class="grid grid-cols-2 gap-2 p-1 rounded-2xl bg-slate-100 dark:bg-white/[.06]">
        <button type="button" @click="type = 'customer'" :class="type === 'customer' ? 'bg-white dark:bg-white/10 shadow text-brand-700 dark:text-white ring-1 ring-brand-200 dark:ring-white/10' : 'text-slate-500'" class="flex items-center justify-center gap-2 rounded-xl py-2.5 text-sm font-bold transition">
            <x-icon name="user" class="w-4 h-4" /> {{ __('সাধারণ কাস্টমার') }}
        </button>
        <button type="button" @click="type = 'shop'" :class="type === 'shop' ? 'bg-white dark:bg-white/10 shadow text-brand-700 dark:text-white ring-1 ring-brand-200 dark:ring-white/10' : 'text-slate-500'" class="flex items-center justify-center gap-2 rounded-xl py-2.5 text-sm font-bold transition">
            <x-icon name="store" class="w-4 h-4" /> {{ __('দোকানদার') }}
        </button>
    </div>
    <input type="hidden" name="account_type" :value="type">
</div>

{{--
| v6.0: ফোনের জন্য অ্যাপের মতো হোম (lg এর নিচে দেখায়; বড় স্ক্রিনে আগের ড্যাশবোর্ড)
|   ১. সালাম + দোকান/নাম   ২. ব্যালেন্স কার্ড: মেইন + ক্রেডিট + রিওয়ার্ড (তিন ব্যালেন্স), "টাকা যোগ" / "কিস্তি দিন"
|   ৩. দ্রুত অ্যাকশন: পণ্য কিনুন · কিস্তি · ভাউচার · অর্ডার   ৪. চলমান কিস্তি প্ল্যান (রিং)   ৫. আপনার জন্য পণ্য
| ডাটা: Shopkeeper\DashboardController ($user, $account, $dueToday, $plans, $forYou)
--}}
@php
    $F = \App\Support\Features::class;
    $mLimit = (float) ($account->credit_limit ?? 0);
    $mUsed = (float) ($account->credit_used ?? 0);
    $mPct = $mLimit > 0 ? min(100, (int) round($mUsed / $mLimit * 100)) : 0;
    $mAvail = $account ? (float) $account->available() : 0; // ল্যাপটপের ড্যাশবোর্ডের মতো একই হিসাব
    $mCredit = app(\App\Services\CreditService::class)->eligibility($user);
    $hour = (int) now()->format('G');
    $plan = $plans->first();
    $kycPending = \App\Models\KycRequest::where('user_id', $user->id)->where('status', 'pending')->exists();
    $title = $user->isCustomer() ? $user->name : ($user->profile?->business_name ?: $user->name);
@endphp
<div class="lg:hidden space-y-4 -mt-1">
    <div class="flex items-end justify-between">
        <div class="min-w-0">
            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ __('আসসালামু আলাইকুম') }} 👋</div>
            <div class="text-xl font-extrabold text-slate-900 dark:text-white truncate">{{ $title }}</div>
        </div>
        <span class="badge {{ $user->isCustomer() ? 'bg-sky-100 text-sky-700 dark:bg-sky-500/15 dark:text-sky-200' : 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-200' }}">{{ $user->accountTypeLabel() }}</span>
    </div>

    {{-- মেইন ব্যালেন্স কার্ড --}}
    <div class="m-balance">
        <div class="relative z-10">
            <div class="flex items-center justify-between">
                <span class="text-sm text-white/80 font-semibold">{{ __('মেইন ব্যালেন্স') }}</span>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 ring-1 ring-white/20 px-2.5 py-1 text-[11px] font-bold">
                    <span class="w-1.5 h-1.5 rounded-full {{ $user->profile?->isApproved() ? 'bg-emerald-300' : 'bg-amber-300' }}"></span>
                    {{ $user->profile?->isApproved() ? __('সক্রিয়') : __('যাচাই বাকি') }}
                </span>
            </div>
            <div class="mt-2 text-[34px] leading-none font-extrabold tracking-tight"><x-money :amount="$user->wallet_balance" :decimals="0" /></div>
            {{-- v6.0: আরো দুই ব্যালেন্স — ক্রেডিট (কিস্তিতে কেনার জন্য) আর রিওয়ার্ড --}}
            <div class="mt-4 grid grid-cols-2 gap-2.5">
                @if ($F::on('sk.credit'))
                    <a href="{{ route('credit.index') }}" class="rounded-2xl bg-white/10 ring-1 ring-white/15 px-3 py-2.5 block">
                        <span class="block text-[11px] text-white/75 font-semibold">{{ __('ক্রেডিট ব্যালেন্স') }}</span>
                        @if ($mLimit > 0)
                            <span class="block text-lg font-extrabold leading-tight">৳{{ number_format(max(0, $mAvail)) }}</span>
                            <span class="mt-1.5 block h-1.5 rounded-full bg-white/20 overflow-hidden"><span class="block h-full rounded-full bg-linear-to-r from-amber-200 to-amber-400" style="width: {{ $mPct }}%"></span></span>
                            <span class="block mt-1 text-[10px] text-white/70">{{ __('লিমিট') }} ৳{{ number_format($mLimit) }}</span>
                            @if ($mCredit['ok'])<span class="mt-0.5 inline-flex items-center gap-1 text-[10px] font-bold text-emerald-200"><span class="w-1.5 h-1.5 rounded-full bg-emerald-300"></span>{{ __('ক্রেডিট চালু') }}</span>
                            @else<span class="mt-0.5 block text-[10px] font-bold text-amber-200 leading-tight">{{ \Illuminate\Support\Str::limit($mCredit['reason'], 60) }}</span>@endif
                        @else
                            <span class="block text-lg font-extrabold leading-tight">৳0</span>
                            <span class="mt-1 inline-flex items-center gap-1 text-[10px] font-bold text-amber-200"><x-icon name="id-card" class="w-3.5 h-3.5" /> {{ $kycPending ? __('যাচাই চলছে') : __('NID দিয়ে যাচাই করুন') }}</span>
                        @endif
                    </a>
                @endif
                @if ($F::on('sk.rewards') && \App\Services\RewardService::enabled())
                    <a href="{{ route('rewards.index') }}" class="rounded-2xl bg-white/10 ring-1 ring-white/15 px-3 py-2.5 block">
                        <span class="block text-[11px] text-white/75 font-semibold">{{ __('রিওয়ার্ড ব্যালেন্স') }}</span>
                        <span class="block text-lg font-extrabold leading-tight">৳{{ number_format((float) $user->reward_balance) }}</span>
                        <span class="block mt-1 text-[10px] text-white/70">{{ __('কেনাকাটায় ব্যবহার করুন') }}</span>
                    </a>
                @endif
            </div>
            <div class="mt-4 grid grid-cols-2 gap-2.5">
                @feature('sk.wallet')<a href="{{ route('wallet.index') }}#topup" class="btn-gold"><x-icon name="plus" class="w-4 h-4" /> {{ __('টাকা যোগ') }}</a>@endfeature
                @feature('sk.installments')<a href="{{ route('pay') }}" class="btn-frost"><x-icon name="hand-coins" class="w-4 h-4" /> {{ __('কিস্তি দিন') }}@if ($dueToday > 0)<span class="m-chip-gold px-2! py-0! text-[10px]!">৳{{ number_format($dueToday) }}</span>@endif</a>@endfeature
            </div>
        </div>
    </div>

    {{-- দ্রুত অ্যাকশন --}}
    <div class="grid grid-cols-4 gap-2.5">
        @feature('sk.catalog')<a href="{{ route('catalog') }}" class="m-tile"><span class="bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-200"><x-icon name="shopping-cart" /></span>{{ __('পণ্য কিনুন') }}</a>@endfeature
        @feature('sk.installments')<a href="{{ route('installments.index') }}" class="m-tile"><span class="bg-violet-50 text-violet-600 dark:bg-violet-500/15 dark:text-violet-200"><x-icon name="clock" /></span>{{ __('কিস্তি') }}</a>@endfeature
        @feature('sk.voucher_download')<a href="{{ route('vouchers.mine') }}" class="m-tile"><span class="bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-200"><x-icon name="ticket" /></span>{{ __('ভাউচার') }}</a>@endfeature
        @feature('sk.orders')<a href="{{ route('orders.index') }}" class="m-tile"><span class="bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-200"><x-icon name="clipboard-list" /></span>{{ __('অর্ডার') }}</a>@endfeature
    </div>

    {{-- চলমান কিস্তি প্ল্যান --}}
    @if ($plan && $F::on('sk.installments'))
        @php $deg = $plan->inst_total ? (int) round($plan->inst_paid / $plan->inst_total * 360) : 0; @endphp
        <a href="{{ route('installments.show', $plan) }}" class="m-card flex items-center gap-4">
            <span class="m-ring" style="background: conic-gradient(#fbbf24 {{ $deg }}deg, rgb(148 163 184 / .25) 0)"><b>{{ $plan->inst_paid }}/{{ $plan->inst_total }}</b></span>
            <span class="flex-1 min-w-0">
                <span class="block font-extrabold text-slate-900 dark:text-white">{{ __('চলমান কিস্তি প্ল্যান') }}</span>
                <span class="block text-xs text-slate-500 dark:text-slate-400 truncate">{{ $plan->order?->order_no }} · {{ __('বাকি') }} ৳{{ number_format((float) $plan->remaining()) }}</span>
            </span>
            <span class="m-chip-gold">৳{{ number_format((float) $plan->daily_amount) }}</span>
        </a>
    @endif

    {{-- আপনার জন্য পণ্য --}}
    @if ($forYou->isNotEmpty())
        <div>
            <div class="flex items-center justify-between mb-2">
                <div class="font-extrabold text-slate-900 dark:text-white">{{ __('আপনার জন্য পণ্য') }}</div>
                <a href="{{ route('catalog') }}" class="text-xs font-bold text-brand-600 dark:text-brand-300">{{ __('সব দেখুন') }}</a>
            </div>
            <div class="flex gap-2.5 overflow-x-auto snap-x pb-1 -mx-4 px-4 scroll-thin">
                @foreach ($forYou as $p)
                    <a href="{{ route('catalog', ['q' => $p->name]) }}" class="m-prod">
                        <x-product-gallery :urls="$p->imageUrls()" :alt="$p->name" :size="$p->imgSize()" :fit="$p->img_fit" class="block" />
                        <span class="mt-2 block text-[12px] font-bold text-slate-800 dark:text-slate-100 line-clamp-2 leading-snug">{{ $p->name }}</span>
                        <span class="mt-1 flex items-center gap-1.5"><b class="text-sm text-brand-600 dark:text-amber-300">৳{{ number_format((float) $p->salePrice()) }}</b>@if ($p->originalPrice())<s class="text-[10px] text-slate-400">৳{{ number_format((float) $p->originalPrice()) }}</s>@endif</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
</div>

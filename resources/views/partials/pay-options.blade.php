{{--
| পেমেন্ট অপশন (ওয়ালেট টপআপ, কিস্তি পরিশোধ, অর্ডারের বাকি পেমেন্ট — তিন জায়গায় একই ডিজাইন)
| @include('partials.pay-options', [
|     'actions' => ['online' => url, 'manual' => url, 'wallet' => url],  // যেগুলো দেবেন শুধু সেগুলো দেখাবে
|     'amount' => null বা ফিক্সড টাকা (null = দোকানদার নিজে লিখবে),
|     'min' => .., 'max' => .., 'presets' => [500, 1000], 'extra' => '<input hidden>' (ঐচ্ছিক), 'walletBalance' => ..,
|     'gateways' => PaymentService::onlineGateways(), 'manualMethods' => PaymentMethod::active()->get(),
| ])
--}}
@php
    $actions = array_filter([
        'online' => ! empty($gateways) ? ($actions['online'] ?? null) : null,
        'manual' => $manualMethods->isNotEmpty() ? ($actions['manual'] ?? null) : null,
        'wallet' => $actions['wallet'] ?? null,
    ]);
    $first = old('method', array_key_first($actions));
    $presets = $presets ?? [];
@endphp
@if (! $actions)
    <div class="alert alert-warn"><x-icon name="triangle-alert" class="w-5 h-5" /><div>{{ __('এখন কোনো পেমেন্ট মাধ্যম চালু নেই। শপে যোগাযোগ করুন।') }}</div></div>
@else
<form method="POST" :action="actions[m]" enctype="multipart/form-data" class="space-y-4"
      x-data="{ m: '{{ $first }}', actions: {{ Js::from($actions) }}, amount: '{{ old('amount', $amount ?? '') }}', method: '{{ old('payment_method_id') }}', gateway: '{{ old('online_gateway', array_key_first($gateways ?? []) ?? '') }}', busy: false }"
      @submit="busy = true">
    @csrf
    <input type="hidden" name="method" :value="m">
    {!! $extra ?? '' !!}
    <div class="grid grid-cols-{{ count($actions) }} gap-2">
        @foreach (['online' => ['credit_card', __('অনলাইন')], 'manual' => ['mobile_phone', __('বিকাশ/নগদ/ব্যাংক')], 'wallet' => ['purse', __('ওয়ালেট')]] as $k => [$ic, $lb])
            @if (isset($actions[$k]))
                <button type="button" @click="m = '{{ $k }}'" class="rounded-2xl border-2 px-2 py-3 text-center transition" :class="m === '{{ $k }}' ? 'border-brand-500 bg-brand-50 dark:bg-brand-500/10' : 'border-slate-200 dark:border-white/10'">
                    <x-i3d :name="$ic" class="w-8 h-8 mx-auto" /><div class="text-xs font-bold mt-1">{{ $lb }}</div>
                    @if ($k === 'wallet' && isset($walletBalance))<div class="text-[10px] text-slate-500">৳{{ number_format((float) $walletBalance, 2) }}</div>@endif
                </button>
            @endif
        @endforeach
    </div>

    @if (($amount ?? null) === null)
        <div>
            <label class="label">{{ __('টাকার পরিমাণ') }} @if (isset($min))<span class="text-xs font-normal text-slate-500">(৳{{ number_format((float) $min) }} – ৳{{ number_format((float) $max) }})</span>@endif</label>
            @if ($presets)<div class="flex flex-wrap gap-2 mb-2">@foreach ($presets as $a)<button type="button" @click="amount = {{ $a }}" :class="amount == {{ $a }} && 'border-brand-500! bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-200'" class="btn btn-sm py-2!">৳{{ number_format($a) }}</button>@endforeach</div>@endif
            <input type="number" step="0.01" name="amount" x-model="amount" @if (isset($min)) min="{{ $min }}" @endif @if (isset($max)) max="{{ $max }}" @endif class="input text-lg font-bold" required>
            @error('amount')<div class="err">{{ $message }}</div>@enderror
        </div>
    @else
        <input type="hidden" name="amount" value="{{ $amount }}">
    @endif

    <div x-show="m === 'online'" x-cloak class="space-y-2">
        @foreach ($gateways ?? [] as $gk => $gl)
            <label class="flex items-center gap-3 rounded-xl border-2 px-3 py-2.5 cursor-pointer" :class="gateway === '{{ $gk }}' ? 'border-brand-500' : 'border-slate-200 dark:border-white/10'">
                <input type="radio" name="online_gateway" value="{{ $gk }}" x-model="gateway" class="check">
                <img src="{{ \App\Services\PaymentService::gatewayLogo($gk) }}" alt="" class="h-7 w-10 object-contain">
                <span class="text-sm font-semibold">{{ __($gl) }}@if ($fn = \App\Support\GatewayCatalog::feeNote($gk))<span class="block text-[11px] font-normal text-slate-500">{{ $fn }}</span>@endif</span>
            </label>
        @endforeach
    </div>

    <div x-show="m === 'manual'" x-cloak class="space-y-3">
        <div class="grid sm:grid-cols-2 gap-2">
            @foreach ($manualMethods as $pm)
                <label class="flex items-center gap-3 rounded-xl border-2 p-2.5 cursor-pointer" :class="method == '{{ $pm->id }}' ? 'border-brand-500 bg-brand-50/50 dark:bg-brand-500/10' : 'border-slate-200 dark:border-white/10'">
                    <input type="radio" name="payment_method_id" value="{{ $pm->id }}" x-model="method" class="sr-only" :disabled="m !== 'manual'">
                    <span class="w-10 h-10 rounded-lg grid place-items-center shrink-0" style="background: {{ $pm->color() }}18">@if ($pm->logoUrl())<img src="{{ $pm->logoUrl() }}" alt="" class="w-8 h-8 object-contain">@else<x-i3d :name="$pm->kind === 'bank' ? 'bank' : 'mobile_phone'" class="w-7 h-7" />@endif</span>
                    <span class="min-w-0"><span class="block text-sm font-bold truncate">{{ $pm->name }}</span><span class="block font-mono text-sm font-bold" style="color: {{ $pm->color() }}">{{ $pm->account_number }}</span></span>
                </label>
            @endforeach
        </div>
        @foreach ($manualMethods as $pm)
            @if ($pm->instructions || $pm->imageUrl() || $pm->account_name || $pm->bank_name)
                <div x-show="method == '{{ $pm->id }}'" class="rounded-xl bg-slate-50 dark:bg-white/[.03] p-3 text-sm space-y-1">
                    @if ($pm->account_name)<div>{{ __('অ্যাকাউন্টের নাম:') }} <b>{{ $pm->account_name }}</b></div>@endif
                    @if ($pm->bank_name)<div>{{ $pm->bank_name }}@if ($pm->branch), {{ $pm->branch }}@endif @if ($pm->routing_no) · {{ __('রাউটিং:') }} {{ $pm->routing_no }}@endif</div>@endif
                    @if ($pm->instructions)<div class="whitespace-pre-line text-slate-600 dark:text-slate-300">{{ $pm->instructions }}</div>@endif
                    @if ($pm->imageUrl())<img src="{{ $pm->imageUrl() }}" alt="" class="max-h-48 rounded-lg" loading="lazy">@endif
                </div>
            @endif
        @endforeach
        <div class="grid sm:grid-cols-2 gap-2">
            <input name="trx_id" value="{{ old('trx_id') }}" class="input font-mono uppercase" placeholder="{{ __('ট্রানজ্যাকশন আইডি (TrxID) *') }}" maxlength="40" :required="m === 'manual'" :disabled="m !== 'manual'">
            <input name="sender_number" value="{{ old('sender_number') }}" class="input" placeholder="{{ __('যে নম্বর থেকে পাঠিয়েছেন') }}" maxlength="40" :disabled="m !== 'manual'">
        </div>
        <label class="flex items-center gap-3 rounded-xl border-2 border-dashed border-slate-300 dark:border-white/15 px-3 py-2.5 cursor-pointer" x-data="filePreview()">
            <x-i3d name="receipt" class="w-7 h-7" /><span class="text-sm text-slate-500 truncate" x-text="name || {{ Js::from(__('স্ক্রিনশট / রসিদ (ছবি বা PDF)')) }}"></span>
            <input type="file" name="proof" accept="image/*,application/pdf" class="sr-only" @change="pick" :disabled="m !== 'manual'">
        </label>
        @foreach (['trx_id', 'payment_method_id', 'proof'] as $f)@error($f)<div class="err">{{ $message }}</div>@enderror @endforeach
    </div>

    <button class="btn-primary w-full py-3!" :disabled="busy || (m === 'manual' && !method)">
        <span x-show="m === 'online'">{{ __('পেমেন্ট করুন') }} <x-icon name="arrow-right" class="w-4 h-4 inline" /></span>
        <span x-show="m === 'manual'">{{ __('তথ্য জমা দিন') }}</span>
        <span x-show="m === 'wallet'">{{ __('ওয়ালেট থেকে দিন') }}</span>
    </button>
</form>
@endif

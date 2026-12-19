{{-- v5.0: অর্ডারের ভাউচার তালিকা — ইনভয়েস + ক্রেডিট এগ্রিমেন্ট, প্রতিটির PDF ডাউনলোড ও প্রিন্ট।
     @include('partials.voucher-list', ['vouchers' => $order->vouchers, 'route' => 'admin.vouchers.download']) --}}
@forelse ($vouchers->sortBy(fn ($v) => [$v->kind === 'agreement' ? 1 : 0, -$v->version]) as $v)
    <div class="flex items-center justify-between gap-2 py-1.5 border-b border-slate-100 dark:border-white/5 {{ $v->is_current ? '' : 'opacity-60' }}">
        <div class="min-w-0">
            <span class="badge {{ $v->isAgreement() ? 'bg-violet-100 text-violet-700' : 'bg-emerald-100 text-emerald-700' }}">{{ $v->kindLabel() }}</span>
            <span class="font-medium">{{ $v->voucher_no }}</span> @if ($v->is_current)<span class="text-xs text-brand-600 dark:text-brand-300">{{ __('(বর্তমান)') }}</span>@endif
            <div class="text-xs text-slate-500">{{ $v->generated_at->format('d/m/Y H:i') }}</div>
        </div>
        <div class="flex gap-1 shrink-0">
            <a href="{{ route($route, $v) }}" class="btn btn-sm"><x-icon name="download" class="w-4 h-4" /> PDF</a>
            <a href="{{ route($route, [$v, 'inline' => 1]) }}" target="_blank" class="btn btn-sm"><x-icon name="printer" class="w-4 h-4" /> {{ __('প্রিন্ট') }}</a>
        </div>
    </div>
@empty <div class="text-slate-500">{{ __('ভাউচার নেই') }}</div> @endforelse

{{--
| সাপোর্ট টিকেটের চ্যাট (দোকানদার ও স্টাফ দুই পাশেই একই ডিজাইন)।
| $ticket, $replyRoute, $me (বর্তমান ইউজার) লাগে।
--}}
<div class="card p-0! overflow-hidden">
    <div class="max-h-[60vh] overflow-y-auto p-5 space-y-4 bg-slate-50/50 dark:bg-white/[.01]" x-init="$el.scrollTop = $el.scrollHeight">
        @foreach ($ticket->messages as $m)
            @php $mine = $m->user_id === $me->id; $staff = ! $m->user?->isShopkeeper(); @endphp
            <div class="flex gap-3 {{ $mine ? 'flex-row-reverse' : '' }}">
                <span class="w-9 h-9 shrink-0 rounded-full grid place-items-center text-sm font-bold text-white {{ $staff ? 'bg-linear-to-br from-brand-500 to-violet-600' : 'bg-linear-to-br from-emerald-400 to-teal-600' }}">{{ mb_substr($m->user?->name ?? '?', 0, 1) }}</span>
                <div class="max-w-[80%] {{ $mine ? 'text-right' : '' }}">
                    <div class="text-xs text-slate-500 mb-1">
                        <b class="text-slate-700 dark:text-slate-300">{{ $m->user?->name }}</b>
                        @if ($staff)<span class="badge bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-200 py-0! px-1.5! text-[10px]!">{{ $m->user?->isAdmin() ? __('অ্যাডমিন') : __('শপ ম্যানেজার') }}</span>@endif
                        · {{ $m->created_at->format('d/m/Y h:i A') }}
                    </div>
                    <div class="inline-block text-left rounded-2xl px-4 py-3 text-sm whitespace-pre-line {{ $mine ? 'bg-linear-to-r from-brand-600 to-violet-600 text-white rounded-tr-sm' : 'bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-white/10 text-slate-700 dark:text-slate-200 rounded-tl-sm' }}">{{ $m->body }}</div>
                </div>
            </div>
        @endforeach
    </div>
    @if ($ticket->status !== 'closed' || ! $me->isShopkeeper())
        <form method="POST" action="{{ $replyRoute }}" class="border-t border-slate-100 dark:border-white/[.06] p-4 flex items-end gap-3">
            @csrf
            <textarea name="body" rows="2" class="input flex-1" maxlength="3000" placeholder="{{ __('উত্তর লিখুন...') }}" required></textarea>
            <button class="btn-primary h-12"><x-icon name="send" class="w-4 h-4" /> <span class="hidden sm:inline">{{ __('পাঠান') }}</span></button>
        </form>
    @else
        <div class="border-t border-slate-100 dark:border-white/[.06] p-4 text-center text-sm text-slate-500">{{ __('এই টিকেট বন্ধ হয়ে গেছে। নতুন টিকেট খুলুন।') }}</div>
    @endif
</div>

{{-- মাস বা যেকোনো তারিখ বাছাই (রিপোর্ট পেজগুলোর উপরে) --}}
<form class="card flex flex-wrap items-end gap-2">
    <div><label class="label">{{ __('মাস') }}</label><input type="month" name="month" value="{{ request('month', $from->format('Y-m')) }}" class="input"></div>
    <div class="text-xs text-slate-400 pb-3">{{ __('অথবা') }}</div>
    <div><label class="label">{{ __('শুরু') }}</label><input type="date" name="from" value="{{ request('from') }}" class="input"></div>
    <div><label class="label">{{ __('শেষ') }}</label><input type="date" name="to" value="{{ request('to') }}" class="input"></div>
    <button class="btn-primary"><x-icon name="funnel" class="w-4 h-4" /> {{ __('দেখুন') }}</button>
    @isset($printUrl)<a href="{{ $printUrl }}" target="_blank" class="btn ms-auto"><x-icon name="printer" class="w-4 h-4" /> {{ __('প্রিন্ট / PDF') }}</a>@endisset
</form>

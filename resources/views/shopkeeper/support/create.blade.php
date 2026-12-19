{{-- দোকানদার → নতুন সাপোর্ট টিকেট। টিকেট যায় তার শপের ম্যানেজার + সুপার অ্যাডমিনের কাছে। --}}
@extends('layouts.shop')
@section('title', __('নতুন টিকেট'))
@section('subtitle', __('সমস্যাটা বিস্তারিত লিখুন — উত্তর এলে নোটিফিকেশনে দেখবেন'))
@section('actions')
    <a href="{{ route('support.index') }}" class="btn"><x-icon name="arrow-left" class="w-4 h-4" /> {{ __('সব টিকেট') }}</a>
@endsection
@section('content')
<form method="POST" action="{{ route('support.store') }}" class="card max-w-3xl space-y-5">
    @csrf
    <div>
        <label class="label">{{ __('বিষয়') }} *</label>
        <input name="subject" value="{{ old('subject') }}" class="input" maxlength="150" placeholder="{{ __('যেমন: অর্ডার এখনো ডেলিভারি হয়নি') }}" required>
    </div>
    <div class="grid sm:grid-cols-2 gap-4">
        <div>
            <label class="label">{{ __('ধরন') }} *</label>
            <select name="category" class="input" required>
                @foreach ($categories as $key => $label)<option value="{{ $key }}" @selected(old('category') === $key)>{{ __($label) }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="label">{{ __('গুরুত্ব') }}</label>
            <div class="grid grid-cols-2 gap-2">
                @foreach (['normal' => ['circle-dot', __('সাধারণ')], 'urgent' => ['triangle-alert', __('জরুরি')]] as $key => [$icon, $label])
                    <label class="flex items-center justify-center gap-2 rounded-xl border border-slate-200 dark:border-white/10 py-2.5 text-sm font-semibold cursor-pointer has-checked:border-brand-500 has-checked:bg-brand-50 has-checked:text-brand-700 dark:has-checked:bg-brand-500/10 dark:has-checked:text-brand-200">
                        <input type="radio" name="priority" value="{{ $key }}" class="sr-only" @checked(old('priority', 'normal') === $key)> <x-icon :name="$icon" class="w-4 h-4" /> {{ $label }}
                    </label>
                @endforeach
            </div>
        </div>
    </div>
    <div>
        <label class="label">{{ __('বিস্তারিত') }} *</label>
        <textarea name="body" rows="6" class="input" maxlength="3000" placeholder="{{ __('অর্ডার নং, তারিখ, কী সমস্যা হয়েছে লিখুন...') }}" required>{{ old('body') }}</textarea>
    </div>
    <div class="flex justify-end">
        <button class="btn-primary"><x-icon name="send" class="w-4 h-4" /> {{ __('টিকেট পাঠান') }}</button>
    </div>
</form>
@endsection

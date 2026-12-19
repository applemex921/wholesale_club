{{-- রিপোর্টের তালিকা --}}
@extends('layouts.admin')
@section('title', __('রিপোর্ট'))
@section('content')
<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
    @foreach ($reports as $key => $label)
        <a href="{{ route('admin.reports.show', $key) }}" class="card hover:border-brand-300">
            <div class="font-semibold flex items-center gap-2"><x-icon name="chart-column" class="w-5 h-5 text-brand-500" /> {{ __($label) }}</div><div class="text-xs text-slate-500 mt-1">{{ __('দেখুন ও CSV/Excel এ এক্সপোর্ট করুন') }}</div>
        </a>
    @endforeach
</div>
@endsection

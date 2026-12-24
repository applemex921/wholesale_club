{{-- শর্তাবলী / প্রাইভেসি পলিসি (পাবলিক পেজ)। লেখা বদলাতে: সুপার অ্যাডমিন → সেটআপ → শর্তাবলী --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>@include('partials.head')</head>
<body class="min-h-screen py-10 px-4">
@include('partials.body-start')
<div class="max-w-3xl mx-auto space-y-5">
    <a href="{{ url('/') }}" class="flex items-center gap-3"><img src="{{ \App\Support\Brand::logo() }}" alt="" class="w-12 h-12 object-contain"><span class="font-extrabold text-lg">{{ \App\Support\Brand::name() }}</span></a>
    <div class="card space-y-4">
        <h1 class="page-title">{{ $title }}</h1>
        @if ($version)<span class="badge bg-brand-50 text-brand-700">{{ __('ভার্সন') }} {{ $version }}</span>@endif
        <div class="whitespace-pre-line leading-relaxed text-slate-700 dark:text-slate-300">{{ $text }}</div>
    </div>
    <div class="text-center text-sm"><a href="{{ route('terms') }}" class="link-more">{{ __('শর্তাবলী') }}</a> · <a href="{{ route('privacy') }}" class="link-more">{{ __('প্রাইভেসি পলিসি') }}</a></div>
</div>
</body>
</html>

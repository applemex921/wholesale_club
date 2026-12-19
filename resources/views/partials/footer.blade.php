{{-- পেজের নিচের ফুটার (লোগো + কপিরাইট + শর্তাবলী লিংক) --}}
<footer class="px-4 sm:px-6 lg:px-8 pb-8 pt-2 flex flex-col sm:flex-row items-center justify-center gap-x-4 gap-y-1 text-xs text-slate-500">
    <span class="inline-flex items-center gap-2"><img src="{{ \App\Support\Brand::logo() }}" alt="" class="w-6 h-6 object-contain" loading="lazy"> © {{ date('Y') }} {{ \App\Support\Brand::name() }}</span>
    <span class="hidden sm:inline text-slate-300 dark:text-slate-700">•</span>
    <span><a href="{{ route('terms') }}" class="hover:text-brand-600">{{ __('শর্তাবলী') }}</a> · <a href="{{ route('privacy') }}" class="hover:text-brand-600">{{ __('প্রাইভেসি') }}</a></span>
</footer>

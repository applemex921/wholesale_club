{{-- ড্যাশবোর্ড স্লাইডার ব্যানার (সুপার অ্যাডমিন)। উপরে স্লাইডের সময়, নিচে সব ব্যানার। --}}
@extends('layouts.admin')
@section('title', __('ব্যানার স্লাইডার'))
@section('subtitle', __('হোম পেজ ও ড্যাশবোর্ডের অটো-স্লাইড ব্যানার — যত খুশি যোগ করুন, প্রতিটি সারা বাংলাদেশ বা নির্দিষ্ট জেলা/থানা/শপের জন্য'))
@section('actions')<a href="{{ route('admin.banners.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4" /> {{ __('নতুন ব্যানার') }}</a>@endsection
@section('content')
<form method="POST" action="{{ route('admin.banners.settings') }}" class="card flex flex-wrap items-end gap-4">
    @csrf
    <x-i3d name="alarm_clock" class="w-12 h-12" />
    <div>
        <label class="label">{{ __('প্রতিটি স্লাইড কত সেকেন্ড দেখাবে') }}</label>
        <div class="flex items-center gap-2"><input type="number" name="banner_interval" value="{{ $interval }}" min="2" max="60" class="input w-28" required><span class="text-sm text-slate-500">{{ __('সেকেন্ড') }}</span></div>
    </div>
    <label class="flex items-center gap-2 text-sm pb-3"><input type="checkbox" name="banner_show_welcome" value="1" class="check" @checked($showWelcome)> {{ __('প্রথম স্লাইডে স্বাগতম ব্যানার (লোগো + আজকের সংখ্যা) দেখাবে') }}</label>
    <button class="btn-primary ml-auto"><x-icon name="save" class="w-4 h-4" /> {{ __('সেভ') }}</button>
</form>

<div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-5">
    @forelse ($banners as $b)
        <div class="card p-0! overflow-hidden flex flex-col">
            <div class="relative h-36 banner-theme-{{ $b->theme }} text-white p-4 overflow-hidden">
                @if ($b->imageUrl())<img src="{{ $b->imageUrl() }}" alt="" class="absolute inset-0 w-full h-full object-cover" loading="lazy"><div class="absolute inset-0 bg-linear-to-r from-black/55 to-transparent"></div>@endif
                <div class="relative">
                    <div class="font-extrabold text-lg leading-tight line-clamp-2">{{ $b->title }}</div>
                    <div class="text-xs text-white/80 mt-1 line-clamp-2">{{ $b->subtitle }}</div>
                    @if ($b->button_text)<span class="mt-2 inline-block rounded-lg bg-white text-slate-900 text-xs font-bold px-2.5 py-1">{{ $b->button_text }}</span>@endif
                </div>
            </div>
            <div class="p-4 text-sm space-y-2 flex-1">
                <div class="flex flex-wrap gap-1.5">
                    <span class="badge bg-slate-100 text-slate-700 dark:bg-white/5 dark:text-slate-300">{{ \App\Models\Banner::audienceLabels()[$b->audience] ?? $b->audience }}</span>
                    <span class="badge {{ $b->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' }} badge-dot">{{ $b->is_active ? __('চালু') : __('বন্ধ') }}</span>
                    <span class="badge bg-slate-100 text-slate-600 dark:bg-white/5">#{{ $b->sort }}</span>
                    <span class="badge bg-sky-100 text-sky-700">{{ ['dashboard' => __('ড্যাশবোর্ড'), 'home' => __('হোম পেজ'), 'both' => __('হোম + ড্যাশবোর্ড')][$b->placement] ?? $b->placement }}</span>
                    <span class="badge {{ $b->isNationwide() ? 'bg-emerald-50 text-emerald-700' : 'bg-violet-100 text-violet-700' }}"><x-icon name="map-pin" class="w-3 h-3" /> {{ $b->areaLabel() }}</span>
                </div>
                @if ($b->starts_at || $b->ends_at)<div class="text-xs text-slate-500">{{ $b->starts_at?->format('d/m/Y') ?? '…' }} → {{ $b->ends_at?->format('d/m/Y') ?? '…' }}</div>@endif
            </div>
            <div class="px-4 pb-4 flex gap-2">
                <a href="{{ route('admin.banners.edit', $b) }}" class="btn btn-sm"><x-icon name="pencil" class="w-3.5 h-3.5" /> {{ __('এডিট') }}</a>
                <form method="POST" action="{{ route('admin.banners.toggle', $b) }}">@csrf<button class="btn btn-sm">{{ $b->is_active ? __('বন্ধ করুন') : __('চালু করুন') }}</button></form>
                <form method="POST" action="{{ route('admin.banners.destroy', $b) }}" class="ml-auto">@csrf @method('DELETE')<button class="btn btn-sm text-rose-600" onclick="return confirm({{ Js::from(__('ডিলিট?')) }})"><x-icon name="trash-2" class="w-3.5 h-3.5" /></button></form>
            </div>
        </div>
    @empty
        <div class="col-span-full card text-center py-14">
            <x-i3d name="megaphone" class="w-16 h-16 mx-auto" />
            <div class="mt-3 font-semibold">{{ __('এখনো কোনো ব্যানার নেই') }}</div>
            <div class="text-sm text-slate-500">{{ __('অফার, নোটিশ বা নতুন প্রোডাক্টের ব্যানার যোগ করুন।') }}</div>
            <a href="{{ route('admin.banners.create') }}" class="btn-primary mt-4">{{ __('+ নতুন ব্যানার') }}</a>
        </div>
    @endforelse
</div>
{{ $banners->links() }}
@endsection

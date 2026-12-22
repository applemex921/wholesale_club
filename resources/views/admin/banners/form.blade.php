{{-- ব্যানার তৈরি/এডিট। ছবি দিলে ছবির উপর লেখা; ছবি না দিলে বাছাই করা রঙের গ্রেডিয়েন্ট। --}}
@extends('layouts.admin')
@section('title', $banner->exists ? __('ব্যানার এডিট') : __('নতুন ব্যানার'))
@section('content')
<form method="POST" action="{{ $banner->exists ? route('admin.banners.update', $banner) : route('admin.banners.store') }}" enctype="multipart/form-data"
      class="grid lg:grid-cols-[1fr_420px] gap-5 items-start" x-data="{ title: @js(old('title', $banner->title)), sub: @js(old('subtitle', $banner->subtitle)), btn: @js(old('button_text', $banner->button_text)), theme: @js(old('theme', $banner->theme)), img: @js($banner->imageUrl()), side: @js(old('side_mode', $banner->side_logo === 'site' || $banner->side_logo === null ? 'site' : ($banner->side_logo === '' ? 'none' : 'custom'))), sideImg: @js($banner->sideLogoPath() ? $banner->sideLogoUrl() : null), siteLogo: @js(\App\Support\Brand::logo()), app: @js((bool) old('show_app_button', $banner->show_app_button ?? true)) }">
    @csrf @if ($banner->exists) @method('PUT') @endif
    <div class="card grid sm:grid-cols-2 gap-4">
        <div class="sm:col-span-2"><label class="label">{{ __('শিরোনাম *') }}</label><input name="title" x-model="title" class="input" required maxlength="150">@error('title')<div class="err">{{ $message }}</div>@enderror</div>
        <div class="sm:col-span-2"><label class="label">{{ __('ছোট বর্ণনা') }}</label><textarea name="subtitle" x-model="sub" rows="2" class="input" maxlength="300"></textarea></div>
        <div><label class="label">{{ __('বাটনের লেখা') }}</label><input name="button_text" x-model="btn" class="input" maxlength="40" placeholder="{{ __('এখনই দেখুন') }}"></div>
        <div><label class="label">{{ __('বাটনের লিংক') }}</label><input name="link_url" value="{{ old('link_url', $banner->link_url) }}" class="input" placeholder="/products">@error('link_url')<div class="err">{{ $message }}</div>@enderror</div>
        <div><label class="label">{{ __('কাকে দেখাবে') }}</label>
            <select name="audience" class="input">@foreach (\App\Models\Banner::audienceLabels() as $k => $v)<option value="{{ $k }}" @selected(old('audience', $banner->audience) === $k)>{{ $v }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('কোথায় দেখাবে') }}</label>
            <select name="placement" class="input">@foreach (['dashboard' => __('লগইনের পরে ড্যাশবোর্ডে'), 'home' => __('শুধু হোম পেজে (লগইন ছাড়া)'), 'both' => __('হোম পেজ + ড্যাশবোর্ড দুই জায়গায়')] as $k => $v)<option value="{{ $k }}" @selected(old('placement', $banner->placement ?? 'dashboard') === $k)>{{ $v }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('সিরিয়াল (ছোট আগে)') }}</label><input type="number" name="sort" value="{{ old('sort', $banner->sort) }}" class="input" min="0"></div>
        <div><label class="label">{{ __('শুরু (ঐচ্ছিক)') }}</label><input type="datetime-local" name="starts_at" value="{{ old('starts_at', $banner->starts_at?->format('Y-m-d\TH:i')) }}" class="input"></div>
        <div><label class="label">{{ __('শেষ (ঐচ্ছিক)') }}</label><input type="datetime-local" name="ends_at" value="{{ old('ends_at', $banner->ends_at?->format('Y-m-d\TH:i')) }}" class="input">@error('ends_at')<div class="err">{{ $message }}</div>@enderror</div>
        <div class="sm:col-span-2"><label class="label">{{ __('রং (ছবি না দিলে)') }}</label>
            <div class="flex flex-wrap gap-2">@foreach (\App\Models\Banner::THEMES as $t)
                <label class="cursor-pointer"><input type="radio" name="theme" value="{{ $t }}" x-model="theme" class="sr-only"><span class="block w-14 h-9 rounded-lg banner-theme-{{ $t }} ring-offset-2 dark:ring-offset-slate-900" :class="theme === '{{ $t }}' && 'ring-2 ring-brand-500'"></span></label>
            @endforeach</div></div>
        <div class="sm:col-span-2" x-data="filePreview()">
            <label class="label">{{ __('ব্যানারের ছবি (ঐচ্ছিক, 1600×500 ভালো দেখায়, সর্বোচ্চ ৪ MB)') }}</label>
            <input type="file" name="image" accept="image/*" class="input" @change="pick($event); img = url">
            @error('image')<div class="err">{{ $message }}</div>@enderror
            @if ($banner->image_path)<label class="flex items-center gap-2 text-sm mt-2"><input type="checkbox" name="remove_image" value="1" class="check"> {{ __('বর্তমান ছবি মুছে ফেলুন') }}</label>@endif
        </div>
        {{-- v5.2: ব্যানারের ডান পাশে লোগো/ছবি (হোম পেজ ও সব প্যানেলের ব্যানারে দেখায়) --}}
        <div class="sm:col-span-2 rounded-2xl border border-slate-200 dark:border-white/10 p-4 space-y-3">
            <label class="label mb-0!">{{ __('ব্যানারের ডান পাশে লোগো / ছবি') }}</label>
            <div class="flex flex-wrap gap-4 text-sm">
                @foreach (['site' => __('সাইটের লোগো'), 'custom' => __('নিজের ছবি / লোগো আপলোড'), 'none' => __('কিছু না')] as $k => $v)
                    <label class="flex items-center gap-2 cursor-pointer"><input type="radio" name="side_mode" value="{{ $k }}" x-model="side" class="check"> {{ $v }}</label>
                @endforeach
            </div>
            <div x-show="side === 'custom'" x-cloak x-data="filePreview()">
                <input type="file" name="side_image" accept="image/*" class="input" @change="pick($event); sideImg = url">
                <p class="text-xs text-slate-500 mt-1">{{ __('স্বচ্ছ (transparent) PNG লোগো সবচেয়ে সুন্দর দেখায়। সাদা কোনা থাকলে নিজে থেকেই বাদ যায়। সর্বোচ্চ ৪ MB।') }}</p>
                @error('side_image')<div class="err">{{ $message }}</div>@enderror
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="show_app_button" value="1" class="check" x-model="app"> {{ __('"অ্যাপ নিন" বাটন দেখাবে (চাপলে হেডারের অ্যাপ নিন পপআপ খুলবে; অ্যাপের ভেতরে কখনো দেখায় না)') }}</label>
        </div>
        <div class="sm:col-span-2">@include('partials.area-picker', ['model' => $banner])
            <p class="text-xs text-slate-500 mt-1">{{ __('উদাহরণ: ৬৪ জেলার জন্য ৬৪টা ব্যানার বানিয়ে প্রতিটিতে একটা করে জেলা বাছাই করুন। হোম পেজে (লগইন ছাড়া) শুধু "সারা বাংলাদেশ" ব্যানার দেখায়।') }}</p></div>
        <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" name="is_active" value="1" class="check" @checked(old('is_active', $banner->is_active))> {{ __('চালু') }}</label>
        <div class="sm:col-span-2 flex gap-2"><button class="btn-primary">{{ __('সেভ') }}</button><a href="{{ route('admin.banners.index') }}" class="btn">{{ __('বাতিল') }}</a></div>
    </div>
    <div class="lg:sticky lg:top-24 space-y-2">
        <div class="text-sm font-semibold text-slate-500">{{ __('প্রিভিউ') }}</div>
        <div class="relative h-48 rounded-3xl overflow-hidden text-white p-6" :class="'banner-theme-' + theme">
            <template x-if="img"><div><img :src="img" class="absolute inset-0 w-full h-full object-cover" alt=""><div class="absolute inset-0 bg-linear-to-r from-black/60 to-transparent"></div></div></template>
            <div class="relative max-w-[62%]">
                <div class="text-xl font-extrabold leading-tight" x-text="title || {{ Js::from(__('শিরোনাম')) }}"></div>
                <div class="text-sm text-white/80 mt-1" x-text="sub"></div>
                <div class="mt-3 flex flex-wrap gap-2">
                    <span x-show="btn" class="inline-block rounded-xl bg-white text-slate-900 text-xs font-bold px-3 py-1.5" x-text="btn"></span>
                    <span x-show="app" class="inline-block rounded-xl bg-white/20 border border-white/30 text-xs font-bold px-3 py-1.5">{{ __('অ্যাপ নিন') }}</span>
                </div>
            </div>
            <img x-show="side !== 'none' && (side === 'site' || sideImg)" :src="side === 'site' ? siteLogo : sideImg" alt="" class="absolute right-5 top-1/2 -translate-y-1/2 w-28 h-28 object-contain drop-shadow-2xl">
        </div>
    </div>
</form>
@endsection

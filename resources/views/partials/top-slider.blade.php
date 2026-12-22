{{--
|--------------------------------------------------------------------------
| ড্যাশবোর্ডের সবচেয়ে উপরের স্লাইডার ব্যানার (তিন ড্যাশবোর্ডেই একই ফাইল)
|--------------------------------------------------------------------------
| স্লাইড ১ = "স্বাগতম" ব্যানার: লোগো + 3D আইকন + আজকের লাইভ সংখ্যা।
|           সুপার অ্যাডমিন → মার্কেটিং → ব্যানার পেজ থেকে বন্ধ করা যায় (banner_show_welcome)।
| বাকি স্লাইড = সুপার অ্যাডমিনের যোগ করা ব্যানার (admin/banners), যত খুশি — v5.0: শুধু এই ইউজারের এলাকার (জেলা/থানা/শপ) + সারা বাংলাদেশের।
| কত সেকেন্ড পরপর বদলাবে → banner_interval সেটিং। মোবাইলে আঙুল দিয়ে সোয়াইপ করা যায়।
|
| @include('partials.top-slider', [
|     'role'    => Banner::AUDIENCES এর একটা (shopkeeper, shop_manager, admin, field, zonal_manager, delivery_man, supplier),
|     'feature' => 'sk.w_banners' | 'mg.w_banners' | null,
|     'welcome' => ['bg' => 'গ্রেডিয়েন্ট ক্লাস', 'chip' => '...', 'title' => '...', 'sub' => '...',
|                   'pills' => [[মান, লেবেল], ...], 'buttons' => [[url, লেখা, 'light'|'glass'], ...],
|                   'icons' => [৪টা 3D আইকনের নাম]],
| ])
--}}
@php
    use App\Models\Banner;
    use App\Models\Setting;
    use App\Support\Features;

    $role = $role ?? null;
    $feature = $feature ?? null;
    $welcome = $welcome ?? [];
    $showWelcome = ! empty($welcome) && Setting::enabled('banner_show_welcome'); // স্বাগতম স্লাইড শুধু যেখানে দেওয়া আছে
    $banners = ($role && (! $feature || Features::on($feature)))
        ? Banner::query()->liveFor($role)->forArea(\App\Support\Area::of(auth()->user()))->limit(20)->get() // v5.0: এলাকাভিত্তিক
        : collect();
    $count = ($showWelcome ? 1 : 0) + $banners->count();
    $interval = (int) Setting::get('banner_interval', 5);
    // "অ্যাপ নিন" বাটন শুধু তখনই, যখন হেডারের Get App বাটন আছে (কিছু সেট করা আছে, আর অ্যাপের ভেতরে না)
    $ga = \App\Support\Brand::app();
    $hasApp = $ga['enabled'] && ($ga['apk'] || $ga['playstore'] || $ga['kit'])
        && Features::on(in_array($role, ['shopkeeper'], true) ? 'sk.get_app' : 'mg.get_app');
    $k = 0;
    $pos = [['-left-2 top-2', '0s'], ['-left-6 bottom-2', '1.2s'], ['-right-4 -top-1', '.6s'], ['-right-6 bottom-4', '1.8s']];
@endphp
@if ($count > 0)
<section class="top-banner" x-data="bannerSlider({{ $count }}, {{ $interval }})" @touchstart.passive="ts" @touchend="te" @mouseenter="stop" @mouseleave="play" aria-roledescription="carousel">
    <div class="grid min-h-[230px]">
        @if ($showWelcome)
            <div class="[grid-area:1/1] relative {{ $welcome['bg'] }} p-6 sm:p-8" x-show="i === {{ $k }}" x-transition.opacity.duration.500ms>
                <div class="dots-bg"></div>
                <div class="relative z-10 flex flex-col md:flex-row md:items-center gap-6">
                    <div class="flex-1 min-w-0">
                        <span class="chip"><span class="w-2 h-2 rounded-full bg-emerald-400 shadow-[0_0_0_3px_rgba(52,211,153,.3)]"></span>{{ $welcome['chip'] }}</span>
                        <h2 class="mt-4 text-2xl sm:text-[2rem] font-extrabold leading-tight tracking-tight max-w-xl">{{ $welcome['title'] }}</h2>
                        <p class="mt-2 text-sm text-white/80 max-w-xl">{{ $welcome['sub'] }}</p>
                        @if (! empty($welcome['pills']))
                            <div class="mt-4 flex flex-wrap gap-2">
                                @foreach ($welcome['pills'] as [$val, $lbl])
                                    <div class="tb-pill"><b>{{ $val }}</b><span>{{ $lbl }}</span></div>
                                @endforeach
                            </div>
                        @endif
                        <div class="mt-5 flex flex-wrap gap-2.5">
                            @foreach ($welcome['buttons'] ?? [] as [$url, $label, $style])
                                <a href="{{ $url }}" class="{{ $style === 'light' ? 'btn-light' : 'btn-glass' }} py-2! text-sm!">{{ $label }}</a>
                            @endforeach
                        </div>
                    </div>
                    <div class="relative hidden sm:block self-center shrink-0 px-10 py-2">
                        <x-i3d name="sparkles" class="absolute left-1/2 -top-2 w-6 h-6 opacity-80" />
                        @foreach (array_slice($welcome['icons'] ?? [], 0, 4) as $n => $ico)
                            <span class="tb-float {{ $pos[$n][0] }} z-20" style="animation-delay: {{ $pos[$n][1] }}"><x-i3d :name="$ico" /></span>
                        @endforeach
                        <div class="tb-logo"><img src="{{ \App\Support\Brand::logo() }}" alt="{{ \App\Support\Brand::name() }}" class="w-full h-full object-contain drop-shadow-2xl" width="160" height="160"></div>
                    </div>
                </div>
            </div>
            @php $k++; @endphp
        @endif

        @foreach ($banners as $b)
            <div class="[grid-area:1/1] relative banner-theme-{{ $b->theme ?: 'violet' }} p-6 pb-12 sm:p-8 flex items-center" x-show="i === {{ $k }}" x-cloak x-transition.opacity.duration.500ms>
                @if ($b->imageUrl())
                    <img src="{{ $b->imageUrl() }}" alt="" class="absolute inset-0 w-full h-full object-cover" loading="lazy" decoding="async">
                    <div class="absolute inset-0 bg-linear-to-r from-black/65 via-black/30 to-transparent"></div>
                @else
                    <div class="dots-bg"></div>
                @endif
                <div class="relative z-10 w-full flex items-center justify-between gap-6">
                    <div class="max-w-xl min-w-0">
                        <h2 class="text-2xl sm:text-3xl font-extrabold leading-tight">{{ $b->title }}</h2>
                        @if ($b->subtitle)<p class="mt-2 text-sm sm:text-base text-white/85">{{ $b->subtitle }}</p>@endif
                        @if ($b->link_url || ($hasApp && $b->show_app_button))
                            <div class="mt-5 flex flex-wrap gap-2.5">
                                @if ($b->link_url)<a href="{{ $b->link_url }}" class="btn-light py-2! text-sm!">{{ $b->button_text ?: __('এখনই দেখুন') }} <x-icon name="arrow-right" class="w-4 h-4" /></a>@endif
                                {{-- v5.2: "অ্যাপ নিন" → হেডারের Get App পপআপ (অ্যাপের ভেতরে দেখায় না) --}}
                                @if ($hasApp && $b->show_app_button)<button type="button" class="btn-glass get-app-wrap py-2! text-sm!" @click="$dispatch('open-get-app')"><x-icon name="download" class="w-4 h-4" /> {{ __('অ্যাপ নিন') }}</button>@endif
                            </div>
                        @endif
                    </div>
                    @if ($side = $b->sideLogoUrl())
                        <div class="relative hidden sm:grid place-items-center shrink-0 pr-2">
                            <div class="absolute w-44 h-44 rounded-full bg-white/10 blur-2xl"></div>
                            <img src="{{ $side }}" alt="" class="relative w-32 h-32 lg:w-40 lg:h-40 object-contain drop-shadow-2xl" loading="lazy">
                        </div>
                    @endif
                </div>
            </div>
            @php $k++; @endphp
        @endforeach
    </div>

    @if ($count > 1)
        <div class="absolute bottom-3 left-1/2 -translate-x-1/2 z-20 flex items-center gap-1.5">
            @for ($d = 0; $d < $count; $d++)
                <button type="button" class="slider-dot w-2" :class="i === {{ $d }} && 'on'" @click="go({{ $d }})" aria-label="{{ __('স্লাইড') }} {{ $d + 1 }}"></button>
            @endfor
        </div>
        <button type="button" @click="prev(); play()" class="hidden md:grid absolute right-12 bottom-2 z-20 w-8 h-8 place-items-center rounded-full bg-black/20 hover:bg-black/35 text-white" aria-label="{{ __('আগের') }}"><x-icon name="chevron-left" class="w-4 h-4" /></button>
        <button type="button" @click="next(); play()" class="hidden md:grid absolute right-3 bottom-2 z-20 w-8 h-8 place-items-center rounded-full bg-black/20 hover:bg-black/35 text-white" aria-label="{{ __('পরের') }}"><x-icon name="chevron-right" class="w-4 h-4" /></button>
    @endif
</section>
@endif

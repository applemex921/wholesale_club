{{--
| সাইডবারের মেনু আঁকে। মেনুর আইটেম কোথা থেকে আসে: app/View/Composers/PanelComposer.php
| $i = [route, লেবেল, 3D আইকন (public/images/3d/নাম.webp), ফিচার কী, ব্যাজ [সংখ্যা, রং], শুধু অ্যাডমিন]
--}}
@php
    $badgeColors = [
        'amber' => 'bg-amber-400 text-amber-950', 'blue' => 'bg-blue-500 text-white', 'red' => 'bg-rose-500 text-white',
        'green' => 'bg-emerald-500 text-white', 'violet' => 'bg-violet-500 text-white',
    ];
    // যে মেনুতে ক্লিক করা হয়েছে শুধু সেটাই হাইলাইট (একই গ্রুপের সব মেনু একসাথে না)
    $exactHit = collect($menu)->flatten(1)->contains(fn ($i) => is_array($i) && request()->routeIs($i[0]));
    $isActive = function (string $route) use ($exactHit) {
        if (request()->routeIs($route)) return true;
        if ($exactHit) return false;
        if (in_array($route, ['admin.dashboard', 'dashboard', 'statement', 'categories', 'catalog', 'my-shop', 'profile'], true)) return false;
        $base = \Illuminate\Support\Str::beforeLast($route, '.');
        return $base !== $route && request()->routeIs($base . '.*');
    };
@endphp
<nav class="flex-1 px-3 pb-4">
    @foreach ($menu as $section => $items)
        <div class="nav-section">{{ $section }}</div>
        <div class="space-y-1">
            @foreach ($items as [$route, $label, $icon, $feature, $badge])
                <a href="{{ route($route) }}" class="nav-link {{ $isActive($route) ? 'active' : '' }}">
                    <span class="nav-ico"><x-i3d :name="$icon" class="w-[22px] h-[22px]" /></span>
                    <span class="flex-1 truncate">{{ $label }}</span>
                    @if ($badge && $badge[0] > 0)
                        <span class="count-badge {{ $badgeColors[$badge[1]] ?? $badgeColors['blue'] }}">{{ $badge[0] > 99 ? '99+' : $badge[0] }}</span>
                    @endif
                </a>
            @endforeach
        </div>
    @endforeach
</nav>

{{-- জেলা প্যানেলের ট্যাব (অ্যাডমিন দেখলে district_id সাথে থাকে) --}}
@php $q = auth()->user()->isAdmin() ? ['district_id' => $district->id] : []; @endphp
<div class="flex flex-wrap gap-2">
    @foreach (['admin.zone.dashboard' => __('ড্যাশবোর্ড'), 'admin.zone.orders' => __('অর্ডার'), 'admin.zone.shopkeepers' => __('দোকানদার'), 'admin.zone.suppliers' => __('সাপ্লায়ার'), 'admin.zone.team' => __('টিম')] as $r => $l)
        <a href="{{ route($r, $q) }}" class="btn btn-sm {{ request()->routeIs($r) ? 'btn-primary' : '' }}">{{ $l }}</a>
    @endforeach
    @if (auth()->user()->isAdmin())<a href="{{ route('admin.zone.dashboard', ['district_id' => 0]) }}" class="btn btn-sm ml-auto">{{ __('অন্য জেলা') }}</a>@endif
</div>

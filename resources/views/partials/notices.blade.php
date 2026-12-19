{{--
| ড্যাশবোর্ডের নোটিশ বোর্ড — সুপার অ্যাডমিন → মার্কেটিং → নোটিশ থেকে যোগ করা ঘোষণা।
| @include('partials.notices', ['feature' => 'sk.w_notices'])
--}}
@php
    $notices = (! ($feature ?? null) || \App\Support\Features::on($feature))
        ? \App\Models\Notice::query()->liveFor(auth()->user())->limit(5)->get()
        : collect();
    $nmeta = [
        'info' => ['megaphone', 'alert-info'], 'success' => ['party_popper', 'alert-success'],
        'warning' => ['warning', 'alert-warn'], 'danger' => ['bell', 'alert-error'],
    ];
@endphp
@if ($notices->isNotEmpty())
<section class="space-y-2.5" x-data="{ hidden: JSON.parse(localStorage.getItem('wc_hidden_notices') || '[]') }">
    @foreach ($notices as $n)
        @php [$ico, $cls] = $nmeta[$n->level] ?? $nmeta['info']; @endphp
        <div class="alert {{ $cls }} items-center!" x-show="! hidden.includes({{ $n->id }})">
            <span class="i3d-tile i3d-sm"><x-i3d :name="$ico" /></span>
            <div class="flex-1 min-w-0">
                <div class="font-bold">{{ $n->title }}</div>
                @if ($n->body)<div class="text-[13px] opacity-90 whitespace-pre-line">{{ $n->body }}</div>@endif
            </div>
            <button type="button" class="opacity-60 hover:opacity-100" @click="hidden.push({{ $n->id }}); localStorage.setItem('wc_hidden_notices', JSON.stringify(hidden))" aria-label="{{ __('বন্ধ') }}"><x-icon name="x" class="w-4 h-4" /></button>
        </div>
    @endforeach
</section>
@endif

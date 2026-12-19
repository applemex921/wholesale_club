{{-- নোটিশ বোর্ড: দোকানদার/ম্যানেজারের ড্যাশবোর্ডে ঘোষণা (সুপার অ্যাডমিন) --}}
@extends('layouts.admin')
@section('title', __('নোটিশ বোর্ড'))
@section('subtitle', __('দোকানদার ও ম্যানেজারের ড্যাশবোর্ডে ঘোষণা দেখান'))
@section('content')
<div class="grid lg:grid-cols-[440px_1fr] gap-5 items-start">
    <form method="POST" action="{{ route('admin.notices.store') }}" class="card space-y-3">
        @csrf
        <h2 class="card-title flex items-center gap-2"><x-i3d name="megaphone" class="w-7 h-7" /> {{ __('নতুন নোটিশ') }}</h2>
        <div><label class="label">{{ __('শিরোনাম *') }}</label><input name="title" value="{{ old('title') }}" class="input" required maxlength="150"></div>
        <div><label class="label">{{ __('বিস্তারিত') }}</label><textarea name="body" rows="3" class="input" maxlength="1000">{{ old('body') }}</textarea></div>
        <div class="grid grid-cols-2 gap-2">
            <div><label class="label">{{ __('কাকে') }}</label><select name="audience" class="input"><option value="all">{{ __('সবাই') }}</option><option value="shopkeeper">{{ __('দোকানদার') }}</option><option value="shop_manager">{{ __('শপ ম্যানেজার') }}</option></select></div>
            <div><label class="label">{{ __('ধরন') }}</label><select name="level" class="input"><option value="info">{{ __('তথ্য') }}</option><option value="success">{{ __('সুখবর') }}</option><option value="warning">{{ __('সতর্কতা') }}</option><option value="danger">{{ __('জরুরি') }}</option></select></div>
        </div>
        <div><label class="label">{{ __('শুধু এই শপ (ঐচ্ছিক)') }}</label><select name="shop_id" class="input"><option value="">{{ __('সব শপ') }}</option>@foreach ($shops as $sh)<option value="{{ $sh->id }}">{{ $sh->name }}</option>@endforeach</select></div>
        <div class="grid grid-cols-2 gap-2">
            <div><label class="label">{{ __('শুরু') }}</label><input type="datetime-local" name="starts_at" class="input"></div>
            <div><label class="label">{{ __('শেষ') }}</label><input type="datetime-local" name="ends_at" class="input"></div>
        </div>
        @include('partials.area-picker', ['model' => $blank])
        <button class="btn-primary w-full">{{ __('প্রকাশ করুন') }}</button>
    </form>
    <div class="space-y-3">
        @forelse ($notices as $n)
            <div class="card flex gap-4 items-start {{ $n->is_active ? '' : 'opacity-60' }}">
                <x-i3d :name="['info' => 'light_bulb', 'success' => 'party_popper', 'warning' => 'warning', 'danger' => 'bell'][$n->level] ?? 'megaphone'" class="w-10 h-10" />
                <div class="flex-1 min-w-0">
                    <div class="font-bold">{{ $n->title }}</div>
                    @if ($n->body)<div class="text-sm text-slate-600 dark:text-slate-300 whitespace-pre-line mt-1">{{ $n->body }}</div>@endif
                    <div class="text-xs text-slate-500 mt-2">{{ ['all' => __('সবাই'), 'shopkeeper' => __('দোকানদার'), 'shop_manager' => __('শপ ম্যানেজার')][$n->audience] }} · {{ $n->shop?->name ?? __('সব শপ') }} · <x-icon name="map-pin" class="w-3 h-3 inline" /> {{ $n->areaLabel() }} · {{ $n->created_at->format('d/m/Y') }}@if ($n->ends_at) → {{ $n->ends_at->format('d/m/Y') }}@endif</div>
                </div>
                <div class="flex gap-1">
                    <form method="POST" action="{{ route('admin.notices.toggle', $n) }}">@csrf<button class="btn btn-sm">{{ $n->is_active ? __('বন্ধ') : __('চালু') }}</button></form>
                    <form method="POST" action="{{ route('admin.notices.destroy', $n) }}">@csrf @method('DELETE')<button class="btn btn-sm text-rose-600" onclick="return confirm({{ Js::from(__('ডিলিট?')) }})"><x-icon name="trash-2" class="w-3.5 h-3.5" /></button></form>
                </div>
            </div>
        @empty
            <div class="card text-center py-12 text-slate-500"><x-i3d name="megaphone" class="w-14 h-14 mx-auto mb-2" />{{ __('কোনো নোটিশ নেই') }}</div>
        @endforelse
        {{ $notices->links() }}
    </div>
</div>
@endsection

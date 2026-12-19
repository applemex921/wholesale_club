{{-- ক্যাটাগরি তালিকা --}}
@extends('layouts.admin')
@section('title', __('ক্যাটাগরি'))
@section('content')
<div class="flex flex-wrap gap-2 justify-between">
    <form class="flex gap-2"><input name="q" value="{{ request('q') }}" class="input" placeholder="{{ __('নাম দিয়ে খুঁজুন') }}"><button class="btn-primary"><x-icon name="search" class="w-4 h-4" /> {{ __('খুঁজুন') }}</button></form>
    @if (auth()->user()->isAdmin())<a href="{{ route('admin.categories.create') }}" class="btn-primary">{{ __('+ নতুন ক্যাটাগরি') }}</a>@endif
</div>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>{{ __('নাম') }}</th><th>Slug</th><th>{{ __('প্যারেন্ট') }}</th><th>{{ __('প্রোডাক্ট') }}</th><th>{{ __('স্ট্যাটাস') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($categories as $c)
            <tr>
                <td>{{ $c->name }}</td><td class="text-xs text-slate-500">{{ $c->slug }}</td><td>{{ $c->parent?->name ?? '—' }}</td>
                <td>{{ $c->products_count }}</td><td><x-status :value="$c->status" /></td>
                <td class="whitespace-nowrap">
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.categories.edit', $c) }}" class="btn btn-sm">{{ __('এডিট') }}</a>
                        <form method="POST" action="{{ route('admin.categories.destroy', $c) }}" class="inline">@csrf @method('DELETE')
                            <button class="btn btn-sm text-red-600" onclick="return confirm({{ Js::from(__('ডিলিট করবেন?')) }})">{{ __('ডিলিট') }}</button></form>
                    @endif
                </td>
            </tr>
        @empty <tr><td colspan="6" class="text-center text-slate-500">{{ __('কোনো ক্যাটাগরি নেই') }}</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $categories->links() }}</div>
</div>
@endsection

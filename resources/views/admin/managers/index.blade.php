{{-- শপ ম্যানেজার তালিকা --}}
@extends('layouts.admin')
@section('title', __('শপ ম্যানেজার'))
@section('content')
<div class="flex justify-end"><a href="{{ route('admin.managers.create') }}" class="btn-primary">{{ __('+ নতুন ম্যানেজার') }}</a></div>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>{{ __('নাম') }}</th><th>{{ __('মোবাইল') }}</th><th>{{ __('ইমেইল') }}</th><th>{{ __('শপ') }}</th><th>{{ __('স্ট্যাটাস') }}</th><th>{{ __('শেষ লগইন') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($managers as $m)
            <tr>
                <td>{{ $m->name }}</td><td>{{ $m->phone }}</td><td>{{ $m->email }}</td><td>{{ $m->managedShop?->name ?? __('— অ্যাসাইন হয়নি —') }}</td>
                <td><x-status :value="$m->status" /></td><td class="text-xs">{{ $m->last_login_at?->diffForHumans() ?? '—' }}</td>
                <td class="whitespace-nowrap"><a href="{{ route('admin.managers.edit', $m) }}" class="btn btn-sm">{{ __('এডিট') }}</a>
                    <form method="POST" action="{{ route('admin.managers.destroy', $m) }}" class="inline">@csrf @method('DELETE')<button class="btn btn-sm text-red-600" onclick="return confirm({{ Js::from(__('মুছে ফেলবেন?')) }})">{{ __('ডিলিট') }}</button></form></td>
            </tr>
        @empty <tr><td colspan="7" class="text-center text-slate-500">{{ __('কোনো ম্যানেজার নেই') }}</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $managers->links() }}</div>
</div>
@endsection

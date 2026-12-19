{{-- অ্যাডমিন ইউজার ও রোল-পারমিশনের সারাংশ (শুধু সুপার অ্যাডমিন)। কন্ট্রোলার: Admin/StaffController --}}
@extends('layouts.admin')
@section('title', __('অ্যাডমিন ইউজার ও পারমিশন'))
@section('subtitle', __('কে কী করতে পারবে — ৬টি রোল, প্রত্যেকের আলাদা প্যানেল'))
@section('actions')<a href="{{ route('admin.admins.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4" /> {{ __('নতুন অ্যাডমিন') }}</a>@endsection
@section('content')
<div class="card">
    <div class="overflow-x-auto"><table class="tbl">
        <thead><tr><th>{{ __('নাম') }}</th><th>{{ __('মোবাইল') }}</th><th>{{ __('রোল') }}</th><th>{{ __('শেষ লগইন') }}</th><th>{{ __('অবস্থা') }}</th><th></th></tr></thead>
        <tbody>
        @foreach ($admins as $a)
            <tr><td class="font-semibold">{{ $a->name }}</td><td>{{ $a->phone }}</td>
                <td><span class="badge {{ $a->isSuperAdmin() ? 'bg-violet-100 text-violet-700' : 'bg-brand-50 text-brand-700' }}">{{ $a->roleLabel() }}</span></td>
                <td class="text-xs">{{ $a->last_login_at?->diffForHumans() ?? '—' }}</td><td><x-status :value="$a->status" /></td>
                <td class="whitespace-nowrap">@unless ($a->isSuperAdmin())
                    <a href="{{ route('admin.admins.edit', $a) }}" class="btn btn-sm">{{ __('এডিট') }}</a>
                    <form method="POST" action="{{ route('admin.admins.destroy', $a) }}" class="inline">@csrf @method('DELETE')<button class="btn btn-sm text-rose-600" onclick="return confirm({{ Js::from(__('মুছে ফেলবেন?')) }})"><x-icon name="trash-2" class="w-3.5 h-3.5" /></button></form>
                @endunless</td></tr>
        @endforeach
        </tbody></table></div>
</div>

@php
    $roles = [__('সুপার অ্যাডমিন'), __('অ্যাডমিন'), __('শপ ম্যানেজার'), __('ফিল্ড ম্যানেজার'), __('ফিল্ড অফিসার'), __('দোকানদার')];
    $rows = [
        [__('ফাইন্যান্সিয়াল সেটিংস (চার্জ, ডেলিভারি, ক্রেডিট নিয়ম)'), [1, 0, 0, 0, 0, 0]],
        [__('পেমেন্ট গেটওয়ে / SMS API / অ্যাপ সেটআপ'), [1, 0, 0, 0, 0, 0]],
        [__('প্রফিট রেট ও বিতরণ'), [1, 0, 0, 0, 0, 0]],
        [__('ওয়ালেট অ্যাডজাস্ট, অ্যাডমিন তৈরি'), [1, 0, 0, 0, 0, 0]],
        [__('ক্রেডিট লিমিট ও ফিল্ড যাচাই অনুমোদন'), [1, 1, 0, 0, 0, 0]],
        [__('প্রোডাক্ট, ক্যাশব্যাক, কুপন, ব্যানার'), [1, 1, 0, 0, 0, 0]],
        [__('সব শপের অর্ডার, পেমেন্ট, রিপোর্ট'), [1, 1, 0, 0, 0, 0]],
        [__('নিজের শপের অর্ডার, স্টক, কিস্তি আদায়'), [1, 1, 1, 0, 0, 0]],
        [__('ফিল্ড অফিসার তৈরি, অ্যাসাইন, রিপোর্ট রিভিউ'), [1, 1, 0, 1, 0, 0]],
        [__('দোকানে ভিজিট ও যাচাই রিপোর্ট'), [0, 0, 0, 0, 1, 0]],
        [__('কেনাকাটা, ক্রেডিট আবেদন, কিস্তি পরিশোধ'), [0, 0, 0, 0, 0, 1]],
    ];
@endphp
<div class="card">
    <div class="card-title mb-3">{{ __('রোল ও পারমিশন') }}</div>
    <div class="overflow-x-auto"><table class="tbl">
        <thead><tr><th>{{ __('কাজ') }}</th>@foreach ($roles as $r)<th class="text-center">{{ $r }}</th>@endforeach</tr></thead>
        <tbody>@foreach ($rows as [$label, $map])<tr><td>{{ $label }}</td>@foreach ($map as $v)<td class="text-center">{!! $v ? '<span class="text-emerald-600 font-bold">✓</span>' : '<span class="text-slate-300">—</span>' !!}</td>@endforeach</tr>@endforeach</tbody>
    </table></div>
    <p class="text-xs text-slate-500 mt-3">{{ __('দোকানদার ও শপ ম্যানেজারের প্রতিটা অপশন আলাদাভাবে “ফিচার পারমিশন” পেজ থেকে অন/অফ করা যায়।') }}</p>
</div>
@endsection

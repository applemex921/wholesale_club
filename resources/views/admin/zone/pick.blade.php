{{-- v5.0 অ্যাডমিন: কোন জেলার প্যানেল দেখবেন (৬৪ জেলা) --}}
@extends('layouts.admin')
@section('title', __('জেলা প্যানেল'))
@section('subtitle', __('প্রতিটি জেলার আলাদা প্যানেল — জোনাল ম্যানেজার শুধু নিজের জেলা দেখে'))
@section('content')
@php $zm = \App\Models\User::where('role', 'zonal_manager')->whereNotNull('district_id')->get()->groupBy('district_id'); @endphp
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-3">
    @foreach ($districts as $d)
        <a href="{{ route('admin.zone.dashboard', ['district_id' => $d->id]) }}" class="card p-3! hover:-translate-y-0.5 transition">
            <div class="font-bold">{{ $d->label }}</div>
            <div class="text-xs {{ isset($zm[$d->id]) ? 'text-emerald-600' : 'text-slate-400' }}">{{ isset($zm[$d->id]) ? $zm[$d->id]->pluck('name')->implode(', ') : __('জোনাল ম্যানেজার নেই') }}</div>
        </a>
    @endforeach
</div>
@endsection

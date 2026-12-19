{{-- পেমেন্ট গেটওয়ে কলব্যাক/IPN লগ (সমস্যা খুঁজতে) --}}
@extends('layouts.admin')
@section('title', __('গেটওয়ে লগ (IPN)'))
@section('content')
<div class="card space-y-4">
    <form class="flex gap-2"><input name="q" value="{{ request('q') }}" class="input sm:w-72" placeholder="tran_id / paymentID"><button class="btn-primary">{{ __('খুঁজুন') }}</button></form>
    <div class="overflow-x-auto"><table class="tbl">
        <thead><tr><th>{{ __('সময়') }}</th><th>{{ __('গেটওয়ে') }}</th><th>tran_id</th><th>IP</th><th>{{ __('যাচাই') }}</th><th>{{ __('ডাটা') }}</th></tr></thead>
        <tbody>@forelse ($logs as $l)
            <tr x-data="{ o: false }"><td class="whitespace-nowrap">{{ $l->created_at?->format('d/m/Y h:i:s A') }}</td><td>{{ $l->gateway }}</td><td class="font-mono text-xs">{{ $l->tran_id }}</td><td class="font-mono text-xs">{{ $l->ip }}</td>
                <td class="text-xs">{{ $l->validation_result ?? '—' }}@if ($l->error)<div class="text-rose-600">{{ $l->error }}</div>@endif</td>
                <td><button type="button" class="btn btn-sm" @click="o = !o">JSON</button><pre x-show="o" x-cloak class="mt-2 text-[11px] max-w-xl overflow-auto bg-slate-50 dark:bg-white/5 rounded p-2">{{ json_encode($l->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></td></tr>
        @empty <tr><td colspan="6" class="text-center text-slate-500">{{ __('কোনো লগ নেই') }}</td></tr> @endforelse</tbody>
    </table></div>
    {{ $logs->links() }}
</div>
@endsection

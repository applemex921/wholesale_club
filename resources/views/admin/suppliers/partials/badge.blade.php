{{-- সাপ্লাই অর্ডার / পেআউট স্ট্যাটাস ব্যাজ --}}
@php
    $c = ['amber' => 'bg-amber-100 text-amber-700', 'sky' => 'bg-sky-100 text-sky-700', 'violet' => 'bg-violet-100 text-violet-700', 'emerald' => 'bg-emerald-100 text-emerald-700', 'slate' => 'bg-slate-100 text-slate-600', 'rose' => 'bg-rose-100 text-rose-700'];
    if (isset($payout)) {
        $color = ['pending' => 'amber', 'paid' => 'emerald', 'rejected' => 'rose'][$payout->status] ?? 'slate';
        $text = $payout->statusLabel();
    } else {
        $color = $row->statusColor();
        $text = $row->statusLabel();
    }
@endphp
<span class="badge badge-dot {{ $c[$color] }}">{{ $text }}</span>

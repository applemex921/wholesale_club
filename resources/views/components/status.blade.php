{{--
| স্ট্যাটাস ব্যাজ: <x-status :value="$order->status" />
| রং এখানে, নাম lang/{bn,en,hi}/status.php ফাইলে। dot="false" দিলে সামনের ডট থাকে না।
--}}
@props(['value', 'dot' => true])
@php
    $amber = 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300';
    $blue = 'bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300';
    $indigo = 'bg-indigo-100 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300';
    $green = 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300';
    $gray = 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300';
    $red = 'bg-rose-100 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300';
    $violet = 'bg-violet-100 text-violet-700 dark:bg-violet-500/15 dark:text-violet-300';
    $colors = [
        'pending' => $amber, 'initiated' => $amber, 'queued' => $amber, 'open' => $amber, 'unpaid' => $amber,
        'confirmed' => $blue, 'partial' => $blue, 'credit' => $blue, 'answered' => $blue,
        'processing' => $indigo, 'gateway' => $indigo,
        'delivered' => $green, 'approved' => $green, 'active' => $green, 'paid' => $green, 'success' => $green, 'completed' => $green, 'sent' => $green, 'closed' => $gray,
        'wallet' => $violet, 'manual' => $violet,
        'cancelled' => $gray, 'inactive' => $gray, 'refunded' => $gray,
        'awaiting_payment' => $amber, 'submitted' => $amber, 'requested' => $amber,
        'received' => $green, 'waived' => $violet, 'bkash' => $violet, 'reversed' => $red, 'expired' => $gray,
        'shipped' => $blue, 'assigned' => $blue, 'returned' => $amber, 'reviewed' => $violet, 'credited' => $green,
        'recommend' => $green, 'not_recommend' => $red, 'revisit' => $amber, 'profit' => $green, 'cashback' => $violet,
        'rejected' => $red, 'blocked' => $red, 'overdue' => $red, 'failed' => $red, 'defaulted' => $red, 'urgent' => $red,
    ];
@endphp
<span {{ $attributes->merge(['class' => 'badge ' . ($dot ? 'badge-dot ' : '') . ($colors[$value] ?? $gray)]) }}>{{ __('status.' . $value) }}</span>

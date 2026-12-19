{{-- টাকা দেখানো: <x-money :amount="$order->total" /> → ৳5,000.00 (চিহ্ন বদলাতে এখানে বদলান) --}}
@props(['amount', 'decimals' => 2])
<span {{ $attributes->merge(['class' => 'whitespace-nowrap tabular-nums']) }}>{{ __('৳') }}{{ number_format((float) $amount, $decimals) }}</span>

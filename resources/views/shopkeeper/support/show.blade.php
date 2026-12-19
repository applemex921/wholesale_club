{{-- দোকানদার → একটা টিকেটের চ্যাট। কন্ট্রোলার: Shopkeeper/SupportController@show --}}
@extends('layouts.shop')
@section('title', $ticket->subject)
@section('subtitle', $ticket->ticket_no . ' · ' . $ticket->categoryLabel() . ' · ' . ($ticket->shop?->name ?? ''))
@section('actions')
    <x-status :value="$ticket->status" />
    @if ($ticket->priority === 'urgent')<x-status value="urgent" />@endif
    @if ($ticket->status !== 'closed')
        <form method="POST" action="{{ route('support.close', $ticket) }}">@csrf<button class="btn btn-sm"><x-icon name="circle-check" class="w-4 h-4" /> {{ __('সমাধান হয়েছে, বন্ধ করুন') }}</button></form>
    @endif
    <a href="{{ route('support.index') }}" class="btn btn-sm"><x-icon name="arrow-left" class="w-4 h-4" /> {{ __('সব টিকেট') }}</a>
@endsection
@section('content')
<div class="max-w-4xl">
    @include('partials.chat', ['replyRoute' => route('support.reply', $ticket), 'me' => auth()->user()])
</div>
@endsection

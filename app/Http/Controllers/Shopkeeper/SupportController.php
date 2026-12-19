<?php

namespace App\Http\Controllers\Shopkeeper;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Services\SupportService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * দোকানদারের "সহায়তা" পেজ: টিকেট তালিকা + সাধারণ প্রশ্ন (FAQ), নতুন টিকেট, টিকেটের চ্যাট।
 * ভিউ: resources/views/shopkeeper/support/*.blade.php
 */
class SupportController extends Controller
{
    public function index(Request $request)
    {
        return view('shopkeeper.support.index', [
            'tickets' => $request->user()->supportTickets()->latest('last_reply_at')->paginate(15),
        ]);
    }

    public function create()
    {
        return view('shopkeeper.support.create', ['categories' => SupportTicket::CATEGORIES]);
    }

    public function store(Request $request, SupportService $support)
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:150'],
            'category' => ['required', Rule::in(array_keys(SupportTicket::CATEGORIES))],
            'priority' => ['nullable', Rule::in(['normal', 'urgent'])],
            'body' => ['required', 'string', 'max:3000'],
        ]);
        $ticket = $support->open($request->user(), $data);

        return redirect()->route('support.show', $ticket)->with('success', __('টিকেট খোলা হয়েছে। শপ ম্যানেজার শিগগিরই উত্তর দেবেন।'));
    }

    public function show(Request $request, SupportTicket $ticket)
    {
        abort_unless($ticket->user_id === $request->user()->id, 403);
        if ($ticket->user_unread) {
            $ticket->update(['user_unread' => false]);
        }

        return view('shopkeeper.support.show', ['ticket' => $ticket->load('messages.user', 'shop')]);
    }

    public function reply(Request $request, SupportTicket $ticket, SupportService $support)
    {
        abort_unless($ticket->user_id === $request->user()->id, 403);
        $data = $request->validate(['body' => ['required', 'string', 'max:3000']]);
        $support->reply($ticket, $request->user(), $data['body']);

        return back()->with('success', __('মেসেজ পাঠানো হয়েছে।'));
    }

    public function close(Request $request, SupportTicket $ticket, SupportService $support)
    {
        abort_unless($ticket->user_id === $request->user()->id, 403);
        $support->setStatus($ticket, 'closed');

        return back()->with('success', __('টিকেট বন্ধ করা হয়েছে।'));
    }
}

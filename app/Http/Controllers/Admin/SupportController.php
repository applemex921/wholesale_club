<?php

namespace App\Http\Controllers\Admin;

use App\Models\SupportTicket;
use App\Services\SupportService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * সাপোর্ট টিকেট (অ্যাডমিন/ম্যানেজার)। অ্যাডমিন সব শপের টিকেট দেখে, ম্যানেজার শুধু নিজের শপের।
 * ভিউ: resources/views/admin/support/{index,show}.blade.php
 */
class SupportController extends AdminController
{
    public function index(Request $request)
    {
        $staff = $request->user();
        $base = SupportTicket::visibleTo($staff);
        $tickets = (clone $base)->with('user', 'shop')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('subject', 'like', "%{$s}%")->orWhere('ticket_no', 'like', "%{$s}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%"))))
            ->orderByDesc('staff_unread')->latest('last_reply_at')
            ->paginate(20)->withQueryString();

        $counts = [
            'all' => (clone $base)->count(),
            'open' => (clone $base)->where('status', 'open')->count(),
            'answered' => (clone $base)->where('status', 'answered')->count(),
            'closed' => (clone $base)->where('status', 'closed')->count(),
        ];

        return view('admin.support.index', compact('tickets', 'counts'));
    }

    public function show(Request $request, SupportTicket $ticket)
    {
        $this->authorizeTicket($request, $ticket);
        if ($ticket->staff_unread) {
            $ticket->update(['staff_unread' => false]);
        }

        return view('admin.support.show', ['ticket' => $ticket->load('messages.user', 'user.profile', 'shop')]);
    }

    public function reply(Request $request, SupportTicket $ticket, SupportService $support)
    {
        $this->authorizeTicket($request, $ticket);
        $data = $request->validate(['body' => ['required', 'string', 'max:3000']]);
        $support->reply($ticket, $request->user(), $data['body']);

        return back()->with('success', __('উত্তর পাঠানো হয়েছে।'));
    }

    public function status(Request $request, SupportTicket $ticket, SupportService $support)
    {
        $this->authorizeTicket($request, $ticket);
        $data = $request->validate(['status' => ['required', Rule::in(['open', 'answered', 'closed'])]]);
        $support->setStatus($ticket, $data['status']);

        return back()->with('success', __('স্ট্যাটাস আপডেট হয়েছে।'));
    }

    private function authorizeTicket(Request $request, SupportTicket $ticket): void
    {
        $u = $request->user();
        abort_unless($u->isAdmin() || ($u->managedShopId() && $ticket->shop_id === $u->managedShopId()), 403);
    }
}

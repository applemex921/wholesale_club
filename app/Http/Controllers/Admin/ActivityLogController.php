<?php

namespace App\Http\Controllers\Admin;

use App\Models\ActivityLog;
use App\Models\SmsLog;
use Illuminate\Http\Request;

/** অ্যাক্টিভিটি লগ (অডিট) ও SMS লগ দেখা — শুধু অ্যাডমিন */
class ActivityLogController extends AdminController
{
    public function index(Request $request)
    {
        $logs = ActivityLog::with('user')
            ->when($request->action, fn ($q, $a) => $q->where('action', 'like', "%{$a}%"))
            ->when($request->role, fn ($q, $r) => $q->whereHas('user', fn ($u) => $u->where('role', $r)))
            ->latest('id')->paginate(50)->withQueryString();

        return view('admin.logs.activity', compact('logs'));
    }

    public function sms(Request $request)
    {
        $logs = SmsLog::query()
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, fn ($q, $s) => $q->where('phone', 'like', "%{$s}%"))
            ->latest('id')->paginate(50)->withQueryString();

        return view('admin.logs.sms', compact('logs'));
    }

    /** লগইন লগ (সফল/ব্যর্থ, IP, ডিভাইস) — PDF v1.1 */
    public function logins(Request $request)
    {
        $logs = \App\Models\LoginLog::with('user')
            ->when($request->q, fn ($q, $s) => $q->where('phone', 'like', "%{$s}%"))
            ->when($request->result === 'failed', fn ($q) => $q->where('success', false))
            ->latest('id')->paginate(50)->withQueryString();

        return view('admin.logs.logins', compact('logs'));
    }

    /** পেমেন্ট গেটওয়ের IPN/কলব্যাক লগ */
    public function ipn(Request $request)
    {
        $logs = \App\Models\IpnLog::query()
            ->when($request->q, fn ($q, $s) => $q->where('tran_id', 'like', "%{$s}%"))
            ->latest('id')->paginate(50)->withQueryString();

        return view('admin.logs.ipn', compact('logs'));
    }
}

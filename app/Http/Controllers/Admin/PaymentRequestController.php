<?php

namespace App\Http\Controllers\Admin;

use App\Models\PaymentMethod;
use App\Models\PaymentRequest;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * পেমেন্ট যাচাই (সুপার অ্যাডমিন): দোকানদার বিকাশ/নগদ/রকেট/ব্যাংকে টাকা পাঠিয়ে TrxID + স্ক্রিনশট/PDF দিলে এখানে আসে।
 *   অ্যাপ্রুভ → Payment তৈরি, রিসিপ্ট নম্বর, অর্ডার চালু / ওয়ালেটে টাকা / কিস্তিতে জমা + SMS
 *   রিজেক্ট  → কারণসহ, দোকানদারকে SMS
 * নিজের অ্যাকাউন্টের স্টেটমেন্টে TrxID মিলিয়ে তারপর অ্যাপ্রুভ করবেন।
 */
class PaymentRequestController extends AdminController
{
    public function index(Request $request)
    {
        $status = $request->input('status', 'pending');
        $requests = PaymentRequest::with('user.profile.shop', 'method', 'order', 'plan.order', 'reviewer')
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($request->method_id, fn ($q, $m) => $q->where('payment_method_id', $m))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('trx_id', 'like', "%{$s}%")->orWhere('sender_number', 'like', "%{$s}%")
                ->orWhereHas('user', fn ($u) => $u->where('phone', 'like', "%{$s}%")->orWhere('name', 'like', "%{$s}%"))))
            ->latest()->paginate(25)->withQueryString();

        return view('admin.payment-requests.index', [
            'requests' => $requests,
            'status' => $status,
            'methods' => PaymentMethod::orderBy('sort')->get(),
            'counts' => PaymentRequest::selectRaw('status, count(*) c, sum(amount) s')->groupBy('status')->get()->keyBy('status'),
        ]);
    }

    public function approve(Request $request, PaymentRequest $paymentRequest, PaymentService $payments)
    {
        $data = $request->validate(['amount' => ['nullable', 'numeric', 'min:1']]);
        $payment = $payments->approveRequest($paymentRequest, $data['amount'] ?? null);

        return back()->with('success', __('পেমেন্ট অ্যাপ্রুভ হয়েছে। রিসিপ্ট: :no', ['no' => $payment->receipt_no]));
    }

    public function reject(Request $request, PaymentRequest $paymentRequest, PaymentService $payments)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $payments->rejectRequest($paymentRequest, $data['reason']);

        return back()->with('success', __('পেমেন্ট রিজেক্ট করা হয়েছে।'));
    }

    /** প্রুফ (ছবি/PDF) — private storage থেকে, শুধু অ্যাডমিন */
    public function proof(PaymentRequest $paymentRequest)
    {
        $path = $paymentRequest->proof_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['X-Content-Type-Options' => 'nosniff']);
    }
}

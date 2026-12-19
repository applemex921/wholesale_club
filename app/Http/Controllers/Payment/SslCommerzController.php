<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\Request;

/**
 * SSLCommerz কলব্যাক।
 *   ipn()     → SSLCommerz সার্ভার থেকে আসে; এখানেই PaymentService যাচাই করে টাকা যোগ করে।
 *   success/fail/cancel → দোকানদারের ব্রাউজার ফেরত আসে; শুধু মেসেজ দেখায়, টাকা যোগ করে না।
 */
class SslCommerzController extends Controller
{
    public function ipn(Request $request, PaymentService $payments)
    {
        $payments->handleIpn($request->all());

        return response('OK');
    }

    public function success(Request $request)
    {
        return $this->result($request, 'পেমেন্ট গ্রহণ করা হয়েছে। যাচাই শেষে ব্যালেন্স আপডেট হবে।', 'success');
    }

    public function fail(Request $request)
    {
        return $this->result($request, 'পেমেন্ট ব্যর্থ হয়েছে।', 'error');
    }

    public function cancel(Request $request)
    {
        return $this->result($request, 'পেমেন্ট বাতিল করা হয়েছে।', 'error');
    }

    private function result(Request $request, string $message, string $type)
    {
        $payment = Payment::where('tran_id', $request->input('tran_id'))->first();

        return view('payment.result', compact('message', 'type', 'payment'));
    }
}

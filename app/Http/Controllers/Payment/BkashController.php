<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Services\PaymentService;
use Illuminate\Http\Request;

/**
 * সরাসরি বিকাশ (Tokenized Checkout) কলব্যাক:
 * দোকানদার বিকাশ পেজে নম্বর → OTP → PIN দিলে বিকাশ এখানে ফেরত পাঠায় (?paymentID=..&status=success|failure|cancel)।
 * status=success হলে সার্ভার থেকে "execute" API কল করে টাকা নিশ্চিত হয় — ব্রাউজারের কথায় বিশ্বাস করা হয় না।
 */
class BkashController extends Controller
{
    public function callback(Request $request, PaymentService $payments)
    {
        $payment = $payments->bkashCallback($request->query('paymentID'), $request->query('status'));
        [$message, $type] = match (true) {
            $payment?->status === 'success' => ['পেমেন্ট সফল হয়েছে, ধন্যবাদ।', 'success'],
            $request->query('status') === 'cancel' => ['পেমেন্ট বাতিল করা হয়েছে।', 'error'],
            default => ['পেমেন্ট ব্যর্থ হয়েছে।', 'error'],
        };

        return view('payment.result', compact('message', 'type', 'payment'));
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Voucher;

/**
 * পাবলিক /verify/{voucher_no} পেজ (QR কোড স্ক্যান করলে এখানে আসে)।
 * শুধু ভাউচার সত্যি কিনা, আংশিক মাস্ক করা নাম, পরিমাণ ও তারিখ দেখায় — ব্যক্তিগত তথ্য না।
 */
class VoucherVerifyController extends Controller
{
    public function show(string $voucherNo, ?string $token = null)
    {
        $voucher = Voucher::with('order.shopkeeper', 'plan')->where('voucher_no', $voucherNo)->first();
        // নতুন ভাউচারে QR-এ টোকেন থাকে; টোকেন ভুল হলে "পাওয়া যায়নি" দেখাবে (সিরিয়াল ঘুরিয়ে খোঁজা ঠেকাতে)
        if ($voucher && $voucher->verify_token && $token !== null && ! hash_equals($voucher->verify_token, $token)) {
            $voucher = null;
        }

        $maskedName = null;
        if ($voucher) {
            $name = $voucher->order->shopkeeper->name;
            $maskedName = mb_substr($name, 0, 2) . str_repeat('*', max(0, mb_strlen($name) - 2));
        }

        return view('voucher.verify', compact('voucher', 'voucherNo', 'maskedName'));
    }
}

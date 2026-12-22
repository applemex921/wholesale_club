<?php

namespace App\Http\Controllers\Shopkeeper;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use Illuminate\Support\Facades\Storage;

/** দোকানদার নিজের ক্রেডিট ভাউচার PDF ডাউনলোড করে। অন্যের ভাউচার → VoucherPolicy 403। */
class VoucherController extends Controller
{
    /** v6.0: আমার সব ভাউচার (ইনভয়েস + ক্রেডিট এগ্রিমেন্ট), অর্ডার অনুযায়ী */
    public function index()
    {
        $vouchers = Voucher::whereHas('order', fn ($q) => $q->where('shopkeeper_id', auth()->id()))
            ->where('is_current', true)->with('order:id,order_no,total,payment_type,status')->latest('id')->paginate(20);

        return view('shopkeeper.vouchers', compact('vouchers'));
    }

    public function download(Voucher $voucher)
    {
        $this->authorize('view', $voucher);
        abort_unless(Storage::disk('local')->exists($voucher->pdf_path), 404);
        // ?inline=1 → ব্রাউজারে খুলবে (সেখান থেকে প্রিন্ট), না হলে ডাউনলোড
        if (request()->boolean('inline')) {
            return response(Storage::disk('local')->get($voucher->pdf_path), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $voucher->voucher_no . '.pdf"',
            ]);
        }

        return Storage::disk('local')->download($voucher->pdf_path, $voucher->voucher_no . '.pdf');
    }
}

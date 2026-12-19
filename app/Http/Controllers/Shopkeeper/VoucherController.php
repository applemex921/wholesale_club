<?php

namespace App\Http\Controllers\Shopkeeper;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use Illuminate\Support\Facades\Storage;

/** দোকানদার নিজের ক্রেডিট ভাউচার PDF ডাউনলোড করে। অন্যের ভাউচার → VoucherPolicy 403। */
class VoucherController extends Controller
{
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

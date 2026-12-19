<?php

namespace App\Http\Controllers\Admin;

use App\Models\Voucher;
use App\Services\ActivityLogService;
use App\Services\VoucherService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** ভাউচার তালিকা, অথরাইজড ডাউনলোড, এবং (অ্যাডমিন) নতুন ভার্সন জেনারেট। */
class VoucherController extends AdminController
{
    public function index(Request $request)
    {
        $shopId = $this->currentShopFilter();
        $vouchers = Voucher::with('order.shopkeeper', 'order.shop', 'plan')
            ->when($shopId, fn ($q) => $q->whereHas('order', fn ($o) => $o->where('shop_id', $shopId)))
            ->when($request->q, fn ($q, $s) => $q->where('voucher_no', 'like', "%{$s}%"))
            ->when(in_array($request->kind, ['invoice', 'agreement'], true), fn ($q) => $q->where('kind', $request->kind))
            ->latest('id')->paginate(30)->withQueryString();

        return view('admin.vouchers.index', compact('vouchers'));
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

    /** ভুল হলে নতুন ভার্সন; পুরনোটা রেকর্ডে থাকে (immutable) */
    public function regenerate(Voucher $voucher, VoucherService $service)
    {
        $new = $service->generate($voucher->order, $voucher->kind ?: 'invoice');
        ActivityLogService::log('voucher.regenerated', $new, ['voucher_no' => $voucher->voucher_no], ['voucher_no' => $new->voucher_no]);

        return back()->with('success', __('নতুন ভাউচার :no তৈরি হয়েছে।', ['no' => $new->voucher_no]));
    }
}

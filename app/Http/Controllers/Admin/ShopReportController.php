<?php

namespace App\Http\Controllers\Admin;

use App\Models\Shop;
use App\Services\ShopReportService;
use Illuminate\Http\Request;

/**
 * শপ ম্যানেজার রিপোর্ট (জেলা/উপজেলার প্রতিটি শপ):
 *   index → অ্যাডমিন: সব শপের তুলনা ও র‍্যাংকিং; শপ ম্যানেজার: সরাসরি নিজের শপের রিপোর্টে যায়
 *   show  → একটা শপের মাসিক/যেকোনো সময়ের চার্ট, বিক্রি, স্টক যোগ, আদায়, রসিদ তালিকা
 *   print → প্রিন্টযোগ্য মাসিক রিপোর্ট (ব্রাউজারের Print → PDF বা প্রিন্টার)
 * শপ ম্যানেজার অন্য শপের রিপোর্ট খুললে 403।
 */
class ShopReportController extends AdminController
{
    public function __construct(private ShopReportService $reports)
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        if ($user->isShopManager()) {
            abort_unless($user->managedShopId(), 403, __('আপনাকে এখনো কোনো শপ দেওয়া হয়নি।'));

            return redirect()->route('admin.shop-reports.show', ['shop' => $user->managedShopId()] + $request->only('month', 'from', 'to'));
        }
        [$from, $to, $label] = $this->range($request);
        $rows = $this->reports->overview($from, $to);
        $districts = \App\Models\District::count();
        $covered = Shop::where('status', 'active')->join('upazilas', 'upazilas.id', '=', 'shops.upazila_id')->distinct()->count('upazilas.district_id');

        return view('admin.shop-reports.index', compact('rows', 'from', 'to', 'label', 'districts', 'covered'));
    }

    public function show(Request $request, Shop $shop)
    {
        $this->authorizeShop($shop->id);
        [$from, $to, $label] = $this->range($request);
        $shop->load('upazila.district', 'manager');

        return view('admin.shop-reports.show', ['shop' => $shop, 'from' => $from, 'to' => $to, 'label' => $label] + $this->reports->forShop($shop, $from, $to));
    }

    public function print(Request $request, Shop $shop)
    {
        $this->authorizeShop($shop->id);
        [$from, $to, $label] = $this->range($request);
        $shop->load('upazila.district', 'manager');

        return view('admin.shop-reports.print', ['shop' => $shop, 'from' => $from, 'to' => $to, 'label' => $label] + $this->reports->forShop($shop, $from, $to));
    }

    private function range(Request $request): array
    {
        $request->validate(['month' => ['nullable', 'date_format:Y-m'], 'from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);

        return ShopReportService::range($request->query('month'), $request->query('from'), $request->query('to'));
    }
}

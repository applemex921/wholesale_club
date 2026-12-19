<?php

namespace App\Http\Controllers\Admin;

use App\Models\Shop;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Http\Request;

/**
 * রিপোর্ট পেজ ও CSV এক্সপোর্ট। ?export=csv দিলে ফাইল ডাউনলোড হয়।
 * CSV এর শুরুতে UTF-8 BOM দেওয়া আছে, তাই Excel এ খুললে বাংলা ঠিক দেখায়।
 */
class ReportController extends AdminController
{
    public const REPORTS = [
        'sales' => 'সেলস রিপোর্ট',
        'collection' => 'দৈনিক কালেকশন রিপোর্ট',
        'overdue' => 'বকেয়া / Overdue রিপোর্ট',
        'credit-exposure' => 'ক্রেডিট এক্সপোজার',
        'shop-performance' => 'শপ-ওয়াইজ পারফরম্যান্স',
        'wallet-statement' => 'ওয়ালেট স্টেটমেন্ট',
    ];

    public function index()
    {
        return view('admin.reports.index', ['reports' => self::REPORTS]);
    }

    public function show(Request $request, string $report, ReportService $service)
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'group' => ['nullable', 'in:date,shop,product'],
            'user_id' => ['nullable', 'integer'],
            'shop_id' => ['nullable', 'integer'],
        ]);
        $shopId = $this->currentShopFilter();
        $data = $service->build($report, $filters, $shopId);

        if ($request->get('export') === 'csv') {
            return response()->streamDownload(function () use ($data) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF"); // Excel এ বাংলার জন্য BOM
                fputcsv($out, $data['columns']);
                foreach ($data['rows'] as $row) {
                    fputcsv($out, $row);
                }
                fclose($out);
            }, $report . '-' . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $shops = Shop::orderBy('name')->get(['id', 'name']);
        $shopkeepers = ! empty($data['needs_user'])
            ? User::where('role', 'shopkeeper')->when($shopId, fn ($q) => $q->whereHas('profile', fn ($p) => $p->where('shop_id', $shopId)))->orderBy('name')->get(['id', 'name', 'phone'])
            : collect();

        return view('admin.reports.show', compact('data', 'report', 'shops', 'shopkeepers') + ['reports' => self::REPORTS]);
    }
}

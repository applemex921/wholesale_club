<?php

namespace App\Http\Controllers\Admin;

use App\Models\Setting;
use App\Services\ActivityLogService;
use App\Services\InstallmentService;
use Illuminate\Http\Request;

/**
 * v5.0 সুপার অ্যাডমিন: ব্যবসার নিয়ম এক পেজে —
 *   লোন মেয়াদ (১০/২০/৩০ দিন বা যেকোনো), প্রতিটির চার্জ % ও আগাম শোধের রিওয়ার্ড %
 *   রিওয়ার্ড: ২৪ ঘণ্টা রাখা, কেনাকাটা %, ক্যাশব্যাক → রিওয়ার্ড, মেইন ব্যালেন্সে নেওয়ার সর্বনিম্ন
 *   মিনিমাম অর্ডার (মেইন ব্যালেন্স/অনলাইন ও ক্রেডিট আলাদা), ক্রেডিট বৃদ্ধি, জেলাভিত্তিক প্রোডাক্ট, সাপ্লায়ার পেমেন্ট
 *   v6.0: সাধারণ কাস্টমার (চালু/বন্ধ, আলাদা মেয়াদ/চার্জ, লিমিট অপশন, মিনিমাম অর্ডার), OTP লগইন, স্বাগতম SMS, NID বাধ্যতামূলক
 */
class BusinessSettingController extends AdminController
{
    private const KEYS = [
        'loan_tenor_enabled', 'loan_early_days', 'reward_enabled', 'profit_to_reward', 'reward_hold_hours', 'reward_purchase_percent',
        'reward_purchase_credit', 'cashback_to_reward', 'reward_min_convert', 'credit_grow_enabled', 'credit_grow_percent', 'credit_grow_cap',
        'min_order_amount', 'min_order_credit', 'district_products_only', 'supplier_settle_enabled', 'supplier_min_withdraw',
        'installment_start', 'home_getapp_title', 'home_getapp_text',
        // v6.0 সাধারণ কাস্টমার + সহজ লগইন + NID
        'customer_enabled', 'customer_credit_enabled', 'credit_limit_options_customer', 'min_order_amount_customer', 'min_order_credit_customer',
        'credit_requires_nid', 'otp_login', 'welcome_sms',
    ];

    private const BOOLS = ['loan_tenor_enabled', 'reward_enabled', 'profit_to_reward', 'reward_purchase_credit', 'cashback_to_reward', 'credit_grow_enabled', 'district_products_only', 'supplier_settle_enabled',
        'customer_enabled', 'customer_credit_enabled', 'credit_requires_nid', 'otp_login', 'welcome_sms'];

    public function edit()
    {
        $values = [];
        foreach (self::KEYS as $k) {
            $values[$k] = Setting::get($k);
        }

        $customerTenors = \App\Support\Buyer::as('customer', fn () => InstallmentService::tenors());

        return view('admin.business-settings', [
            'v' => $values,
            'tenors' => InstallmentService::tenors() ?: [['days' => 10, 'percent' => 0, 'reward' => 0]],
            'customerTenors' => $customerTenors ?: [['days' => 10, 'percent' => 0, 'reward' => 0]],
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'tenors' => ['nullable', 'array', 'max:8'],
            'tenors.*.days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'tenors.*.percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tenors.*.reward' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'ctenors' => ['nullable', 'array', 'max:8'],
            'ctenors.*.days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'ctenors.*.percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'ctenors.*.reward' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'credit_limit_options_customer' => ['nullable', 'regex:/^\s*\d+(\s*,\s*\d+)*\s*$/'],
            'min_order_amount_customer' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'min_order_credit_customer' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'loan_early_days' => ['required', 'integer', 'min:0', 'max:60'],
            'reward_hold_hours' => ['required', 'integer', 'min:0', 'max:720'],
            'reward_purchase_percent' => ['required', 'numeric', 'min:0', 'max:50'],
            'reward_min_convert' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'credit_grow_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'credit_grow_cap' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'min_order_amount' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'min_order_credit' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'supplier_min_withdraw' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'installment_start' => ['required', 'in:after_delivery,on_confirm'],
            'home_getapp_title' => ['nullable', 'string', 'max:120'],
            'home_getapp_text' => ['nullable', 'string', 'max:300'],
        ]);
        $clean = fn ($rows) => collect($rows ?? [])->filter(fn ($t) => (int) ($t['days'] ?? 0) > 0)
            ->map(fn ($t) => ['days' => (int) $t['days'], 'percent' => (float) ($t['percent'] ?? 0), 'reward' => (float) ($t['reward'] ?? 0)])
            ->unique('days')->sortBy('days')->values()->all();
        $tenors = $clean($data['tenors'] ?? []);
        Setting::set('loan_tenors', json_encode($tenors));
        // v6.0: সাধারণ কাস্টমারের আলাদা মেয়াদ/চার্জ (খালি রাখলে দোকানদারেরটাই)
        $ctenors = $clean($data['ctenors'] ?? []);
        Setting::set('loan_tenors_customer', $ctenors ? json_encode($ctenors) : '');
        $data['credit_limit_options_customer'] = preg_replace('/\s+/', '', (string) ($data['credit_limit_options_customer'] ?? ''));
        foreach (self::KEYS as $k) {
            if (in_array($k, self::BOOLS, true)) {
                Setting::set($k, $request->boolean($k) ? '1' : '0');
            } elseif (array_key_exists($k, $data)) {
                Setting::set($k, (string) ($data[$k] ?? ''));
            }
        }
        ActivityLogService::log('settings.business_updated', null, [], ['tenors' => $tenors]);

        return back()->with('success', __('সেটিং সেভ হয়েছে।'));
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\SettingRequest;
use App\Models\Setting;
use App\Services\ActivityLogService;

/** সিস্টেম সেটিংস (সার্ভিস চার্জ, কিস্তির min/max, overdue ব্লক দিন, ভাউচারের শর্তাবলী ইত্যাদি) */
class SettingController extends AdminController
{
    public function edit()
    {
        $settings = collect(Setting::DEFAULTS)->mapWithKeys(fn ($v, $k) => [$k => Setting::get($k)]);

        return view('admin.settings.edit', compact('settings'));
    }

    public function update(SettingRequest $request)
    {
        $data = $request->validated();
        $data['credit_limit_options'] = preg_replace('/\s+/', '', $data['credit_limit_options']);
        foreach (['late_fee_enabled', 'trade_license_required', 'allow_wallet_before_approval', 'credit_requires_field_verification',
            'credit_single_open_purchase', 'field_manager_review', 'field_require_gps', 'field_require_photo', 'cashback_credit_enabled'] as $bool) {
            $data[$bool] = $request->boolean($bool) ? '1' : '0';
        }
        $old = [];
        foreach ($data as $key => $value) {
            $current = Setting::get($key);
            if ((string) $current !== (string) $value) {
                $old[$key] = $current;
                Setting::set($key, $value);
            }
        }
        if ($old) {
            ActivityLogService::log('settings.updated', null, $old, array_intersect_key($data, $old));
        }

        return back()->with('success', __('সেটিংস সেভ হয়েছে।'));
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Services\ActivityLogService;
use App\Services\SmsService;
use App\Support\Features;
use Illuminate\Http\Request;

/**
 * সুপার অ্যাডমিন → "ফিচার পারমিশন": দোকানদার ও শপ ম্যানেজারের প্রতিটা মেনু/অপশন অন-অফ।
 * কোন কী কী আছে: app/Support/Features.php (DEFINITIONS)। ভিউ: resources/views/admin/features/edit.blade.php
 * এই পেজেই "টেস্ট SMS" বাটন আছে — SMS প্রোভাইডার ঠিকমতো কাজ করছে কিনা দেখতে।
 */
class FeatureController extends AdminController
{
    public function edit()
    {
        return view('admin.features.edit', [
            'groups' => Features::DEFINITIONS,
            'state' => Features::all(),
            'smsDriver' => config('wholesale.sms.driver'),
        ]);
    }

    public function update(Request $request)
    {
        $enabled = array_keys(array_filter((array) $request->input('features', [])));
        Features::save($enabled);
        ActivityLogService::log('features.updated', null, [], ['enabled' => count($enabled)]);

        return back()->with('success', __('ফিচার পারমিশন সেভ হয়েছে।'));
    }

    public function testSms(Request $request, SmsService $sms)
    {
        $data = $request->validate(['phone' => ['required', 'regex:/^01[3-9]\d{8}$/']]);
        $ok = $sms->send($data['phone'], __('টেস্ট SMS') . ' — ' . \App\Models\Setting::get('company_name'), 'test', $request->user()->id, now: true);

        if ($sms->isFake()) {
            return back()->with('error', __('SMS প্রোভাইডার সেট করা নেই (log মোড), তাই আসল SMS যায়নি। "পেমেন্ট ও SMS সেটআপ → SMS" পেজে API দিন।'));
        }

        return back()->with($ok ? 'success' : 'error', $ok ? __('SMS পাঠানো হয়েছে।') : __('SMS যায়নি। SMS লগে প্রোভাইডারের উত্তর দেখুন।'));
    }
}

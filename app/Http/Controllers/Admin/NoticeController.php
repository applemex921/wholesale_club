<?php

namespace App\Http\Controllers\Admin;

use App\Models\Notice;
use App\Models\Shop;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;

/** নোটিশ বোর্ড (সুপার অ্যাডমিন): দোকানদার/ম্যানেজারের ড্যাশবোর্ডের উপরে ঘোষণা দেখায় (যেমন "শুক্রবার শপ বন্ধ")। */
class NoticeController extends AdminController
{
    public function index()
    {
        return view('admin.notices.index', [
            'notices' => Notice::with('shop')->latest()->paginate(30),
            'shops' => Shop::orderBy('name')->get(['id', 'name']),
            'blank' => new Notice(['area_scope' => 'all']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'body' => ['nullable', 'string', 'max:1000'],
            'audience' => ['required', 'in:all,shopkeeper,shop_manager'],
            'shop_id' => ['nullable', 'exists:shops,id'],
            'level' => ['required', 'in:info,success,warning,danger'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ] + Notice::areaRules());
        unset($data['area_scope'], $data['area_districts'], $data['area_upazilas'], $data['area_shops']);
        $notice = Notice::create($data + ['is_active' => true]);
        $notice->syncAreasFrom($request); // v5.0: সারা বাংলাদেশ / নির্দিষ্ট এলাকা
        ActivityLogService::log('notice.created', $notice);

        return back()->with('success', __('নোটিশ প্রকাশ হয়েছে।'));
    }

    public function toggle(Notice $notice)
    {
        $notice->update(['is_active' => ! $notice->is_active]);

        return back()->with('success', __('আপডেট হয়েছে।'));
    }

    public function destroy(Notice $notice)
    {
        $notice->delete();

        return back()->with('success', __('নোটিশ ডিলিট হয়েছে।'));
    }
}

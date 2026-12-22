<?php

namespace App\Http\Controllers\Admin;

use App\Models\Banner;
use App\Models\Setting;
use App\Services\ActivityLogService;
use App\Support\Brand;
use App\Support\PublicImage;
use Illuminate\Http\Request;

/**
 * ড্যাশবোর্ডের স্লাইডার ব্যানার (শুধু সুপার অ্যাডমিন)। আনলিমিটেড ব্যানার, কাকে দেখাবে (সবাই/দোকানদার/ম্যানেজার),
 * কবে থেকে কবে পর্যন্ত, সিরিয়াল। স্লাইড কত সেকেন্ড পরপর বদলাবে → banner_interval সেটিং (এই পেজের উপরে)।
 */
class BannerController extends AdminController
{
    public function index()
    {
        return view('admin.banners.index', [
            'banners' => Banner::with('areaTargets.district', 'areaTargets.upazila', 'areaTargets.shop')->orderBy('sort')->orderByDesc('id')->paginate(30),
            'interval' => Setting::get('banner_interval', 5),
            'showWelcome' => Setting::enabled('banner_show_welcome'),
        ]);
    }

    public function create()
    {
        return view('admin.banners.form', ['banner' => new Banner(['audience' => 'all', 'theme' => 'violet', 'is_active' => true, 'sort' => 0, 'placement' => 'dashboard', 'area_scope' => 'all', 'side_logo' => 'site', 'show_app_button' => true])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, true);
        $banner = Banner::create($data);
        $banner->syncAreasFrom($request);
        ActivityLogService::log('banner.created', $banner);

        return redirect()->route('admin.banners.index')->with('success', __('ব্যানার যোগ হয়েছে।'));
    }

    public function edit(Banner $banner)
    {
        return view('admin.banners.form', compact('banner'));
    }

    public function update(Request $request, Banner $banner)
    {
        $data = $this->validated($request, false, $banner);
        $banner->update($data);
        $banner->syncAreasFrom($request);
        ActivityLogService::log('banner.updated', $banner);

        return redirect()->route('admin.banners.index')->with('success', __('ব্যানার আপডেট হয়েছে।'));
    }

    public function destroy(Banner $banner)
    {
        PublicImage::delete($banner->image_path, $banner->sideLogoPath(), $banner->sideLogoPath() ? Brand::cleanName($banner->sideLogoPath()) : null);
        $banner->delete();
        ActivityLogService::log('banner.deleted', $banner);

        return back()->with('success', __('ব্যানার ডিলিট হয়েছে।'));
    }

    public function toggle(Banner $banner)
    {
        $banner->update(['is_active' => ! $banner->is_active]);

        return back()->with('success', __('আপডেট হয়েছে।'));
    }

    /** স্লাইডের সময় (সেকেন্ড) + স্বাগতম স্লাইড অন/অফ */
    public function settings(Request $request)
    {
        $data = $request->validate(['banner_interval' => ['required', 'integer', 'min:2', 'max:60']]);
        Setting::set('banner_interval', $data['banner_interval']);
        Setting::set('banner_show_welcome', $request->boolean('banner_show_welcome') ? '1' : '0');

        return back()->with('success', __('স্লাইডার সেটিং সেভ হয়েছে।'));
    }

    private function validated(Request $request, bool $creating, ?Banner $banner = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'subtitle' => ['nullable', 'string', 'max:300'],
            'image' => [$creating ? 'nullable' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'link_url' => ['nullable', 'string', 'max:255', 'regex:#^(https?://|/)#'],
            'button_text' => ['nullable', 'string', 'max:40'],
            'audience' => ['required', 'in:' . implode(',', Banner::AUDIENCES)],
            'theme' => ['required', 'in:' . implode(',', Banner::THEMES)],
            'sort' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'placement' => ['nullable', 'in:' . implode(',', Banner::PLACEMENTS)],
            'side_mode' => ['nullable', 'in:none,site,custom'],
            'side_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ] + Banner::areaRules(), ['link_url.regex' => __('লিংক http:// বা https:// অথবা / দিয়ে শুরু হতে হবে।')]);
        $data['is_active'] = $request->boolean('is_active');
        $data['placement'] = $data['placement'] ?? 'dashboard';
        unset($data['area_scope'], $data['area_districts'], $data['area_upazilas'], $data['area_shops']);
        $data['sort'] = (int) ($data['sort'] ?? 0);
        unset($data['image'], $data['side_mode'], $data['side_image']);
        $data['show_app_button'] = $request->boolean('show_app_button');
        // ডান পাশের লোগো: কিছু না / সাইটের লোগো / নিজের ছবি
        $mode = $request->input('side_mode', 'site');
        $oldSide = $banner?->sideLogoPath();
        if ($mode === 'custom' && $request->hasFile('side_image')) {
            PublicImage::delete($oldSide, $oldSide ? Brand::cleanName($oldSide) : null);
            $data['side_logo'] = PublicImage::store($request->file('side_image'), 'banners', 800);
        } elseif ($mode === 'custom' && $oldSide) {
            $data['side_logo'] = $oldSide; // আগের ছবিই থাকবে
        } else {
            if ($oldSide) {
                PublicImage::delete($oldSide, Brand::cleanName($oldSide));
            }
            $data['side_logo'] = $mode === 'none' ? '' : 'site'; // custom বাছাই করে ছবি না দিলে সাইটের লোগো
        }
        if ($request->hasFile('image')) {
            PublicImage::delete($banner?->image_path);
            $data['image_path'] = PublicImage::store($request->file('image'), 'banners', 1800);
        } elseif ($request->boolean('remove_image') && $banner) {
            PublicImage::delete($banner->image_path);
            $data['image_path'] = null;
        }

        return $data;
    }
}

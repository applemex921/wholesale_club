<?php

namespace App\Http\Controllers\Admin;

use App\Models\Setting;
use App\Services\ActivityLogService;
use App\Support\Agreement;
use App\Support\OtpPoints;
use App\Support\SmsText;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * v6.1 সুপার অ্যাডমিনের নতুন পেজগুলো (সব কোড ছাড়াই, অ্যাডমিন প্যানেল থেকে):
 *   otp()        → OTP ও SMS: কোথায় কোথায় OTP যায় (অন/অফ), "পেজে ঢোকার আগে OTP" (যত খুশি যোগ), প্রতিটা SMS অন/অফ
 *   agreement()  → ক্রেডিট এগ্রিমেন্টের লেখা ও ডিজাইন A–Z, নমুনা PDF
 *   seo()        → SEO + Facebook Pixel + Google Analytics/Tag Manager + গুগল/ফেসবুক ভেরিফিকেশন + রিডাইরেক্ট
 *   display()    → প্রোডাক্টের ছবির আকার/সাইজ, অটো স্লাইড
 */
class SiteController extends AdminController
{
    // ---------------- OTP ও SMS ----------------

    public function otp()
    {
        return view('admin.site.otp', [
            'builtin' => OtpPoints::BUILTIN,
            'gates' => OtpPoints::gates(),
            'suggest' => OtpPoints::SUGGEST,
            'labels' => SmsText::LABELS,
            'deliveryMode' => (string) Setting::get('delivery_otp_mode', 'credit'),
        ]);
    }

    public function saveOtp(Request $request)
    {
        $request->validate([
            'gates' => ['nullable', 'array', 'max:60'],
            'gates.*.label' => ['nullable', 'string', 'max:80'],
            'gates.*.path' => ['nullable', 'string', 'max:200'],
            'gates.*.minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'delivery_otp_mode' => ['required', 'in:credit,all,none'],
        ]);
        foreach (OtpPoints::BUILTIN as $k => [$label, $desc, $setting]) {
            Setting::set($setting, $request->boolean('builtin.' . $k) ? '1' : '0');
        }
        Setting::set('delivery_otp_mode', $request->input('delivery_otp_mode'));
        Setting::set('register_password', $request->boolean('register_password') ? '1' : '0');

        $gates = [];
        foreach ((array) $request->input('gates', []) as $g) {
            $path = OtpPoints::cleanPath((string) ($g['path'] ?? ''));
            if ($path === '' || in_array($path, ['login', 'admin/login', 'otp-check', 'register', 'logout'], true)) {
                continue; // লগইন/OTP পেজে গেট দিলে কেউ ঢুকতেই পারবে না
            }
            $gates[] = [
                'id' => preg_match('/^[a-z0-9_\-]{2,40}$/', (string) ($g['id'] ?? '')) ? $g['id'] : 'g' . Str::lower(Str::random(8)),
                'label' => trim((string) ($g['label'] ?? '')) ?: $path,
                'path' => $path,
                'minutes' => (int) ($g['minutes'] ?? 30) ?: 30,
                'on' => ! empty($g['on']),
            ];
        }
        OtpPoints::save($gates);

        foreach (array_keys(SmsText::LABELS) as $key) {
            if (str_starts_with($key, 'otp')) {
                continue;
            }
            Setting::set('sms_off_' . $key, $request->boolean('sms.' . $key) ? null : '1');
        }
        ActivityLogService::log('settings.otp_updated', null);

        return back()->with('success', __('OTP ও SMS সেটিং সেভ হয়েছে।'));
    }

    // ---------------- এগ্রিমেন্ট ----------------

    public function agreement()
    {
        $v = [];
        foreach (array_keys(Agreement::DEFAULTS) as $k) {
            $v[$k] = Agreement::get($k);
        }
        foreach (array_keys(Agreement::TOGGLES) as $k) {
            $v[$k] = Agreement::on($k) ? '1' : '0';
        }

        return view('admin.site.agreement', ['v' => $v, 'mode' => Setting::get('agr_mode') === 'html' ? 'html' : 'builder', 'html' => (string) Setting::get('agr_html'), 'vars' => Agreement::VARS, 'sample' => Agreement::sampleHtml()]);
    }

    public function saveAgreement(Request $request)
    {
        $rules = ['agr_mode' => ['required', 'in:builder,html'], 'agr_html' => ['nullable', 'string', 'max:100000']];
        foreach (array_keys(Agreement::DEFAULTS) as $k) {
            if ($k !== 'agr_html' && ! isset(Agreement::TOGGLES[$k])) {
                $rules[$k] = ['nullable', 'string', 'max:20000'];
            }
        }
        $rules['agr_color'] = ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'];
        $rules['agr_accent'] = ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'];
        $rules['agr_font_size'] = ['nullable', 'numeric', 'min:7', 'max:14'];
        $data = $request->validate($rules);
        foreach ($data as $k => $val) {
            Setting::set($k, $val === null ? '' : $val);
        }
        foreach (array_keys(Agreement::TOGGLES) as $k) {
            Setting::set($k, $request->boolean($k) ? '1' : '0');
        }
        if ($request->boolean('reset')) {
            foreach (array_keys(Agreement::DEFAULTS) as $k) {
                Setting::set($k, null);
            }
            Setting::set('agr_mode', 'builder');
        }
        ActivityLogService::log('settings.agreement_updated', null);

        return $request->boolean('preview') ? redirect()->route('admin.agreement.preview') : back()->with('success', __('এগ্রিমেন্ট সেভ হয়েছে। নতুন ক্রেডিট অর্ডারে এভাবেই তৈরি হবে।'));
    }

    /** নমুনা PDF — সর্বশেষ ক্রেডিট অর্ডার দিয়ে (না থাকলে নমুনা তথ্য দিয়ে); কিছু সেভ হয় না */
    public function agreementPreview(\App\Services\VoucherService $vouchers)
    {
        $order = \App\Models\Order::where('payment_type', 'credit')->with('items', 'shop', 'plan', 'shopkeeper.profile.upazila.district')->latest('id')->first();
        if (! $order) {
            $user = new \App\Models\User(['name' => 'নমুনা ক্রেতা', 'phone' => '01700000000']);
            $profile = new \App\Models\ShopkeeperProfile(['business_name' => 'নমুনা স্টোর', 'address' => 'বাজার রোড']);
            $order = new \App\Models\Order(['order_no' => 'ORD-SAMPLE', 'total' => '10000.00', 'down_payment' => '0.00', 'payment_type' => 'credit']);
            $order->placed_at = now();
            $item = new \App\Models\OrderItem(['product_name_snapshot' => 'নমুনা পণ্য', 'qty' => 10, 'unit_price' => '1000.00', 'line_total' => '10000.00']);
            $order->setRelation('items', collect([$item]));
            $order->setRelation('shop', null);
            $order->setRelation('plan', null);
            $user->setRelation('profile', $profile);
            $order->setRelation('shopkeeper', $user);
        }
        $qr = (string) \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(110)->margin(0)->generate(route('home'));
        $html = view('voucher.agreement', [
            'order' => $order, 'plan' => $order->plan, 'profile' => $order->shopkeeper->profile ?? new \App\Models\ShopkeeperProfile(), 'user' => $order->shopkeeper,
            'voucherNo' => 'AG-PREVIEW', 'agreementNo' => null, 'invoiceNo' => null, 'version' => 1, 'qrSvg' => $qr,
            'photo' => null, 'signature' => null, 'company' => Setting::get('company_name'), 'terms' => Agreement::get('agr_terms'), 'helpline' => Setting::get('company_phone'),
        ])->render();
        $pdf = $vouchers->pdfFromHtml($html, 'AG-PREVIEW');

        return response($pdf, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="agreement-preview.pdf"', 'Cache-Control' => 'no-store']);
    }

    // ---------------- SEO + Pixel ----------------

    private const SEO_KEYS = [
        'seo_title', 'seo_description', 'seo_keywords', 'seo_index', 'seo_public_products', 'seo_public_prices', 'seo_google_verify', 'seo_bing_verify', 'seo_fb_domain_verify',
        'seo_home_title', 'seo_home_description', 'seo_login_title', 'seo_register_title', 'seo_shop_title', 'seo_shop_description',
        'seo_org_type', 'seo_facebook', 'seo_youtube', 'seo_instagram', 'seo_twitter', 'seo_linkedin', 'seo_whatsapp', 'seo_redirects', 'seo_robots_extra',
        'seo_head_code', 'seo_body_code', 'fb_pixel_id', 'fb_pixel_enabled', 'ga4_id', 'gtm_id', 'analytics_enabled', 'company_address', 'company_phone', 'company_tagline',
    ];

    public function seo()
    {
        $v = [];
        foreach (self::SEO_KEYS as $k) {
            $v[$k] = Setting::get($k);
        }

        return view('admin.site.seo', ['v' => $v, 'checks' => \App\Support\Seo::checklist()]);
    }

    public function saveSeo(Request $request)
    {
        $data = $request->validate([
            'seo_title' => ['nullable', 'string', 'max:70'], 'seo_description' => ['nullable', 'string', 'max:300'], 'seo_keywords' => ['nullable', 'string', 'max:500'],
            'seo_home_title' => ['nullable', 'string', 'max:70'], 'seo_home_description' => ['nullable', 'string', 'max:300'],
            'seo_login_title' => ['nullable', 'string', 'max:70'], 'seo_register_title' => ['nullable', 'string', 'max:70'],
            'seo_shop_title' => ['nullable', 'string', 'max:70'], 'seo_shop_description' => ['nullable', 'string', 'max:300'],
            'seo_google_verify' => ['nullable', 'string', 'max:200'], 'seo_bing_verify' => ['nullable', 'string', 'max:200'], 'seo_fb_domain_verify' => ['nullable', 'string', 'max:200'],
            'seo_org_type' => ['nullable', 'in:Organization,Store,LocalBusiness,OnlineStore'],
            'seo_facebook' => ['nullable', 'url', 'max:255'], 'seo_youtube' => ['nullable', 'url', 'max:255'], 'seo_instagram' => ['nullable', 'url', 'max:255'],
            'seo_twitter' => ['nullable', 'url', 'max:255'], 'seo_linkedin' => ['nullable', 'url', 'max:255'], 'seo_whatsapp' => ['nullable', 'string', 'max:30'],
            'seo_redirects' => ['nullable', 'string', 'max:20000'], 'seo_robots_extra' => ['nullable', 'string', 'max:5000'],
            'seo_head_code' => ['nullable', 'string', 'max:20000'], 'seo_body_code' => ['nullable', 'string', 'max:20000'],
            'fb_pixel_id' => ['nullable', 'regex:/^\d{6,20}$/'], 'ga4_id' => ['nullable', 'regex:/^G-[A-Z0-9]{4,15}$/i'], 'gtm_id' => ['nullable', 'regex:/^GTM-[A-Z0-9]{4,12}$/i'],
            'company_address' => ['nullable', 'string', 'max:255'], 'company_phone' => ['nullable', 'string', 'max:40'], 'company_tagline' => ['nullable', 'string', 'max:150'],
            'og_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], ['fb_pixel_id.regex' => __('Pixel ID শুধু সংখ্যা (যেমন 1234567890123456)।'), 'ga4_id.regex' => __('GA4 ID দেখতে G-XXXXXXX এর মতো।'), 'gtm_id.regex' => __('GTM ID দেখতে GTM-XXXXXX এর মতো।')]);
        foreach (['seo_index', 'seo_public_products', 'seo_public_prices', 'fb_pixel_enabled', 'analytics_enabled'] as $b) {
            $data[$b] = $request->boolean($b) ? '1' : '0';
        }
        if ($request->hasFile('og_image')) {
            $path = 'branding/og-' . Str::random(8) . '.jpg';
            $img = \Intervention\Image\Laravel\Facades\Image::read($request->file('og_image')->getRealPath())->cover(1200, 630)->toJpeg(85);
            \Illuminate\Support\Facades\Storage::disk('public')->put($path, (string) $img);
            Setting::set('seo_og_image', $path);
        }
        if ($request->boolean('remove_og')) {
            Setting::set('seo_og_image', '');
        }
        unset($data['og_image']);
        foreach ($data as $k => $val) {
            Setting::set($k, $val);
        }
        ActivityLogService::log('settings.seo_updated', null);

        return back()->with('success', __('SEO ও ট্র্যাকিং সেটিং সেভ হয়েছে।'));
    }

    // ---------------- প্রোডাক্টের ছবি ----------------

    public function display()
    {
        return view('admin.site.display', ['v' => collect(['product_img_ratio', 'product_img_fit', 'product_card_size', 'product_img_max', 'product_img_autoplay', 'product_img_speed'])
            ->mapWithKeys(fn ($k) => [$k => Setting::get($k)])->all()]);
    }

    public function saveDisplay(Request $request)
    {
        $data = $request->validate([
            'product_img_ratio' => ['required', 'in:square,portrait,landscape,wide'],
            'product_img_fit' => ['required', 'in:cover,contain'],
            'product_card_size' => ['required', 'in:small,medium,large'],
            'product_img_max' => ['required', 'integer', 'min:600', 'max:2000'],
            'product_img_speed' => ['required', 'numeric', 'min:0.6', 'max:6'],
        ]);
        $data['product_img_autoplay'] = $request->boolean('product_img_autoplay') ? '1' : '0';
        foreach ($data as $k => $val) {
            Setting::set($k, (string) $val);
        }

        return back()->with('success', __('প্রোডাক্টের ছবির সেটিং সেভ হয়েছে।'));
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Models\CardGateway;
use App\Models\Setting;
use App\Services\ActivityLogService;
use App\Support\Gateway;
use App\Support\GatewayCatalog;
use App\Support\PwaKit;
use App\Exceptions\BusinessException;
use Illuminate\Support\Facades\Http;
use App\Support\PublicImage;
use App\Support\SmsText;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * সুপার অ্যাডমিনের "সেটআপ" পেজগুলো (ট্যাব):
 *   payments → SSLCommerz, সরাসরি বিকাশ (Tokenized API), ম্যানুয়াল পেমেন্ট, অনলাইন অর্ডারের মেয়াদ
 *   sms      → যেকোনো SMS কোম্পানির API key / sender id / কাস্টম URL + টেস্ট SMS + সব SMS এর লেখা (টেমপ্লেট)
 *   app      → অ্যাপ ফাইল (APK/ZIP) আপলোড, প্লে-স্টোর লিংক, "অ্যাপ নিন" বাটন, PWA
 *   branding → লোগো, ট্যাগলাইন
 *   rules    → PDF v1.1 এর নিয়ম: ডেলিভারি OTP, ডাউন পেমেন্ট, টপআপ লিমিট, লো-স্টক, ডিফল্ট, সেশন টাইমআউট, 2FA
 *   legal    → শর্তাবলী ও প্রাইভেসি পলিসি (ভার্সনসহ)
 * API key/পাসওয়ার্ড DB তে এনক্রিপ্ট হয়ে থাকে (Setting::SECRETS); ফাঁকা রাখলে আগের মান থেকে যায়।
 */
class IntegrationController extends AdminController
{
    public const TABS = ['payments', 'sms', 'app', 'branding', 'rules', 'legal'];

    /**
     * v6.0: ওয়েব অ্যাপ কিট (Laravel PWA Kit .zip) টুকরো করে আপলোড।
     * ব্রাউজার ফাইলটা ১ MB এর টুকরোয় পাঠায় → storage/app/tmp/kit-{id}.part এ জোড়া লাগে → শেষ টুকরোয় PwaKit::import।
     * ফলে php.ini এর upload_max_filesize / post_max_size যত ছোটই হোক, কিট যত MB এরই হোক আপলোড হয়।
     */
    public function kitChunk(Request $request)
    {
        $data = $request->validate([
            'upload_id' => ['required', 'string', 'regex:/^[A-Za-z0-9]{16,40}$/'],
            'index' => ['required', 'integer', 'min:0'],
            'total' => ['required', 'integer', 'min:1', 'max:4096'], // সর্বোচ্চ ~৪ GB
            'name' => ['required', 'string', 'max:200'],
            'chunk' => ['required', 'file', 'max:4096'],
        ]);
        if (strtolower(pathinfo($data['name'], PATHINFO_EXTENSION)) !== 'zip') {
            return response()->json(['ok' => false, 'message' => __('ওয়েব অ্যাপ কিট শুধু .zip ফাইল হতে হবে।')], 422);
        }
        $disk = Storage::disk('local');
        $part = 'tmp/kit-' . $data['upload_id'] . '.part';
        $full = $disk->path($part);
        $index = (int) $data['index'];
        $total = (int) $data['total'];
        if ($index >= $total) {
            return response()->json(['ok' => false, 'message' => __('আপলোড ভুল হয়েছে, আবার চেষ্টা করুন।')], 422);
        }
        if ($index === 0) {
            // পুরনো অসমাপ্ত আপলোড (১ দিনের বেশি) মুছে ফেলা
            foreach ($disk->files('tmp') as $f) {
                if (str_starts_with(basename($f), 'kit-') && $disk->lastModified($f) < now()->subDay()->getTimestamp()) {
                    $disk->delete($f);
                }
            }
            $disk->makeDirectory('tmp');
            $disk->put($part, '');
            $disk->put($part . '.next', '0');
        }
        // টুকরো ঠিক ক্রমে আসছে কিনা (একই টুকরো আবার এলে — নেট সমস্যায় রিট্রাই — আগেরটাই ধরা হয়)
        $next = $disk->exists($part . '.next') ? (int) $disk->get($part . '.next') : -1;
        if ($next < 0 || ! is_file($full)) {
            return response()->json(['ok' => false, 'message' => __('আপলোড শুরু থেকে আবার করুন।')], 422);
        }
        if ($index < $next) {
            return response()->json(['ok' => true, 'done' => false, 'next' => $next]);
        }
        if ($index > $next) {
            return response()->json(['ok' => false, 'message' => __('আপলোড ভুল হয়েছে, আবার চেষ্টা করুন।')], 422);
        }
        $in = fopen($request->file('chunk')->getRealPath(), 'rb');
        $out = fopen($full, 'ab');
        stream_copy_to_stream($in, $out);
        fclose($in);
        fclose($out);
        $disk->put($part . '.next', (string) ($index + 1));

        if ($index + 1 < $total) {
            return response()->json(['ok' => true, 'done' => false, 'next' => $index + 1]);
        }

        // শেষ টুকরো → কিট বসানো
        @set_time_limit(300);
        try {
            $kit = PwaKit::import($full, $data['name']);
        } catch (BusinessException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        } finally {
            $disk->delete([$part, $part . '.next']);
        }
        Setting::set('pwa_enabled', '1');
        ActivityLogService::log('settings.pwa_kit', null, [], ['file' => $kit['file'], 'icons' => count($kit['icons']), 'chunks' => $total]);
        session()->flash('success', __('ওয়েব অ্যাপ কিট বসানো হয়েছে। এখন "অ্যাপ নিন" এ "ডাউনলোড অ্যাপ" দেখাবে।'));

        return response()->json(['ok' => true, 'done' => true, 'message' => __('ওয়েব অ্যাপ কিট বসানো হয়েছে। এখন "অ্যাপ নিন" এ "ডাউনলোড অ্যাপ" দেখাবে।')]);
    }

    public function edit(string $tab = 'payments')
    {
        abort_unless(in_array($tab, self::TABS, true), 404);
        if ($tab === 'app') {
            PwaKit::adoptStoredKits(); // আগে ভুল ঘরে দেওয়া কিট zip → কিট হিসেবে বসে যায়
        }
        $s = collect(Setting::DEFAULTS)->mapWithKeys(fn ($v, $k) => [$k => in_array($k, Setting::SECRETS, true) ? '' : Setting::get($k)]);
        foreach (GatewayCatalog::KEYS as $g) {
            foreach (GatewayCatalog::EXTRA as $f) {
                $s['gw_' . $g . '_' . $f] = Setting::get('gw_' . $g . '_' . $f);
            }
        }
        $secretSet = collect(Setting::SECRETS)->mapWithKeys(fn ($k) => [$k => (string) Setting::get($k) !== '']);

        return view('admin.integrations.edit', [
            'tab' => $tab,
            's' => $s,
            'secretSet' => $secretSet,
            'gateways' => $tab === 'payments' ? GatewayCatalog::all() : [],
            'cards' => $tab === 'payments' ? CardGateway::orderBy('sort')->orderBy('id')->get() : collect(),
            'sms' => Gateway::sms(),
            'templates' => collect(SmsText::DEFAULTS)->mapWithKeys(fn ($v, $k) => [$k => ['label' => SmsText::LABELS[$k] ?? $k, 'value' => SmsText::template($k), 'default' => $v]]),
            'files' => [
                'apk' => Setting::get('app_apk_path') && Storage::disk('local')->exists((string) Setting::get('app_apk_path')),
                'desktop' => Setting::get('app_desktop_path') && Storage::disk('local')->exists((string) Setting::get('app_desktop_path')),
            ],
            'kit' => $tab === 'app' ? PwaKit::current() : null,
            // MRAM SMS এর বাকি ব্যালেন্স (৫ মিনিট ক্যাশ; সার্ভারে না পৌঁছালে দেখায় না)
            'smsBalance' => $tab === 'sms' && Gateway::sms()['driver'] === 'mram'
                ? rescue(fn () => \Illuminate\Support\Facades\Cache::remember('mram.balance.' . md5((string) Gateway::sms()['api_key']), 300, fn () => \App\Services\Sms\MramDriver::balance((string) Gateway::sms()['api_key'])), null, false)
                : null,
        ]);
    }

    public function update(Request $request, string $tab)
    {
        abort_unless(in_array($tab, self::TABS, true), 404);
        $rules = match ($tab) {
            'payments' => GatewayCatalog::rules() + [
                'online_order_expiry_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
                'gateway_fee_payer' => ['required', 'in:company,shopkeeper'], 'gateway_fee_percent' => ['required', 'numeric', 'min:0', 'max:10'],
            ],
            'sms' => [
                'sms_driver' => ['required', 'in:log,' . implode(',', \App\Services\SmsService::REAL_DRIVERS)],
                'sms_api_key' => ['nullable', 'string', 'max:500'], 'sms_sender_id' => ['nullable', 'string', 'max:50'],
                'sms_username' => ['nullable', 'string', 'max:100'], 'sms_password' => ['nullable', 'string', 'max:200'],
                'sms_custom_url' => ['nullable', 'required_if:sms_driver,custom', 'url', 'max:500'],
                'sms_custom_method' => ['required', 'in:GET,POST'],
                'sms_custom_body' => ['required', 'in:query,form,json'],
                'sms_custom_auth' => ['required', 'in:none,basic,bearer'],
                'sms_custom_params' => ['nullable', 'required_if:sms_driver,custom', 'string', 'max:2000'],
                'sms_custom_headers' => ['nullable', 'string', 'max:2000'],
                'sms_custom_success' => ['nullable', 'string', 'max:100'],
                'sms_twilio_sid' => ['nullable', 'required_if:sms_driver,twilio', 'string', 'max:100'],
                'sms_twilio_token' => ['nullable', 'string', 'max:200'],
                'sms_twilio_from' => ['nullable', 'required_if:sms_driver,twilio', 'string', 'max:50'],
                'tpl' => ['array'], 'tpl.*' => ['nullable', 'string', 'max:480'],
            ],
            'app' => [
                'app_playstore_url' => ['nullable', 'url', 'max:300', 'regex:#^https://#'],
                'app_apk_version' => ['nullable', 'string', 'max:30'],
                'app_desktop_version' => ['nullable', 'string', 'max:30'],
                'app_desktop_url' => ['nullable', 'url', 'max:500', 'regex:#^https://#'],
                'app_ua_token' => ['nullable', 'string', 'max:60', 'regex:/^[A-Za-z0-9_.\-]*$/'],
                'apk' => ['nullable', 'file', 'extensions:apk,zip,aab', 'max:204800'],
                'desktop' => ['nullable', 'file', 'extensions:exe,msi,zip,dmg,appimage,deb', 'max:204800'],
                'pwa_kit' => ['nullable', 'file', 'extensions:zip', 'max:2097152'],
            ],
            'branding' => [
                'company_name' => ['required', 'string', 'max:80'], 'company_tagline' => ['nullable', 'string', 'max:120'],
                'logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
            ],
            'rules' => [
                'delivery_otp_mode' => ['required', 'in:credit,all,none'],
                'down_payment_percent' => ['required', 'numeric', 'min:0', 'max:90'],
                'topup_min' => ['required', 'numeric', 'min:1'], 'topup_max' => ['required', 'numeric', 'gte:topup_min'],
                'topup_daily_max' => ['required', 'numeric', 'gte:topup_max'],
                'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:100000'],
                'default_after_days' => ['required', 'integer', 'min:7', 'max:365'],
                'admin_session_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
                'shopkeeper_session_minutes' => ['required', 'integer', 'min:5', 'max:10080'],
            ],
            'legal' => [
                'terms_version' => ['required', 'string', 'max:20'],
                'terms_text' => ['required', 'string', 'max:20000'], 'privacy_text' => ['required', 'string', 'max:20000'],
            ],
        };
        $data = $request->validate($rules, ['app_playstore_url.regex' => __('প্লে-স্টোর লিংক https:// দিয়ে শুরু হতে হবে।'), 'apk.extensions' => __('শুধু .apk, .aab বা .zip ফাইল দেওয়া যাবে।'),
            'desktop.extensions' => __('শুধু .exe, .msi, .zip, .dmg, .appimage বা .deb ফাইল দেওয়া যাবে।'), 'app_desktop_url.regex' => __('লিংক https:// দিয়ে শুরু হতে হবে।'),
            'pwa_kit.extensions' => __('ওয়েব অ্যাপ কিট শুধু .zip ফাইল হতে হবে।')]);

        $bools = [
            'payments' => array_merge(GatewayCatalog::bools(), ['manual_payment_enabled', 'card_payment_enabled']),
            'app' => ['app_button_enabled', 'pwa_enabled'],
            'sms' => ['sms_unicode', 'otp_show_on_screen'],
            'rules' => ['require_guarantor', 'admin_2fa'],
        ][$tab] ?? [];
        foreach ($bools as $b) {
            $data[$b] = $request->boolean($b) ? '1' : '0';
        }

        if ($tab === 'sms') {
            foreach ((array) $request->input('tpl', []) as $key => $text) {
                if (isset(SmsText::DEFAULTS[$key])) {
                    $text = trim((string) $text);
                    Setting::set('sms_tpl_' . $key, $text === '' || $text === SmsText::DEFAULTS[$key] ? null : $text);
                }
            }
            unset($data['tpl']);
        }
        if ($tab === 'app') {
            // v5.1 ওয়েব অ্যাপ কিট (Laravel PWA Kit .zip): ভেতরের আইকন/manifest/assetlinks বসে যায়, zip নিজে কখনো ডাউনলোডে যায় না।
            // ভুল করে APK বা ডেস্কটপের ঘরে কিট zip দিলেও সেটা কিট হিসেবেই বসবে।
            $kitFile = $request->file('pwa_kit');
            $kitSlot = null;
            foreach (['apk', 'desktop'] as $slot) {
                $f = $request->file($slot);
                if (! $kitFile && $f && strtolower($f->getClientOriginalExtension()) === 'zip' && PwaKit::looksLikeKit($f->getRealPath())) {
                    $kitFile = $f;
                    $kitSlot = $slot;
                }
            }
            if ($kitFile) {
                try {
                    PwaKit::import($kitFile->getRealPath(), $kitFile->getClientOriginalName());
                    $data['pwa_enabled'] = '1';
                } catch (BusinessException $e) {
                    return back()->withInput()->withErrors(['pwa_kit' => $e->getMessage()]);
                }
            } elseif ($request->boolean('remove_pwa_kit')) {
                PwaKit::remove();
            }
            unset($data['pwa_kit']);
            foreach (['apk', 'desktop'] as $slot) {
                $prefix = 'app_' . $slot . '_';
                if ($request->hasFile($slot) && $slot !== $kitSlot) {
                    $file = $request->file($slot);
                    $old = Setting::get($prefix . 'path');
                    $ext = strtolower($file->getClientOriginalExtension());
                    $name = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'app';
                    $path = $file->storeAs('app', $name . '-' . Str::random(6) . '.' . $ext, 'local');
                    if ($old && $old !== $path) {
                        Storage::disk('local')->delete($old);
                    }
                    $data[$prefix . 'path'] = $path;
                    $data[$prefix . 'name'] = $name . '.' . $ext;
                    $data[$prefix . 'size'] = (string) $file->getSize();
                } elseif ($request->boolean('remove_' . $slot)) {
                    Storage::disk('local')->delete((string) Setting::get($prefix . 'path'));
                    $data[$prefix . 'path'] = $data[$prefix . 'name'] = $data[$prefix . 'size'] = '';
                }
                unset($data[$slot]);
            }
        }
        if ($tab === 'payments') {
            foreach (GatewayCatalog::KEYS as $g) {
                $k = 'gw_' . $g . '_logo';
                if ($request->hasFile($k . '_file')) {
                    PublicImage::delete(Setting::get($k));
                    $data[$k] = PublicImage::store($request->file($k . '_file'), 'gateways', 256);
                } elseif ($request->boolean('remove_' . $k)) {
                    PublicImage::delete(Setting::get($k));
                    $data[$k] = '';
                }
                unset($data[$k . '_file']);
                if (isset($data['gw_' . $g . '_min'], $data['gw_' . $g . '_max']) && (float) $data['gw_' . $g . '_max'] > 0 && (float) $data['gw_' . $g . '_max'] < (float) $data['gw_' . $g . '_min']) {
                    return back()->withInput()->withErrors(['gw_' . $g . '_max' => __('সর্বোচ্চ জমা সর্বনিম্নের চেয়ে কম হতে পারে না।')]);
                }
            }
            if (! empty($data['stripe_currency'])) {
                $data['stripe_currency'] = strtolower($data['stripe_currency']);
            }
        }
        if ($tab === 'branding') {
            if ($request->hasFile('logo')) {
                PublicImage::delete(Setting::get('company_logo'), Setting::get('company_logo') ? \App\Support\Brand::cleanName((string) Setting::get('company_logo')) : null);
                $data['company_logo'] = PublicImage::store($request->file('logo'), 'branding', 512);
            } elseif ($request->boolean('remove_logo')) {
                PublicImage::delete(Setting::get('company_logo'), Setting::get('company_logo') ? \App\Support\Brand::cleanName((string) Setting::get('company_logo')) : null);
                $data['company_logo'] = '';
            }
            unset($data['logo']);
        }

        $changed = [];
        foreach ($data as $key => $value) {
            if (in_array($key, Setting::SECRETS, true) && ($value === null || $value === '')) {
                if ($request->boolean('clear_' . $key)) {
                    Setting::set($key, '');
                    $changed[] = $key;
                }
                continue; // ফাঁকা = আগের গোপন মান থাকবে
            }
            if ((string) Setting::get($key) !== (string) $value) {
                Setting::set($key, $value ?? '');
                $changed[] = $key;
            }
        }
        if ($changed) {
            ActivityLogService::log('settings.updated', null, [], ['tab' => $tab, 'keys' => implode(', ', $changed)]);
        }
        \Illuminate\Support\Facades\Cache::forget('bkash.token');
        if ($tab === 'payments') {
            // ক্রেডেনশিয়াল বদলালে পুরনো লগইন টোকেন বাদ, পরের পেমেন্টে নতুন টোকেন নেবে
            \Illuminate\Support\Facades\Cache::forget('bkash.id_token.' . md5((string) Setting::get('bkash_app_key') . Gateway::bkash()['base_url']));
            \Illuminate\Support\Facades\Cache::forget('shurjopay.token.' . md5((string) Setting::get('shurjopay_username') . Gateway::shurjopay()['base_url']));
        }

        return redirect()->route('admin.integrations.edit', $tab)->with('success', __('সেটিংস সেভ হয়েছে।'));
    }

    /** "সংযোগ পরীক্ষা": সেভ করা তথ্য দিয়ে গেটওয়েতে আসলেই ঢোকা যায় কিনা (কোনো টাকা কাটে না) */
    public function test(string $gateway)
    {
        try {
            [$ok, $msg] = match ($gateway) {
                'bkash' => $this->testBkash(),
                'nagad' => $this->testNagad(),
                'sslcommerz' => $this->testSslc(),
                'aamarpay' => $this->testAamarpay(),
                'shurjopay' => $this->testShurjopay(),
                'paystation' => $this->testPaystation(),
                'eps' => $this->testEps(),
                'stripe' => $this->testStripe(),
                default => abort(404),
            };
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            [$ok, $msg] = [false, __('গেটওয়ের সার্ভারে পৌঁছানো যায়নি (ইন্টারনেট/ফায়ারওয়াল দেখুন)।')];
        }
        ActivityLogService::log('settings.gateway_test', null, [], ['gateway' => $gateway, 'ok' => $ok ? 'yes' : 'no']);

        return back()->with($ok ? 'success' : 'error', $msg);
    }

    private function testStripe(): array
    {
        $c = Gateway::stripe();
        if (! str_starts_with($c['secret_key'], 'sk_')) {
            return [false, __('Stripe Secret Key (sk_...) দিন।')];
        }
        $res = Http::timeout(20)->withToken($c['secret_key'])->get('https://api.stripe.com/v1/balance');

        return $res->successful()
            ? [true, __('Stripe সংযোগ সফল।') . ' ' . (str_starts_with($c['secret_key'], 'sk_test_') ? __('(টেস্ট মোড)') : __('(লাইভ মোড)'))]
            : [false, __('Stripe সংযোগ ব্যর্থ:') . ' ' . ($res->json('error.message') ?? $res->status())];
    }

    private function testBkash(): array
    {
        $c = Gateway::bkash();
        if (! ($c['app_key'] && $c['app_secret'] && $c['username'] && $c['password'])) {
            return [false, __('বিকাশের ৪টা তথ্যই দিন, তারপর পরীক্ষা করুন।')];
        }
        $res = Http::timeout(20)->acceptJson()->withHeaders(['username' => $c['username'], 'password' => $c['password']])
            ->post($c['base_url'] . '/tokenized/checkout/token/grant', ['app_key' => $c['app_key'], 'app_secret' => $c['app_secret']]);

        return $res->json('id_token') ? [true, __('বিকাশ সংযোগ সফল।')] : [false, __('বিকাশ সংযোগ ব্যর্থ:') . ' ' . ($res->json('statusMessage') ?? $res->json('msg') ?? $res->status())];
    }

    private function testNagad(): array
    {
        $c = Gateway::nagad();
        if (! ($c['merchant_id'] && $c['merchant_number'] && $c['public_key'] && $c['private_key'])) {
            return [false, __('নগদের ৪টা তথ্যই দিন, তারপর পরীক্ষা করুন।')];
        }
        if (! openssl_get_publickey($c['public_key'])) {
            return [false, __('নগদের PG Public Key সঠিক নয়।')];
        }
        $priv = openssl_get_privatekey($c['private_key']);
        if (! $priv) {
            return [false, __('মার্চেন্ট প্রাইভেট কী সঠিক নয়।')];
        }
        openssl_sign('test', $sig, $priv, OPENSSL_ALGO_SHA256);

        return $sig ? [true, __('নগদের কী দুটো সঠিক। বাকি সংযোগ নগদ IP হোয়াইটলিস্ট করার পর প্রথম পেমেন্টে যাচাই হবে।')] : [false, __('সিগনেচার বানানো যায়নি।')];
    }

    private function testSslc(): array
    {
        $c = Gateway::sslc();
        if (! ($c['store_id'] && $c['store_password'])) {
            return [false, __('Store ID ও Password দিন।')];
        }
        $base = $c['sandbox'] ? 'https://sandbox.sslcommerz.com' : 'https://securepay.sslcommerz.com';
        $res = Http::timeout(20)->get($base . '/validator/api/merchantTransIDvalidationAPI.php', ['tran_id' => 'TEST' . now()->timestamp, 'store_id' => $c['store_id'], 'store_passwd' => $c['store_password'], 'format' => 'json']);
        $status = strtoupper((string) ($res->json('APIConnect') ?? ''));

        return $status === 'DONE' ? [true, __('SSLCommerz সংযোগ সফল।')] : [false, __('SSLCommerz সংযোগ ব্যর্থ:') . ' ' . ($status ?: $res->status())];
    }

    private function testAamarpay(): array
    {
        $c = Gateway::aamarpay();
        if (! ($c['store_id'] && $c['signature_key'])) {
            return [false, __('Store ID ও Signature Key দিন।')];
        }
        $res = Http::timeout(20)->acceptJson()->post($c['base_url'] . '/jsonpost.php', [
            'store_id' => $c['store_id'], 'signature_key' => $c['signature_key'], 'tran_id' => 'TEST' . now()->timestamp, 'amount' => '10', 'currency' => 'BDT',
            'desc' => 'connection test', 'cus_name' => 'Test', 'cus_email' => 'test@example.com', 'cus_phone' => '01700000000',
            'success_url' => url('/'), 'fail_url' => url('/'), 'cancel_url' => url('/'), 'type' => 'json',
        ]);

        return $res->json('payment_url') ? [true, __('aamarPay সংযোগ সফল।')] : [false, __('aamarPay সংযোগ ব্যর্থ:') . ' ' . mb_substr(json_encode($res->json() ?? $res->body(), JSON_UNESCAPED_UNICODE), 0, 200)];
    }

    private function testShurjopay(): array
    {
        $c = Gateway::shurjopay();
        if (! ($c['username'] && $c['password'])) {
            return [false, __('Username ও Password দিন।')];
        }
        $res = Http::timeout(20)->acceptJson()->post($c['base_url'] . '/api/get_token', ['username' => $c['username'], 'password' => $c['password']]);

        return $res->json('token') ? [true, __('shurjoPay সংযোগ সফল।')] : [false, __('shurjoPay সংযোগ ব্যর্থ:') . ' ' . ($res->json('message') ?? $res->status())];
    }

    /** PayStation: ৳১০ এর একটা টেস্ট পেমেন্ট লিংক বানিয়ে দেখে (কোনো টাকা কাটে না, লিংকটা কেউ খোলে না) */
    private function testPaystation(): array
    {
        $c = Gateway::paystation();
        if (! ($c['merchant_id'] && $c['password'])) {
            return [false, __('Merchant ID ও Password দিন।')];
        }
        $res = (new \App\Services\Gateways\PaystationGateway())->initiate([
            'invoice_number' => 'WCTEST' . now()->format('YmdHis') . random_int(100, 999),
            'payment_amount' => '10', 'cust_name' => 'Connection Test', 'cust_phone' => '01700000000',
            'cust_email' => 'test@example.com', 'callback_url' => url('/'), 'checkout_items' => 'connection test',
        ]);

        return $res->json('payment_url')
            ? [true, __('PayStation সংযোগ সফল।') . ($c['sandbox'] ? ' (Sandbox)' : '')]
            : [false, __('PayStation সংযোগ ব্যর্থ:') . ' ' . mb_substr((string) ($res->json('message') ?? $res->status()), 0, 200)];
    }

    /** v6.1 EPS: শুধু টোকেন নিয়ে দেখে (কোনো পেমেন্ট তৈরি হয় না) */
    private function testEps(): array
    {
        $c = Gateway::eps();
        if (! ($c['username'] && $c['password'] && $c['store_id'] && $c['hash_key'])) {
            return [false, __('EPS এর User Name, Password, Store ID ও Hash Key — চারটিই দিন। Hash Key EPS থেকে চেয়ে নিতে হয়।')];
        }
        $res = (new \App\Services\Gateways\EpsGateway())->tokenResponse();
        $token = $res->json('token') ?? $res->json('Token');

        return $token
            ? [true, __('EPS সংযোগ সফল।') . ($c['sandbox'] ? ' (Sandbox)' : '')]
            : [false, __('EPS সংযোগ ব্যর্থ:') . ' ' . mb_substr((string) ($res->json('errorMessage') ?? $res->json('ErrorMessage') ?? $res->json('message') ?? $res->status()), 0, 200)
                . ' — ' . __('User Name/Password আর Hash Key ঠিক আছে কিনা দেখুন।')];
    }
}

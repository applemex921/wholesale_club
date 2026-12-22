<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Setting;
use App\Models\User;
use App\Support\LogoCleaner;
use App\Support\PwaKit;
use Database\Seeders\CountrySeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * v5.1: লোগোর সাদা কোনা মোছা, প্রতিটি প্যানেলের আলাদা ব্যানার, ওয়েব অ্যাপ কিট (Laravel PWA Kit .zip), দুই অপশনের Get App।
 * চালাও: php artisan test --filter=V51FeaturesTest
 */
class V51FeaturesTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.locale' => 'bn']);
        Storage::fake('local');
        Storage::fake('public');
        $this->seed([CountrySeeder::class, LocationSeeder::class, SettingSeeder::class]);
        $this->owner = User::create(['name' => 'Owner', 'phone' => '01700000000', 'password' => 'admin12345', 'role' => 'super_admin', 'status' => 'active']);
    }

    private function kit(string $name = 'laravel-pwa-kit.zip'): UploadedFile
    {
        $tmp = tempnam(sys_get_temp_dir(), 'kit') . '.zip';
        copy(base_path('tests/fixtures/laravel-pwa-kit.zip'), $tmp);

        return new UploadedFile($tmp, $name, 'application/zip', null, true);
    }

    public function test_logo_cleaner_makes_white_corners_transparent(): void
    {
        $im = imagecreatetruecolor(100, 100);
        imagefill($im, 0, 0, imagecolorallocate($im, 255, 255, 255));
        imagefilledellipse($im, 50, 50, 70, 70, imagecolorallocate($im, 200, 30, 30));
        $src = tempnam(sys_get_temp_dir(), 'logo') . '.png';
        $dest = tempnam(sys_get_temp_dir(), 'clean') . '.png';
        imagepng($im, $src);

        LogoCleaner::clean($src, $dest);
        $out = imagecreatefrompng($dest);
        $corner = imagecolorsforindex($out, imagecolorat($out, 1, 1));
        $centre = imagecolorsforindex($out, imagecolorat($out, 50, 50));

        $this->assertSame(127, $corner['alpha'], 'কোনার সাদা অংশ স্বচ্ছ হওয়া উচিত');
        $this->assertSame(0, $centre['alpha'], 'লোগোর ভেতর অপরিবর্তিত থাকবে');
        $this->assertSame(200, $centre['red']);
    }

    public function test_super_admin_can_target_banner_to_every_panel(): void
    {
        foreach (['admin', 'field', 'zonal_manager', 'delivery_man', 'supplier'] as $aud) {
            $this->actingAs($this->owner)->post(route('admin.banners.store'), [
                'title' => 'Banner ' . $aud, 'audience' => $aud, 'theme' => 'violet', 'is_active' => 1, 'placement' => 'dashboard', 'area_scope' => 'all',
            ])->assertSessionHasNoErrors();
        }
        $this->assertSame(5, Banner::count());

        $this->assertSame('admin', Banner::audienceFor($this->owner));
        $this->assertSame('field', Banner::audienceFor(new User(['role' => 'field_officer'])));
        $this->assertSame('supplier', Banner::audienceFor(new User(['role' => 'supplier'])));
        $this->assertSame(['Banner admin'], Banner::liveFor('admin')->pluck('title')->all());

        // সুপার অ্যাডমিনের ড্যাশবোর্ডে শুধু অ্যাডমিন প্যানেলের ব্যানার
        $this->actingAs($this->owner)->get(route('admin.dashboard'))->assertOk()->assertSee('Banner admin')->assertDontSee('Banner supplier');
    }

    public function test_pwa_kit_zip_installs_icons_and_is_never_downloadable(): void
    {
        $this->actingAs($this->owner)->put(route('admin.integrations.update', 'app'), [
            'pwa_kit' => $this->kit(), 'app_button_enabled' => 1,
        ])->assertSessionHasNoErrors();

        $kit = PwaKit::current();
        $this->assertNotNull($kit);
        $this->assertSame('#0f766e', $kit['theme_color']);
        $this->assertCount(3, $kit['icons']);
        $this->assertContains('maskable', array_column($kit['icons'], 'purpose'));
        $this->assertTrue(Setting::enabled('pwa_enabled'));
        // শুধু ছবি কপি হয় — php / sw.js / apk নয়
        $files = Storage::disk('public')->allFiles($kit['dir']);
        $this->assertCount(4, $files);
        foreach ($files as $f) {
            $this->assertMatchesRegularExpression('/\.png$/', $f);
        }
        $this->assertSame('', (string) Setting::get('app_apk_path'));

        $m = $this->get(route('app.manifest'))->assertOk()->json();
        $this->assertSame('#0f766e', $m['theme_color']);
        $this->assertCount(3, $m['icons']);
        $this->get('/.well-known/assetlinks.json')->assertOk()->assertJsonPath('0.target.package_name', 'com.example.app');

        // হোম পেজে দুইটা অপশন: ইনস্টল + প্লে স্টোর; zip এর কোনো লিংক নেই
        Setting::set('app_playstore_url', 'https://play.google.com/store/apps/details?id=x');
        $this->get('/')->assertOk()->assertSee('ডাউনলোড অ্যাপ')->assertDontSee('ল্যাপটপ / কম্পিউটার')->assertSee('Google Play Store থেকে ডাউনলোড')->assertDontSee('.zip');
    }

    public function test_kit_zip_put_in_apk_slot_becomes_kit_not_download(): void
    {
        $this->actingAs($this->owner)->put(route('admin.integrations.update', 'app'), [
            'apk' => $this->kit('kit.zip'), 'app_button_enabled' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertNotNull(PwaKit::current());
        $this->assertSame('', (string) Setting::get('app_apk_path'));

        // আগের ভার্সনে APK এর ঘরে রাখা কিট zip → সেটআপ পেজ খুললেই কিট হয়ে যায়, ডাউনলোড বন্ধ
        PwaKit::remove();
        Storage::disk('local')->put('app/old-kit.zip', file_get_contents(base_path('tests/fixtures/laravel-pwa-kit.zip')));
        Setting::set('app_apk_path', 'app/old-kit.zip');
        Setting::set('app_apk_name', 'old-kit.zip');
        $this->get(route('app.download'))->assertRedirect('/?install=1');
        $this->assertNull(\App\Support\Brand::app()['apk']);
        $this->actingAs($this->owner)->get(route('admin.integrations.edit', 'app'))->assertOk()->assertSee('old-kit.zip');
        $this->assertNotNull(PwaKit::current());
        $this->assertSame('', (string) Setting::get('app_apk_path'));
    }

    public function test_missing_app_file_never_404_and_kit_icons_served_without_storage_link(): void
    {
        Setting::set('app_button_enabled', '1');
        Setting::set('pwa_enabled', '1');
        Setting::set('app_desktop_path', 'app/gone.exe');
        Setting::set('app_apk_path', 'app/gone.apk');
        $this->assertNull(\App\Support\Brand::app()['desktop']);
        $this->assertNull(\App\Support\Brand::app()['apk']);
        $this->get(route('app.download.desktop'))->assertRedirect('/?install=1');
        $this->get(route('app.download'))->assertRedirect('/?install=1');
        $this->get('/')->assertOk()->assertDontSee('app/download');

        PwaKit::import(base_path('tests/fixtures/laravel-pwa-kit.zip'));
        $icon = $this->get(route('app.manifest'))->json('icons.0.src');
        $this->assertStringContainsString('/app-icon/app-kit/', $icon);
        $this->get(parse_url($icon, PHP_URL_PATH))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get('/app-icon/app-kit/../../.env')->assertNotFound();
    }

    public function test_get_app_shows_only_what_is_set(): void
    {
        Setting::set('app_button_enabled', '1');
        $phone = 'ফোনের অ্যাপ (Android APK)';
        $web = 'ডাউনলোড অ্যাপ';
        $play = 'Google Play Store থেকে ডাউনলোড';

        $this->get('/')->assertOk()->assertDontSee('get-app-btn', false); // কিছুই সেট নেই → বাটনই নেই

        Storage::disk('local')->put('app/real.apk', 'PK');
        Setting::set('app_apk_path', 'app/real.apk');
        $this->get('/')->assertSee($phone)->assertDontSee($web)->assertDontSee($play);

        PwaKit::import(base_path('tests/fixtures/laravel-pwa-kit.zip'));
        $this->get('/')->assertSee($phone)->assertSee($web)->assertDontSee($play)->assertSee('rel="manifest"', false);

        Setting::set('app_playstore_url', 'https://play.google.com/store/apps/details?id=x');
        $this->get('/')->assertSee($phone)->assertSee($web)->assertSee($play);

        Setting::set('app_apk_path', '');
        PwaKit::remove();
        $this->get('/')->assertDontSee($phone)->assertDontSee($web)->assertSee($play);
    }

    public function test_kit_without_any_192_icon_still_gets_installable_icons(): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'k') . '.zip';
        $im = imagecreatetruecolor(512, 512);
        ob_start(); imagepng($im); $png = ob_get_clean();
        $z = new \ZipArchive;
        $z->open($tmp, \ZipArchive::CREATE);
        $z->addFromString('kit/public/icons/maskable-512.png', $png);
        $z->addFromString('kit/public/manifest.webmanifest', json_encode(['icons' => [['src' => '/icons/maskable-512.png?v=2', 'sizes' => '512x512', 'purpose' => 'maskable']]]));
        $z->close();

        $kit = PwaKit::import($tmp, 'k.zip');
        $sizes = collect($kit['icons'])->filter(fn ($i) => str_contains($i['purpose'], 'any'))->pluck('sizes')->all();
        $this->assertContains('192x192', $sizes);
        $this->assertContains('512x512', $sizes);
    }

    public function test_bad_zip_shows_friendly_error(): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'bad') . '.zip';
        $z = new \ZipArchive;
        $z->open($tmp, \ZipArchive::CREATE);
        $z->addFromString('readme.txt', 'hello');
        $z->close();

        $this->actingAs($this->owner)->put(route('admin.integrations.update', 'app'), [
            'pwa_kit' => new UploadedFile($tmp, 'x.zip', 'application/zip', null, true),
        ])->assertSessionHasErrors('pwa_kit');
        $this->assertNull(PwaKit::current());
    }
}

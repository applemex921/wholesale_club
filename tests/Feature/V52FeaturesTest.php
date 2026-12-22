<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\CountrySeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * v5.2: ব্যানারের ডান পাশে লোগো/ছবি, ব্যানারে "অ্যাপ নিন" (হেডারের পপআপ), অ্যাপের ভেতরে কোথাও অ্যাপ নেওয়ার অপশন নেই,
 * ফোনেও ভাষা বদল সবসময়।  চালাও: php artisan test --filter=V52FeaturesTest
 */
class V52FeaturesTest extends TestCase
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
        // APK + প্লে স্টোর সেট করা
        Storage::disk('local')->put('apps/app.apk', 'apk');
        Setting::set('app_button_enabled', '1');
        Setting::set('app_apk_path', 'apps/app.apk');
        Setting::set('app_playstore_url', 'https://play.google.com/store/apps/details?id=x');
    }

    private function homeBanner(array $extra = []): Banner
    {
        return Banner::create($extra + ['title' => 'Home banner', 'audience' => 'all', 'theme' => 'violet', 'is_active' => true, 'sort' => 0, 'placement' => 'home', 'area_scope' => 'all']);
    }

    public function test_new_banner_has_site_logo_and_app_button_by_default(): void
    {
        $b = $this->homeBanner();
        $b->refresh();
        $this->assertSame('site', $b->side_logo);
        $this->assertTrue($b->show_app_button);
        $this->assertSame(\App\Support\Brand::logo(), $b->sideLogoUrl());

        $html = $this->get('/?app=0')->assertOk()->getContent();
        $this->assertStringContainsString("\$dispatch('open-get-app')", $html);
        $this->assertStringContainsString(\App\Support\Brand::logo(), $html);
    }

    public function test_admin_can_upload_side_image_or_turn_it_off(): void
    {
        $this->actingAs($this->owner)->post(route('admin.banners.store'), [
            'title' => 'Custom', 'audience' => 'all', 'theme' => 'violet', 'placement' => 'both', 'area_scope' => 'all', 'is_active' => 1,
            'side_mode' => 'custom', 'side_image' => UploadedFile::fake()->image('logo.png', 300, 300),
        ])->assertRedirect();
        $b = Banner::latest('id')->first();
        $this->assertNotSame('site', $b->side_logo);
        Storage::disk('public')->assertExists($b->side_logo);
        $this->assertFalse($b->show_app_button);

        $this->actingAs($this->owner)->put(route('admin.banners.update', $b), [
            'title' => 'Custom', 'audience' => 'all', 'theme' => 'violet', 'placement' => 'both', 'area_scope' => 'all', 'is_active' => 1,
            'side_mode' => 'none', 'show_app_button' => 1,
        ])->assertRedirect();
        $old = $b->side_logo;
        $b->refresh();
        $this->assertNull($b->sideLogoUrl());
        $this->assertTrue($b->show_app_button);
        Storage::disk('public')->assertMissing($old);
    }

    public function test_inside_app_no_get_app_anywhere_on_home(): void
    {
        $this->homeBanner();
        $html = $this->withHeader('User-Agent', 'Mozilla/5.0 (Linux; Android 13; wv) AppleWebKit/537.36 Chrome/120 Mobile Safari/537.36')
            ->get('/')->assertOk()->getContent();
        foreach (['open-get-app', 'install-web', 'ফোনের অ্যাপ', 'Google Play Store', 'অ্যাপ শীঘ্রই আসছে', 'আমাদের অ্যাপ ডাউনলোড করুন'] as $needle) {
            $this->assertStringNotContainsString($needle, $html, $needle);
        }
        $this->assertStringContainsString(route('login'), $html);
        $this->assertStringContainsString(route('locale.switch', 'en'), $html); // ভাষা বদল আছে

        // ?app=1 কুকি দিয়েও একই
        $this->get('/?app=1')->assertOk()->assertDontSee('open-get-app', false);
    }

    public function test_language_toggle_is_not_hidden_on_phones(): void
    {
        $html = $this->get('/?app=0')->getContent();
        $this->assertMatchesRegularExpression('#<div class="seg\s*">#', $html);
        $this->assertDoesNotMatchRegularExpression('#class="seg hidden#', $html);
    }
}

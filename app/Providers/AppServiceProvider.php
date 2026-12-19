<?php

namespace App\Providers;

use App\Support\Features;
use App\View\Composers\PanelComposer;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Blade-এ ফিচার চেক:  @feature('sk.wallet') ... @endfeature
        Blade::if('feature', fn (string $key) => Features::on($key));

        // সাইডবারের ব্যাজ সংখ্যা, নোটিফিকেশন, মেনু — app/View/Composers/PanelComposer.php
        View::composer(['layouts.admin', 'layouts.shop'], PanelComposer::class);

        // পেজিনেশনের ডিজাইন: resources/views/vendor/pagination/wc.blade.php
        Paginator::defaultView('vendor.pagination.wc');
        Paginator::defaultSimpleView('vendor.pagination.wc');

        // আপলোড করা ছবির লিংক যে ঠিকানায় সাইট খোলা হয়েছে সেটা দিয়েই বানানো (localhost / 127.0.0.1 / XAMPP ফোল্ডার —
        // .env এর APP_URL না মিললেও ছবি ভাঙবে না)
        if (! $this->app->runningInConsole()) {
            config(['filesystems.disks.public.url' => url('/storage')]);
        }
    }
}

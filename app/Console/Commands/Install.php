<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * এক কমান্ডে সব ঠিক করে দেয় (নতুন কম্পিউটার / নতুন zip / আপডেটের পর):
 *   php artisan wc:install          → ডাটাবেজ না থাকলে বানায়, migrate, প্রথমবার হলে বেসিক ডাটা, storage link, ক্যাশ পরিষ্কার
 *   php artisan wc:install --demo   → সাথে ডেমো দোকানদার/প্রোডাক্ট/অর্ডার (শুধু খালি ডাটাবেজে)
 * Windows এ প্রজেক্ট ফোল্ডারের setup.bat ডাবল-ক্লিক করলেও এটাই চলে।
 * আপনার .env / APP_KEY কখনো বদলায় না, পুরনো ডাটাও মোছে না।
 */
class Install extends Command
{
    protected $signature = 'wc:install {--demo : খালি ডাটাবেজে ডেমো ডাটাও দেবে}';

    protected $description = 'Wholesale Club: create the database if missing, run migrations, seed first-time data, clear caches';

    public function handle(): int
    {
        $this->line('');
        $this->info(' Wholesale Club setup');
        $this->line(' ----------------------------------------');

        if (! config('app.key')) {
            $this->error(' APP_KEY is empty in .env. Copy your old .env here (do not run key:generate on old data).');

            return self::FAILURE;
        }

        Artisan::call('config:clear');
        $conn = config('database.default');
        $db = config("database.connections.$conn.database");
        $this->line(" Database: $conn / $db");

        if (! $this->connect($conn, $db)) {
            return self::FAILURE;
        }

        $fresh = ! Schema::hasTable('users');
        $this->line(' Running migrations...');
        Artisan::call('migrate', ['--force' => true]);
        $this->line(trim(Artisan::output()) ?: ' Nothing to migrate.');

        if ($fresh || User::count() === 0) {
            $this->line(' First time: adding locations, countries, settings and the super admin...');
            Artisan::call('db:seed', ['--force' => true]);
            if ($this->option('demo')) {
                $this->line(' Adding demo data...');
                Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);
            }
        }

        if (! file_exists(public_path('storage'))) {
            try {
                Artisan::call('storage:link');
            } catch (\Throwable $e) {
                $this->warn(' storage:link skipped: ' . $e->getMessage());
            }
        }
        Artisan::call('optimize:clear');

        $this->line(' ----------------------------------------');
        $this->info(' DONE. Database is connected and up to date.');
        $this->line(' Users: ' . User::count() . ' · Start: php artisan serve  →  ' . config('app.url'));
        $this->line(' সব ঠিক আছে। এখন php artisan serve চালিয়ে ব্রাউজারে খুলুন।');
        $this->line('');

        return self::SUCCESS;
    }

    /** কানেক্ট না হলে কারণ বুঝে সমাধান — MySQL বন্ধ / ডাটাবেজ নেই / পাসওয়ার্ড ভুল */
    private function connect(string $conn, ?string $db): bool
    {
        try {
            DB::connection()->getPdo();

            return true;
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
        }

        $driver = config("database.connections.$conn.driver");
        if ($driver === 'sqlite') {
            if ($db && ! file_exists($db) && $db !== ':memory:') {
                @touch($db);
                DB::purge();

                return $this->connect($conn, null);
            }
        }

        if (in_array($driver, ['mysql', 'mariadb'], true) && (str_contains($msg, '1049') || stripos($msg, 'Unknown database') !== false)) {
            // ডাটাবেজ নেই → নিজে বানিয়ে নেয়
            $c = config("database.connections.$conn");
            try {
                $pdo = new \PDO("mysql:host={$c['host']};port={$c['port']}", $c['username'], $c['password']);
                $name = str_replace('`', '', (string) $db);
                $pdo->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $this->info(" Created database `$name`.");
                DB::purge($conn);
                DB::connection()->getPdo();

                return true;
            } catch (\Throwable $e2) {
                $msg = $e2->getMessage();
            }
        }

        $this->error(' Could not connect to the database:');
        $this->line(' ' . $msg);
        $this->line('');
        if (str_contains($msg, '2002') || stripos($msg, 'refused') !== false || stripos($msg, 'actively refused') !== false) {
            $this->warn(' MySQL is not running. Open XAMPP Control Panel and press Start next to MySQL, then run this again.');
            $this->line(' XAMPP Control Panel খুলে MySQL এর পাশে Start চাপুন, তারপর আবার চালান।');
        } elseif (str_contains($msg, '1045') || stripos($msg, 'Access denied') !== false) {
            $this->warn(' Wrong DB_USERNAME / DB_PASSWORD in .env (XAMPP default: root and empty password).');
            $this->line(' .env এ DB_USERNAME=root আর DB_PASSWORD= (খালি) দিন।');
        } else {
            $this->warn(' Check DB_HOST, DB_PORT, DB_DATABASE in .env.');
        }

        return false;
    }
}

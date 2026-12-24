<?php

namespace App\Support;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

/**
 * ডাটাবেজের সমস্যা হলে (MySQL বন্ধ, ডাটাবেজ নেই, পাসওয়ার্ড ভুল, নতুন আপডেটের পর migrate করা হয়নি)
 * Laravel এর লম্বা এরর পেজের বদলে সহজ বাংলা পেজ: কী হয়েছে আর ঠিক কোন কমান্ড চালাতে হবে।
 * পেজটা নিজে ডাটাবেজ / সেশন / ভিউ কিছুই ব্যবহার করে না, তাই ডাটাবেজ বন্ধ থাকলেও দেখায়।
 */
class DbHelp
{
    public static function response(\Throwable $e, Request $request)
    {
        $kind = self::kind($e);
        if (! $kind || $request->expectsJson()) {
            return null; // অন্য এরর → Laravel এর স্বাভাবিক নিয়ম
        }
        report($e);
        [$title, $steps] = match ($kind) {
            'down' => ['MySQL চালু নেই', ['XAMPP Control Panel খুলুন, MySQL এর পাশে <b>Start</b> চাপুন (সবুজ হবে)।', 'এই পেজ রিফ্রেশ করুন।']],
            'nodb' => ['ডাটাবেজ এখনো বানানো হয়নি', ['প্রজেক্ট ফোল্ডারের <b>setup.bat</b> ডাবল-ক্লিক করুন, অথবা টার্মিনালে <code>php artisan wc:install</code> চালান।', 'এটা নিজেই ডাটাবেজ বানিয়ে সব টেবিল তৈরি করবে। তারপর পেজ রিফ্রেশ করুন।']],
            'auth' => ['ডাটাবেজের ইউজার/পাসওয়ার্ড মিলছে না', ['<code>.env</code> ফাইলে <code>DB_USERNAME=root</code> আর <code>DB_PASSWORD=</code> (XAMPP এ খালি) দিন।', '<code>php artisan optimize:clear</code> চালিয়ে পেজ রিফ্রেশ করুন।']],
            default => ['নতুন আপডেটের টেবিল/কলাম ডাটাবেজে বসানো হয়নি', ['প্রজেক্ট ফোল্ডারের <b>setup.bat</b> ডাবল-ক্লিক করুন, অথবা টার্মিনালে <code>php artisan migrate</code> চালান।', 'পুরনো ডাটা মুছবে না, শুধু নতুন টেবিল/কলাম যোগ হবে। তারপর পেজ রিফ্রেশ করুন।']],
        };
        $c = config('database.default');
        $info = e($c . ' · ' . config("database.connections.$c.host") . ':' . config("database.connections.$c.port") . ' · ' . config("database.connections.$c.database"));
        $detail = config('app.debug') ? '<pre>' . e(mb_substr($e->getMessage(), 0, 600)) . '</pre>' : '';
        $li = implode('', array_map(fn ($s) => "<li>$s</li>", $steps));
        $html = <<<HTML
<!DOCTYPE html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>ডাটাবেজ · {$title}</title>
<style>body{margin:0;font-family:"Hind Siliguri","Noto Sans Bengali",system-ui,sans-serif;background:#f1f3fb;color:#0f172a;display:grid;place-items:center;min-height:100vh;padding:16px}
.c{max-width:620px;width:100%;background:#fff;border-radius:24px;box-shadow:0 20px 50px rgba(15,23,42,.12);overflow:hidden}.h{padding:24px;color:#fff;background:linear-gradient(135deg,#3a55f5,#7c3aed,#db2777)}
.h b{font-size:22px}.h div{opacity:.85;font-size:14px;margin-top:4px}.b{padding:24px}ol{padding-left:22px;line-height:1.9;font-size:16px}code{background:#eef2ff;color:#4338ca;padding:2px 6px;border-radius:6px}
pre{white-space:pre-wrap;background:#0f172a;color:#e2e8f0;padding:12px;border-radius:12px;font-size:12px}.m{font-size:12px;color:#64748b}</style></head>
<body><div class="c"><div class="h"><b>⚠️ {$title}</b><div>ডাটাবেজের সাথে সংযোগে সমস্যা — নিচের ধাপগুলো করুন</div></div><div class="b"><ol>{$li}</ol>
<p class="m">ডাটাবেজ: {$info}</p>{$detail}</div></div></body></html>
HTML;

        return response($html, 503)->header('Content-Type', 'text/html; charset=utf-8');
    }

    /** কোন ধরনের ডাটাবেজ সমস্যা — না হলে null */
    public static function kind(\Throwable $e): ?string
    {
        for ($x = $e; $x; $x = $x->getPrevious()) {
            if (! $x instanceof QueryException && ! $x instanceof \PDOException) {
                continue;
            }
            $m = $x->getMessage();
            if (str_contains($m, '[2002]') || stripos($m, 'actively refused') !== false || stripos($m, 'Connection refused') !== false) {
                return 'down';
            }
            if (str_contains($m, '[1049]') || stripos($m, 'Unknown database') !== false) {
                return 'nodb';
            }
            if (str_contains($m, '[1045]') || stripos($m, 'Access denied') !== false) {
                return 'auth';
            }
            if (preg_match('/42S02|42S22|no such table|no such column|Base table or view not found|Unknown column/i', $m)) {
                return 'migrate';
            }
        }

        return null;
    }
}

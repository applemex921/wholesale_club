<?php

namespace App\Support;

use App\Models\Setting;

/**
 * v6.1 ক্রেডিট এগ্রিমেন্টের লেখা ও ডিজাইন — সুপার অ্যাডমিন → সেটআপ → "এগ্রিমেন্ট" পেজ থেকে A–Z বদলানো যায়।
 *   builder মোড: শিরোনাম, ভূমিকা, শর্তাবলী, রং, ফন্ট, কোন অংশ দেখাবে (সেলফি/পণ্য/লোন/কিস্তি/স্ট্যাম্প/প্রমাণ/QR), সাইনের লেখা, নিজের বাড়তি অংশ
 *   html মোড   : পুরো এগ্রিমেন্ট নিজের HTML এ — {placeholder} দিয়ে তথ্য বসে (VARS দেখুন)
 * ব্যবহার: resources/views/voucher/agreement.blade.php, চেকআউটের "শর্তাবলী" বক্স, অ্যাডমিনের প্রিভিউ।
 */
class Agreement
{
    public const DEFAULTS = [
        'agr_title' => 'ক্রেডিট এগ্রিমেন্ট',
        'agr_intro' => 'এই চুক্তি {company} (প্রথম পক্ষ, ঋণদাতা) এবং নিচের ক্রেতা (দ্বিতীয় পক্ষ, গ্রহীতা) এর মধ্যে সম্পাদিত হলো। দ্বিতীয় পক্ষ নিচের পণ্য ক্রেডিটে গ্রহণ করে নির্ধারিত মেয়াদে কিস্তিতে পরিশোধ করতে সম্মত হয়েছেন।',
        'agr_party_heading' => 'দ্বিতীয় পক্ষ (ক্রেতা)',
        'agr_terms_heading' => 'শর্তাবলী',
        'agr_terms' => '',                  // ফাঁকা = আগের "ভাউচারের শর্তাবলী" (voucher_terms)
        'agr_extra_heading' => '',
        'agr_extra_text' => '',
        'agr_color' => '#4c1d95',
        'agr_accent' => '#f5f3ff',
        'agr_font_size' => '10',
        'agr_stamp_text' => "গণপ্রজাতন্ত্রী বাংলাদেশ\n১০০ টাকা\nমূল্যমানের স্ট্যাম্প",
        'agr_sign_second' => 'দ্বিতীয় পক্ষের স্বাক্ষর',
        'agr_sign_first' => 'প্রথম পক্ষ / কোম্পানি প্রতিনিধি',
        'agr_footer' => '',
        'agr_show_selfie' => '1',
        'agr_show_products' => '1',
        'agr_show_loan' => '1',
        'agr_show_schedule' => '1',
        'agr_show_stamp' => '1',
        'agr_show_proof' => '1',
        'agr_show_qr' => '1',
        'agr_checkout_text' => 'আমি উপরের শর্তাবলী পড়েছি এবং মেনে নিচ্ছি। প্রতিদিন নির্ধারিত কিস্তি পরিশোধ করব।',
        'agr_html' => '',
    ];

    public const TOGGLES = [
        'agr_show_selfie' => 'সেলফি (ক্রেতার ছবি)',
        'agr_show_products' => 'পণ্যের তালিকা',
        'agr_show_loan' => 'লোনের শর্ত (আসল, চার্জ, মেয়াদ, দৈনিক কিস্তি)',
        'agr_show_schedule' => 'কিস্তির তারিখের তালিকা',
        'agr_show_stamp' => 'স্ট্যাম্পের ডিজাইন',
        'agr_show_proof' => 'সম্মতির প্রমাণ (সময়, IP, হ্যাশ)',
        'agr_show_qr' => 'QR কোড (যাচাইয়ের লিংক)',
    ];

    /** html মোডে যে {placeholder} গুলো বসানো যায় */
    public const VARS = [
        '{company}' => 'কোম্পানির নাম', '{company_address}' => 'কোম্পানির ঠিকানা', '{company_phone}' => 'কোম্পানির ফোন', '{representative}' => 'কোম্পানি প্রতিনিধি',
        '{logo}' => 'লোগো (ছবি)', '{title}' => 'এগ্রিমেন্টের শিরোনাম',
        '{agreement_no}' => 'এগ্রিমেন্ট নং', '{order_no}' => 'অর্ডার নং', '{invoice_no}' => 'ইনভয়েস নং', '{date}' => 'তারিখ',
        '{name}' => 'ক্রেতার নাম', '{business_name}' => 'দোকানের নাম', '{phone}' => 'মোবাইল', '{address}' => 'ঠিকানা', '{delivery_address}' => 'ডেলিভারি ঠিকানা', '{nid}' => 'NID (আংশিক)', '{shop}' => 'শপ',
        '{total}' => 'পণ্যের মোট', '{down_payment}' => 'অগ্রিম', '{principal}' => 'লোনের আসল', '{principal_words}' => 'আসল (কথায়)', '{charge}' => 'চার্জ',
        '{payable}' => 'মোট পরিশোধযোগ্য', '{daily}' => 'দৈনিক কিস্তি', '{installments}' => 'কিস্তির সংখ্যা', '{tenor}' => 'মেয়াদ', '{start_date}' => 'কিস্তি শুরু', '{end_date}' => 'কিস্তি শেষ',
        '{products_table}' => 'পণ্যের টেবিল', '{schedule_table}' => 'কিস্তির টেবিল', '{selfie}' => 'সেলফি (ছবি)', '{signature}' => 'ক্রেতার সাইন (ছবি)', '{qr}' => 'QR কোড (ছবি)',
        '{verify_url}' => 'যাচাইয়ের লিংক', '{terms}' => 'শর্তাবলী', '{consent}' => 'সম্মতির প্রমাণ',
    ];

    public static function get(string $key): string
    {
        $v = Setting::get($key);
        if ($v === null || ($v === '' && ! str_starts_with($key, 'agr_show_') && ! in_array($key, ['agr_extra_heading', 'agr_extra_text', 'agr_footer', 'agr_html'], true))) {
            $v = self::DEFAULTS[$key] ?? '';
        }
        if ($key === 'agr_terms' && trim((string) $v) === '') {
            $v = (string) Setting::get('voucher_terms');
        }

        return (string) $v;
    }

    public static function on(string $key): bool
    {
        $v = Setting::get($key);

        return ($v === null ? (self::DEFAULTS[$key] ?? '1') : $v) === '1';
    }

    public static function htmlMode(): bool
    {
        return Setting::get('agr_mode') === 'html' && trim((string) Setting::get('agr_html')) !== '';
    }

    public static function color(string $key): string
    {
        $c = self::get($key);

        return preg_match('/^#[0-9a-fA-F]{3,8}$/', $c) ? $c : self::DEFAULTS[$key];
    }

    /** {company} এর মতো ছোট placeholder বদল (লেখার ঘরগুলোতে) */
    public static function fill(string $text, array $vars): string
    {
        return strtr($text, $vars);
    }

    /** html মোডের শুরুর নমুনা (অ্যাডমিন "নমুনা বসান" চাপলে) */
    public static function sampleHtml(): string
    {
        return <<<'HTML'
<style>
  body { font-family: hindsiliguri; font-size: 10pt; color: #1f2937; }
  h1 { color: #0f766e; font-size: 20pt; margin: 0; }
  h3 { color: #0f766e; border-bottom: 1px solid #99f6e4; font-size: 11pt; }
  table.grid { width: 100%; border-collapse: collapse; }
  table.grid th, table.grid td { border: 1px solid #d1d5db; padding: 3px 4px; font-size: 9pt; }
</style>
<table width="100%"><tr>
  <td width="60%">{logo}<h1>{company}</h1><div>{company_address} · {company_phone}</div></td>
  <td width="40%" style="text-align:right"><b style="font-size:14pt">{title}</b><br>নং: {agreement_no}<br>অর্ডার: {order_no}<br>তারিখ: {date}</td>
</tr></table>
<p>আমি <b>{name}</b> ({phone}), ঠিকানা: {address}, {company} থেকে নিচের পণ্য ক্রেডিটে নিলাম এবং {tenor} মেয়াদে মোট <b>{payable}</b> পরিশোধ করতে সম্মত হলাম।</p>
<table width="100%"><tr><td width="75%">
<h3>পণ্য</h3>{products_table}
<h3>লোনের শর্ত</h3>
<table class="grid"><tr><th>আসল</th><td>{principal} ({principal_words})</td></tr><tr><th>চার্জ</th><td>{charge}</td></tr><tr><th>দৈনিক কিস্তি</th><td>{daily} × {installments}</td></tr></table>
</td><td width="25%" style="text-align:center">{selfie}</td></tr></table>
<h3>কিস্তির তালিকা</h3>{schedule_table}
<h3>শর্তাবলী</h3><div>{terms}</div>
<table width="100%" style="margin-top:16px"><tr>
  <td width="50%" style="text-align:center">{signature}<br>ক্রেতার স্বাক্ষর</td>
  <td width="50%" style="text-align:center"><br><br>{representative}<br>কোম্পানির পক্ষে</td>
</tr></table>
<p style="font-size:8pt;color:#6b7280">{consent}</p>
<table><tr><td>{qr}</td><td style="font-size:8pt">যাচাই করুন: {verify_url}</td></tr></table>
HTML;
    }
}

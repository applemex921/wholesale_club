<?php

namespace App\Support;

use App\Models\Setting;

/**
 * সব SMS-এর লেখা (PDF v1.1 B8)। সুপার অ্যাডমিন → "SMS টেমপ্লেট" থেকে কোড ছাড়াই বদলানো যায়।
 * প্লেসহোল্ডার: {order} {amount} {trx} {code} {status} {voucher} {daily} {due} {remaining} {receipt} {link} {count} {company}
 * বাংলা Unicode SMS এ প্রতি অংশ ৭০ অক্ষর — তাই লেখা ছোট রাখুন।
 */
class SmsText
{
    public const DEFAULTS = [
        'otp' => '{company}: আপনার OTP {code}। ৫ মিনিটের মধ্যে ব্যবহার করুন। কাউকে বলবেন না।',
        'order_placed' => 'অর্ডার #{order} গ্রহণ করা হয়েছে। মোট {amount} টাকা।',
        'order_placed_shop' => 'নতুন অর্ডার #{order} ({amount} টাকা)',
        'order_status' => 'অর্ডার #{order} {status} হয়েছে।',
        'order_cancelled' => 'অর্ডার #{order} বাতিল হয়েছে।',
        'voucher_created' => 'ভাউচার নং {voucher}। দৈনিক কিস্তি {daily} টাকা।',
        'delivery_otp' => 'অর্ডার #{order}: পণ্য বুঝে পেলে ডেলিভারি কোড {code} ম্যানেজারকে বলুন।',
        'payment_success' => '{amount} টাকা পেয়েছি। বাকি {remaining} টাকা।',
        'topup_success' => '{amount} টাকা ওয়ালেটে জমা হয়েছে। ব্যালেন্স {remaining} টাকা।',
        'manual_cash' => 'শপে {amount} টাকা জমা নেওয়া হয়েছে। রিসিপ্ট {receipt}',
        'payment_rejected' => 'আপনার {amount} টাকার পেমেন্ট যাচাই হয়নি। সহায়তায় যোগাযোগ করুন।',
        'reminder' => 'আজ কিস্তি {due} টাকা। পেমেন্ট লিংক: {link}',
        'overdue' => 'আপনার {count}টি কিস্তি বাকি আছে। দ্রুত পরিশোধ করুন।',
        'plan_completed' => 'সব কিস্তি শোধ হয়েছে, ধন্যবাদ। - {company}',
        'account_approved' => 'আপনার অ্যাকাউন্ট অনুমোদিত হয়েছে। - {company}',
        'account_rejected' => 'আপনার অ্যাকাউন্ট অনুমোদন হয়নি। কারণ: {reason}',
        'credit_blocked' => 'বকেয়ার কারণে নতুন ক্রেডিট বন্ধ হয়েছে।',
        'credit_unblocked' => 'আপনার ক্রেডিট আবার চালু হয়েছে।',
        'reversal' => 'ভুল এন্ট্রি সংশোধিত: রিসিপ্ট {receipt} ({amount} টাকা) বাতিল।',
        'credit_approved' => 'ক্রেডিট অনুমোদিত। আপনার লিমিট {amount} টাকা। - {company}',
        'credit_rejected' => 'ক্রেডিট আবেদন অনুমোদন হয়নি। কারণ: {reason}',
        'field_visit' => 'ক্রেডিট যাচাইয়ের জন্য আমাদের ফিল্ড অফিসার {name} ({phone}) আপনার দোকানে আসবেন।',
        'order_shipped' => 'অর্ডার #{order} পাঠানো হয়েছে। {tracking}',
        'cashback' => '{amount} টাকা ক্যাশব্যাক রিওয়ার্ডে জমা হয়েছে।',
        'supply_order' => 'নতুন সাপ্লাই অর্ডার #{order} ({amount} টাকা)। প্যানেলে দেখুন।',
        'supplier_paid' => 'আপনার {amount} টাকা পাঠানো হয়েছে। TrxID {trx}',
        'delivery_assigned' => 'অর্ডার #{order} ডেলিভারির দায়িত্ব আপনাকে দেওয়া হয়েছে।',
        'reward' => '{amount} টাকা রিওয়ার্ড জমা হয়েছে।',
        'profit' => 'মেইন ব্যালেন্সের প্রফিট {amount} টাকা ওয়ালেটে জমা হয়েছে।',
    ];

    public const LABELS = [
        'otp' => 'OTP (রেজিস্ট্রেশন/পাসওয়ার্ড)',
        'order_placed' => 'অর্ডার গ্রহণ (দোকানদার)',
        'order_placed_shop' => 'নতুন অর্ডার (শপ)',
        'order_status' => 'অর্ডার স্ট্যাটাস বদল',
        'order_cancelled' => 'অর্ডার বাতিল',
        'voucher_created' => 'ক্রেডিট ভাউচার তৈরি',
        'delivery_otp' => 'ডেলিভারি কোড',
        'payment_success' => 'কিস্তি পেমেন্ট সফল',
        'topup_success' => 'ওয়ালেট টপআপ সফল',
        'manual_cash' => 'শপে ক্যাশ জমা',
        'payment_rejected' => 'পেমেন্ট প্রুফ বাতিল',
        'reminder' => 'দৈনিক কিস্তি রিমাইন্ডার',
        'overdue' => 'বকেয়া সতর্কতা',
        'plan_completed' => 'সব কিস্তি শোধ',
        'account_approved' => 'অ্যাকাউন্ট অনুমোদিত',
        'account_rejected' => 'অ্যাকাউন্ট বাতিল',
        'credit_blocked' => 'ক্রেডিট বন্ধ',
        'credit_unblocked' => 'ক্রেডিট চালু',
        'reversal' => 'ক্যাশ এন্ট্রি রিভার্সাল',
        'credit_approved' => 'ক্রেডিট অনুমোদিত (ফিল্ড যাচাই)',
        'credit_rejected' => 'ক্রেডিট আবেদন বাতিল',
        'field_visit' => 'ফিল্ড অফিসার ভিজিটে আসবেন',
        'order_shipped' => 'অর্ডার পাঠানো হয়েছে (Shipped)',
        'cashback' => 'ক্যাশব্যাক জমা',
        'supply_order' => 'সাপ্লায়ারের কাছে নতুন সাপ্লাই অর্ডার',
        'supplier_paid' => 'সাপ্লায়ারের টাকা পাঠানো হয়েছে',
        'delivery_assigned' => 'ডেলিভারি ম্যানকে অর্ডার দেওয়া',
        'reward' => 'রিওয়ার্ড জমা',
        'profit' => 'মেইন ব্যালেন্সের প্রফিট জমা',
    ];

    public static function template(string $key): string
    {
        $custom = Setting::get('sms_tpl_' . $key);

        return ($custom !== null && trim($custom) !== '') ? $custom : (self::DEFAULTS[$key] ?? $key);
    }

    public static function get(string $key, array $vars = []): string
    {
        $vars['company'] ??= Setting::get('company_name');
        $map = [];
        foreach ($vars as $k => $v) {
            $map['{' . $k . '}'] = (string) $v;
        }

        return strtr(self::template($key), $map);
    }
}

<?php

namespace App\Support;

/**
 * বাংলাদেশের সব তফসিলি ব্যাংক ও মোবাইল ফাইন্যান্সিয়াল সার্ভিস (MFS) এর তালিকা।
 * অ্যাডমিন ফর্মে (পেমেন্ট অ্যাকাউন্ট, কার্ড গেটওয়ে) ড্রপডাউন/সাজেশন হিসেবে দেখায়; তালিকায় না থাকলে হাতে লেখা যায়।
 * নতুন ব্যাংক এলে শুধু এই ফাইলে নাম যোগ করলেই সব জায়গায় চলে আসবে।
 */
class BdBanks
{
    public const BANKS = [
        // রাষ্ট্রমালিকানাধীন ও বিশেষায়িত
        'Sonali Bank PLC', 'Janata Bank PLC', 'Agrani Bank PLC', 'Rupali Bank PLC', 'BASIC Bank Limited',
        'Bangladesh Development Bank PLC', 'Bangladesh Krishi Bank', 'Rajshahi Krishi Unnayan Bank', 'Probashi Kallyan Bank',
        'Ansar-VDP Unnayan Bank', 'Karmasangsthan Bank', 'Palli Sanchay Bank',
        // বেসরকারি (প্রচলিত)
        'AB Bank PLC', 'Bank Asia PLC', 'Bengal Commercial Bank PLC', 'BRAC Bank PLC', 'Citizens Bank PLC', 'City Bank PLC',
        'Community Bank Bangladesh PLC', 'Dhaka Bank PLC', 'Dutch-Bangla Bank PLC', 'Eastern Bank PLC (EBL)', 'IFIC Bank PLC',
        'Jamuna Bank PLC', 'Meghna Bank PLC', 'Mercantile Bank PLC', 'Midland Bank PLC', 'Modhumoti Bank PLC',
        'Mutual Trust Bank PLC (MTB)', 'National Bank PLC', 'NCC Bank PLC', 'NRB Bank PLC', 'NRBC Bank PLC', 'One Bank PLC',
        'Padma Bank PLC', 'Premier Bank PLC', 'Prime Bank PLC', 'Pubali Bank PLC', 'Shimanto Bank PLC',
        'South Bangla Agriculture and Commerce Bank PLC (SBAC)', 'Southeast Bank PLC', 'Trust Bank PLC',
        'United Commercial Bank PLC (UCB)', 'Uttara Bank PLC',
        // ইসলামী শরিয়াহভিত্তিক
        'Islami Bank Bangladesh PLC', 'Al-Arafah Islami Bank PLC', 'Shahjalal Islami Bank PLC', 'Standard Bank PLC',
        'ICB Islamic Bank PLC', 'Sammilito Islami Bank PLC', 'EXIM Bank PLC', 'First Security Islami Bank PLC',
        'Global Islami Bank PLC', 'Social Islami Bank PLC', 'Union Bank PLC',
        // বিদেশি
        'Standard Chartered Bank', 'HSBC Bangladesh', 'Citibank N.A.', 'Commercial Bank of Ceylon PLC', 'Habib Bank Limited',
        'National Bank of Pakistan', 'State Bank of India', 'Woori Bank', 'Bank Alfalah Limited',
    ];

    public const MFS = [
        'bKash', 'Nagad', 'Rocket (Dutch-Bangla)', 'Upay (UCB)', 'mCash (Islami Bank)', 'CellFin (Islami Bank)',
        'Tap (Trust Axiata Pay)', 'OK Wallet (One Bank)', 'SureCash', 'Meghna Pay', 'Pathao Pay',
    ];

    /**
     * কার্ড গেটওয়ে ফর্মের Base URL সাজেশন। আসল URL ব্যাংক মার্চেন্ট অ্যাকাউন্ট খোলার সময় লিখিতভাবে দেয় —
     * সেটাই বসাবেন। টেস্ট (স্যান্ডবক্স) এ সাধারণত test-gateway.mastercard.com।
     */
    public const MPGS_URLS = [
        'https://test-gateway.mastercard.com',
        'https://ap-gateway.mastercard.com',
        'https://eu-gateway.mastercard.com',
        'https://na-gateway.mastercard.com',
    ];

    public const MPGS_TEST_URL = 'https://test-gateway.mastercard.com';
}

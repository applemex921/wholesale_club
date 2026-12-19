<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * বিজনেস রুল ভাঙলে এই এক্সেপশন ছোড়া হয় (যেমন: ব্যালেন্স কম, স্টক কম,
 * ক্রেডিট লিমিট পার)। মেসেজটা বাংলায় থাকে এবং সরাসরি ইউজারকে দেখানো হয়।
 * bootstrap/app.php এ এটাকে ধরে "back()->with('error', ...)" করা হয়েছে।
 */
class BusinessException extends RuntimeException
{
}

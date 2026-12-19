<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use App\Models\Country;
use Illuminate\Http\Request;

/**
 * ভাষা বদল: হেডারের বাং/EN টগল → /locale/en
 * লগইন পেজে দেশ বাছাই → /locale/country/{country} (ওই দেশের ভাষা + দেশটা মনে রাখে)
 * সেশন + কুকি + (লগইন থাকলে) users.locale তিন জায়গায় সেভ হয়, তাই রিলোড/লগআউটেও থাকে।
 */
class LocaleController extends Controller
{
    public function switch(Request $request, string $locale)
    {
        abort_unless(in_array($locale, SetLocale::SUPPORTED, true), 404);

        return $this->apply($request, $locale);
    }

    public function country(Request $request, Country $country)
    {
        $request->session()->put('country_id', $country->id);

        return $this->apply($request, $country->locale ?: 'en');
    }

    private function apply(Request $request, string $locale)
    {
        $request->session()->put('locale', $locale);
        $request->user()?->forceFill(['locale' => $locale])->save();

        return back(fallback: url('/'))->withCookie(cookie()->forever('locale', $locale));
    }
}

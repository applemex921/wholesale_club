<?php

namespace App\Support;

use App\Models\District;
use App\Models\Shop;
use App\Models\Upazila;
use Illuminate\Support\Facades\Cache;

/** এলাকা বাছাইয়ের ফর্মের জন্য সব জেলা (বিভাগসহ), থানা ও শপ — ছোট JSON আকারে (১০ মিনিট ক্যাশ)। */
class AreaOptions
{
    public static function all(): array
    {
        $locale = app()->getLocale();

        return Cache::remember('area-options.' . $locale, 600, function () {
            $districts = District::with('division')->orderBy('division_id')->orderBy('name')->get()
                ->map(fn ($d) => ['id' => $d->id, 'n' => $d->label, 'v' => $d->division?->label ?? ''])->values()->all();
            $upazilas = Upazila::orderBy('name')->get(['id', 'district_id', 'name', 'name_bn'])
                ->map(fn ($u) => ['id' => $u->id, 'd' => $u->district_id, 'n' => $u->label])->values()->all();
            $shops = Shop::with('upazila:id,district_id')->where('status', 'active')->orderBy('name')->get()
                ->map(fn ($s) => ['id' => $s->id, 'd' => $s->upazila?->district_id, 'n' => $s->name])->values()->all();

            return compact('districts', 'upazilas', 'shops');
        });
    }

    public static function forget(): void
    {
        foreach (['bn', 'en', 'hi'] as $l) {
            Cache::forget('area-options.' . $l);
        }
    }
}

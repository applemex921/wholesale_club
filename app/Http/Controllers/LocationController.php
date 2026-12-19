<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\Upazila;
use App\Services\ShopLocator;

/** বিভাগ → জেলা → উপজেলা → শপ dependent dropdown এর AJAX (JSON) রুট। */
class LocationController extends Controller
{
    public function districts(int $division)
    {
        return District::where('division_id', $division)->orderBy('name')->get(['id', 'name', 'name_bn'])->map(fn ($r) => ['id' => $r->id, 'name' => $r->name, 'name_bn' => $r->name_bn, 'label' => $r->label]);
    }

    public function upazilas(int $district)
    {
        return Upazila::where('district_id', $district)->orderBy('name')->get(['id', 'name', 'name_bn'])->map(fn ($r) => ['id' => $r->id, 'name' => $r->name, 'name_bn' => $r->name_bn, 'label' => $r->label]);
    }

    /** রেজিস্ট্রেশনে উপজেলা বাছলে ওই এলাকার শপ (না থাকলে একই জেলার শপ) */
    public function shops(int $upazila, ShopLocator $locator)
    {
        return $locator->forUpazila($upazila)->map(fn ($s) => ['id' => $s->id, 'name' => $s->name, 'address' => $s->address]);
    }
}

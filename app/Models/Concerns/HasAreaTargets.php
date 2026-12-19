<?php

namespace App\Models\Concerns;

use App\Models\AreaTarget;
use App\Support\Area;
use Illuminate\Http\Request;

/**
 * এলাকাভিত্তিক দেখানো (v5.0): area_scope = all → সারা বাংলাদেশ, custom → শুধু বাছাই করা জেলা/থানা/শপ।
 * ব্যবহার: Banner, CashbackOffer, Coupon, Notice, Product।
 *
 *   Model::forArea(Area::of($user))   → এই ইউজারের এলাকায় যেগুলো চলে
 *   $model->syncAreasFrom($request)   → অ্যাডমিন ফর্মের area_scope, area_districts[], area_upazilas[], area_shops[] সেভ
 *   $model->areaLabel()               → "সারা বাংলাদেশ" অথবা "ঢাকা, গাজীপুর +৩"
 */
trait HasAreaTargets
{
    public function areaTargets()
    {
        return $this->morphMany(AreaTarget::class, 'targetable');
    }

    public function isNationwide(): bool
    {
        return ($this->area_scope ?? 'all') !== 'custom';
    }

    /** @param array{district_id:?int,upazila_id:?int,shop_id:?int} $area */
    public function scopeForArea($query, array $area)
    {
        $table = $this->getTable();

        return $query->where(function ($q) use ($area, $table) {
            $q->where($table . '.area_scope', '!=', 'custom')
                ->orWhereHas('areaTargets', function ($t) use ($area) {
                    $t->where(function ($w) use ($area) {
                        $any = false;
                        foreach (['district_id', 'upazila_id', 'shop_id'] as $col) {
                            if (! empty($area[$col])) {
                                $w->orWhere($col, $area[$col]);
                                $any = true;
                            }
                        }
                        if (! $any) {
                            $w->whereRaw('1 = 0'); // এলাকা জানা নেই → শুধু সারা দেশের গুলো
                        }
                    });
                });
        });
    }

    /** এই এলাকায় চলে কিনা (একটা রেকর্ডের জন্য) */
    public function availableIn(array $area): bool
    {
        if ($this->isNationwide()) {
            return true;
        }
        $targets = $this->relationLoaded('areaTargets') ? $this->areaTargets : $this->areaTargets()->get();
        foreach ($targets as $t) {
            if (($t->district_id && $t->district_id == ($area['district_id'] ?? null))
                || ($t->upazila_id && $t->upazila_id == ($area['upazila_id'] ?? null))
                || ($t->shop_id && $t->shop_id == ($area['shop_id'] ?? null))) {
                return true;
            }
        }

        return false;
    }

    public static function areaRules(): array
    {
        return [
            'area_scope' => ['nullable', 'in:all,custom'],
            'area_districts' => ['nullable', 'array'], 'area_districts.*' => ['integer', 'exists:districts,id'],
            'area_upazilas' => ['nullable', 'array'], 'area_upazilas.*' => ['integer', 'exists:upazilas,id'],
            'area_shops' => ['nullable', 'array'], 'area_shops.*' => ['integer', 'exists:shops,id'],
        ];
    }

    /** ফর্ম থেকে এলাকা সেভ। $forceDistrict দিলে (জোনাল ম্যানেজার) শুধু সেই জেলা। */
    public function syncAreasFrom(Request $request, ?int $forceDistrict = null): void
    {
        $scope = $forceDistrict ? 'custom' : ($request->input('area_scope') === 'custom' ? 'custom' : 'all');
        $districts = $forceDistrict ? [$forceDistrict] : array_map('intval', (array) $request->input('area_districts', []));
        $upazilas = $forceDistrict ? [] : array_map('intval', (array) $request->input('area_upazilas', []));
        $shops = $forceDistrict ? [] : array_map('intval', (array) $request->input('area_shops', []));
        if ($scope === 'custom' && ! $districts && ! $upazilas && ! $shops) {
            $scope = 'all'; // কিছু বাছাই না করলে সারা দেশ
        }
        $this->syncAreas($scope, $districts, $upazilas, $shops);
    }

    public function syncAreas(string $scope, array $districts = [], array $upazilas = [], array $shops = []): void
    {
        $this->forceFill(['area_scope' => $scope])->save();
        $this->areaTargets()->delete();
        if ($scope !== 'custom') {
            return;
        }
        foreach (array_unique($districts) as $id) {
            $this->areaTargets()->create(['district_id' => $id]);
        }
        foreach (array_unique($upazilas) as $id) {
            $this->areaTargets()->create(['upazila_id' => $id]);
        }
        foreach (array_unique($shops) as $id) {
            $this->areaTargets()->create(['shop_id' => $id]);
        }
    }

    public function areaLabel(int $max = 3): string
    {
        if ($this->isNationwide()) {
            return __('সারা বাংলাদেশ');
        }
        $names = $this->areaTargets()->with('district', 'upazila', 'shop')->get()
            ->map(fn ($t) => $t->district?->label ?? $t->upazila?->label ?? $t->shop?->name)->filter()->values();

        return $names->take($max)->implode(', ') . ($names->count() > $max ? ' +' . ($names->count() - $max) : '');
    }

    /** ফর্মে আগে থেকে টিক দেওয়ার জন্য */
    public function areaIds(string $col): array
    {
        return $this->exists ? $this->areaTargets()->whereNotNull($col)->pluck($col)->map(fn ($v) => (int) $v)->all() : [];
    }
}

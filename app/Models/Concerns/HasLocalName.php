<?php

namespace App\Models\Concerns;

/**
 * বিভাগ/জেলা/উপজেলার নাম বর্তমান ভাষায়: বাংলা হলে name_bn, নাহলে name (ইংরেজি)।
 * ব্যবহার: $upazila->label
 */
trait HasLocalName
{
    public function getLabelAttribute(): string
    {
        return app()->getLocale() === 'bn' && $this->name_bn ? $this->name_bn : (string) $this->name;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** বিভাগ (৮টি)। */
class Division extends Model
{
    use \App\Models\Concerns\HasLocalName;

    protected $fillable = ['id', 'country_id', 'name', 'name_bn'];

    public function districts()
    {
        return $this->hasMany(District::class);
    }
}

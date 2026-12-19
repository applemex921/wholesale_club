<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** জেলা (৬৪টি)। */
class District extends Model
{
    use \App\Models\Concerns\HasLocalName;

    protected $fillable = ['id', 'division_id', 'name', 'name_bn'];

    public function division()
    {
        return $this->belongsTo(Division::class);
    }

    public function upazilas()
    {
        return $this->hasMany(Upazila::class);
    }
}

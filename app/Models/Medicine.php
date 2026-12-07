<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Medicine extends Model
{
    protected $fillable = ['catalog_code', 'name', 'active_ingredient', 'strength', 'dosage_form', 'presentation', 'manufacturer', 'is_active'];
    protected $casts = ['is_active' => 'boolean'];

    public function offers()
    {
        return $this->hasMany(PharmacyOffer::class);
    }

    public function orderItems()
    {
        return $this->hasMany(PharmacyOrderItem::class);
    }
}

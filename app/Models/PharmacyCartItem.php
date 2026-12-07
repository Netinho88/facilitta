<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PharmacyCartItem extends Model
{
    protected $fillable = ['user_id', 'pharmacy_offer_id', 'quantity', 'unit_price'];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function offer()
    {
        return $this->belongsTo(PharmacyOffer::class, 'pharmacy_offer_id');
    }
}

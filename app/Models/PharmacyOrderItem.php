<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PharmacyOrderItem extends Model
{
    protected $fillable = [
        'pharmacy_order_id', 'pharmacy_id', 'pharmacy_offer_id', 'medicine_id',
        'medicine_name_snapshot', 'active_ingredient_snapshot', 'strength_snapshot',
        'dosage_form_snapshot', 'presentation_snapshot', 'quantity', 'unit_price', 'subtotal',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    public function order()
    {
        return $this->belongsTo(PharmacyOrder::class, 'pharmacy_order_id');
    }

    public function pharmacy()
    {
        return $this->belongsTo(Pharmacy::class);
    }

    public function offer()
    {
        return $this->belongsTo(PharmacyOffer::class, 'pharmacy_offer_id');
    }

    public function medicine()
    {
        return $this->belongsTo(Medicine::class);
    }

    public function reservationOperations()
    {
        return $this->hasMany(PharmacyReservationOperation::class, 'pharmacy_order_item_id');
    }
}

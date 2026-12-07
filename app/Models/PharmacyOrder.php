<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PharmacyOrder extends Model
{
    protected $fillable = ['buyer_user_id', 'pharmacy_id', 'status', 'payment_method', 'fulfillment_mode', 'total'];

    protected $casts = ['total' => 'decimal:2'];

    public function buyer()
    {
        return $this->belongsTo(User::class, 'buyer_user_id');
    }

    public function pharmacy()
    {
        return $this->belongsTo(Pharmacy::class);
    }

    public function items()
    {
        return $this->hasMany(PharmacyOrderItem::class, 'pharmacy_order_id');
    }

    public function reservationOperations()
    {
        return $this->hasMany(PharmacyReservationOperation::class, 'pharmacy_order_id');
    }
}

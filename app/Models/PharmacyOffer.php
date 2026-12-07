<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PharmacyOffer extends Model
{
    protected $fillable = ['pharmacy_id', 'medicine_id', 'sku', 'price', 'is_active', 'low_stock_threshold', 'low_stock_alert_state'];
    protected $casts = ['price' => 'decimal:2', 'is_active' => 'boolean', 'low_stock_threshold' => 'integer'];

    public function pharmacy()
    {
        return $this->belongsTo(Pharmacy::class);
    }

    public function medicine()
    {
        return $this->belongsTo(Medicine::class);
    }

    public function batches()
    {
        return $this->hasMany(PharmacyStockBatch::class);
    }

    public function stockMovements()
    {
        return $this->hasMany(PharmacyStockMovement::class);
    }

    public function orderItems()
    {
        return $this->hasMany(PharmacyOrderItem::class);
    }

    public function reservationOperations()
    {
        return $this->hasMany(PharmacyReservationOperation::class, 'pharmacy_offer_id');
    }
}

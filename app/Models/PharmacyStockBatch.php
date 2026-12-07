<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PharmacyStockBatch extends Model
{
    protected $fillable = ['pharmacy_offer_id', 'batch_number', 'expires_on', 'quantity_received', 'quantity_available', 'unit_cost', 'created_by', 'expiry_alert_state'];
    protected $casts = ['expires_on' => 'date', 'unit_cost' => 'decimal:2'];

    public function offer()
    {
        return $this->belongsTo(PharmacyOffer::class, 'pharmacy_offer_id');
    }

    public function movements()
    {
        return $this->hasMany(PharmacyStockMovement::class, 'pharmacy_stock_batch_id');
    }

    public function reservations()
    {
        return $this->hasMany(PharmacyStockReservation::class, 'pharmacy_stock_batch_id');
    }
}

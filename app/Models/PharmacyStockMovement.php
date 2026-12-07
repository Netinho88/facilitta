<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PharmacyStockMovement extends Model
{
    protected $fillable = ['pharmacy_offer_id', 'pharmacy_stock_batch_id', 'actor_user_id', 'movement_type', 'quantity_change', 'reference', 'reason'];

    public function offer()
    {
        return $this->belongsTo(PharmacyOffer::class, 'pharmacy_offer_id');
    }

    public function batch()
    {
        return $this->belongsTo(PharmacyStockBatch::class, 'pharmacy_stock_batch_id');
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}

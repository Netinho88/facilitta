<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PharmacyStockReservation extends Model
{
    protected $fillable = ['operation_id', 'pharmacy_stock_batch_id', 'quantity'];

    protected $casts = ['quantity' => 'integer'];

    public function operation()
    {
        return $this->belongsTo(PharmacyReservationOperation::class, 'operation_id');
    }

    public function batch()
    {
        return $this->belongsTo(PharmacyStockBatch::class, 'pharmacy_stock_batch_id');
    }
}

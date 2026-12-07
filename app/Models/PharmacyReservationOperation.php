<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PharmacyReservationOperation extends Model
{
    public const STATUS_RESERVED = 'reserved';
    public const STATUS_RELEASED = 'released';
    public const STATUS_CONSUMED = 'consumed';

    protected $fillable = [
        'operation_reference', 'pharmacy_order_id', 'pharmacy_order_item_id', 'pharmacy_id',
        'pharmacy_offer_id', 'quantity', 'status', 'expires_at', 'reserved_at',
        'released_at', 'consumed_at', 'transition_reason', 'created_by', 'transitioned_by',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'expires_at' => 'datetime',
        'reserved_at' => 'datetime',
        'released_at' => 'datetime',
        'consumed_at' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(PharmacyOrder::class, 'pharmacy_order_id');
    }

    public function orderItem()
    {
        return $this->belongsTo(PharmacyOrderItem::class, 'pharmacy_order_item_id');
    }

    public function pharmacy()
    {
        return $this->belongsTo(Pharmacy::class);
    }

    public function offer()
    {
        return $this->belongsTo(PharmacyOffer::class, 'pharmacy_offer_id');
    }

    public function allocations()
    {
        return $this->hasMany(PharmacyStockReservation::class, 'operation_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function transitionActor()
    {
        return $this->belongsTo(User::class, 'transitioned_by');
    }
}

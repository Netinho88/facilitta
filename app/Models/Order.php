<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'buyer_user_id',
        'company_id',
        'status',
        'payment_method',
        'delivery_mode',
        'total',
        'delivery_fee',
        'delivery_distance_km',
        'delivery_latitude',
        'delivery_longitude',
        'delivery_accuracy',
    ];

    protected $casts = [
        'delivery_fee' => 'decimal:2',
        'delivery_distance_km' => 'decimal:2',
    ];

    public function buyer()
    {
        return $this->belongsTo(User::class, 'buyer_user_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function releaseStockReservations(): void
    {
        foreach ($this->items()->where('stock_reserved', true)->get() as $item) {
            $product = CompanyProduct::query()->lockForUpdate()->find($item->company_product_id);
            if ($product) {
                $product->increment('stock', (int) $item->quantity);
            }
            $item->update(['stock_reserved' => false]);
        }
    }
}

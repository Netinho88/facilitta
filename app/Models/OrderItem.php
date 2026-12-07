<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'company_product_id',
        'quantity',
        'unit_price',
        'total_price',
        'stock_reserved',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function product()
    {
        return $this->belongsTo(CompanyProduct::class, 'company_product_id');
    }

    protected $casts = ['stock_reserved' => 'boolean'];
}

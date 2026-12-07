<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompanyProductReview extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'company_product_id',
        'rating',
        'comment',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function product()
    {
        return $this->belongsTo(CompanyProduct::class, 'company_product_id');
    }
}

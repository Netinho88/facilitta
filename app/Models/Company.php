<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'company_name',
        'nif',
        'company_category_id',
        'company_subcategory_id',
        'description',
        'business_phone',
        'business_email',
        'address',
        'province',
        'municipality',
        'latitude',
        'longitude',
        'opening_time',
        'closing_time',
        'logo',
        'status',
        'plan',
    ];

    public function owner()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category()
    {
        return $this->belongsTo(CompanyCategory::class, 'company_category_id');
    }

    public function subcategory()
    {
        return $this->belongsTo(CompanySubcategory::class, 'company_subcategory_id');
    }

    public function products()
    {
        return $this->hasMany(CompanyProduct::class);
    }

    public function reviews()
    {
        return $this->hasMany(CompanyReview::class);
    }

    public function galleryPhotos()
    {
        return $this->hasMany(CompanyGalleryPhoto::class)->orderBy('sort_order')->orderBy('id');
    }

    public function pharmacy()
    {
        return $this->hasOne(Pharmacy::class);
    }

    public function isVerified(): bool
    {
        return !empty($this->nif) && $this->status === 'active';
    }
}

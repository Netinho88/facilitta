<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CompanyProduct extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'name',
        'description',
        'price',
        'stock',
        'image',
        'is_active',
        'entrega_disponivel',
        'taxa_entrega_base',
    ];

    protected $casts = [
        'entrega_disponivel' => 'boolean',
        'taxa_entrega_base' => 'decimal:2',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function imageUrl(): ?string
    {
        $image = $this->image;

        if (!$image) {
            return null;
        }

        if (Str::startsWith($image, ['http://', 'https://'])) {
            return $image;
        }

        $path = ltrim($image, '/');

        if (Str::startsWith($path, 'storage/')) {
            return url($path);
        }

        return Storage::disk('public')->url($path);
    }

    public function isAvailableForPurchase(): bool
    {
        if (!$this->is_active || !$this->company) {
            return false;
        }

        $pharmacy = $this->company->pharmacy;

        return !$pharmacy || $pharmacy->status === Pharmacy::STATUS_APPROVED;
    }

    public function reviews()
    {
        return $this->hasMany(CompanyProductReview::class, 'company_product_id');
    }

    public function reactions()
    {
        return $this->hasMany(CompanyProductReaction::class, 'company_product_id');
    }
}

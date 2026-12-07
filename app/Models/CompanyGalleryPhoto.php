<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompanyGalleryPhoto extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'image',
        'sort_order',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}

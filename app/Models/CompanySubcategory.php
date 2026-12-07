<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompanySubcategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_category_id',
        'name',
    ];

    public function category()
    {
        return $this->belongsTo(CompanyCategory::class, 'company_category_id');
    }
}

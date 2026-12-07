<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompanyCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'icon',
        'type',
    ];

    public function subcategories()
    {
        return $this->hasMany(CompanySubcategory::class);
    }
}

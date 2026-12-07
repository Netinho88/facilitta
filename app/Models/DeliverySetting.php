<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeliverySetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'valor_por_km',
        'percentual_plataforma',
        'ativo',
    ];

    protected $casts = [
        'valor_por_km' => 'decimal:2',
        'percentual_plataforma' => 'decimal:2',
        'ativo' => 'boolean',
    ];
}

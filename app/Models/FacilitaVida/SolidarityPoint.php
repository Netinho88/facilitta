<?php

namespace App\Models\FacilitaVida;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SolidarityPoint extends Model
{
    use HasFactory;

    protected $table = 'solidarity_points';

    protected $fillable = [
        'user_id',
        'pontos',
        'motivo',
        'referencia_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

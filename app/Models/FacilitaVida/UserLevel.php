<?php

namespace App\Models\FacilitaVida;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserLevel extends Model
{
    use HasFactory;

    protected $table = 'user_levels';

    protected $fillable = [
        'user_id',
        'total_pontos',
        'nivel',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

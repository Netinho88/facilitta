<?php

namespace App\Models\FacilitaVida;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HospitalActivityLog extends Model
{
    use HasFactory;

    protected $table = 'hospital_activity_logs';

    protected $fillable = [
        'hospital_id',
        'acao',
        'user_id_relacionado',
        'descricao',
    ];

    public function hospital()
    {
        return $this->belongsTo(Hospital::class);
    }

    public function relatedUser()
    {
        return $this->belongsTo(User::class, 'user_id_relacionado');
    }
}

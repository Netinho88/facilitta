<?php

namespace App\Models\FacilitaVida;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Specialist extends Model
{
    use HasFactory;

    protected $table = 'specialists';

    protected $fillable = [
        'hospital_id',
        'nome',
        'especialidade',
        'numero_ordem_profissional',
        'foto',
        'biografia',
        'dias_disponiveis',
        'horario_inicio',
        'horario_fim',
        'ativo',
    ];

    protected $casts = [
        'dias_disponiveis' => 'array',
        'ativo' => 'boolean',
    ];

    public function hospital()
    {
        return $this->belongsTo(Hospital::class);
    }
}

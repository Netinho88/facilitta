<?php

namespace App\Models\FacilitaVida;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Hospital extends Model
{
    use HasFactory;

    protected $table = 'hospitals';

    protected $hidden = [
        'licenca_path',
    ];

    protected $fillable = [
        'user_id',
        'nome_oficial',
        'tipo',
        'nif',
        'licenca_path',
        'email_institucional',
        'telefone_institucional',
        'provincia',
        'municipio',
        'bairro',
        'endereco',
        'latitude',
        'longitude',
        'horario_funcionamento',
        'atendimento_24h',
        'aceita_seguro',
        'descricao_institucional',
        'foto_capa',
        'logotipo',
        'status',
        'verificado_em',
        'aprovado_por',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'atendimento_24h' => 'boolean',
        'aceita_seguro' => 'boolean',
        'verificado_em' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'aprovado_por');
    }

    public function specialists()
    {
        return $this->hasMany(Specialist::class);
    }

    public function bloodStocks()
    {
        return $this->hasMany(BloodStock::class);
    }

    public function donationRequests()
    {
        return $this->hasMany(DonationRequest::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function teleconsultations()
    {
        return $this->hasMany(Teleconsultation::class);
    }

    public function activityLogs()
    {
        return $this->hasMany(HospitalActivityLog::class);
    }

    public function donationHistories()
    {
        return $this->hasMany(DonationHistory::class);
    }

    public function isApproved(): bool
    {
        return $this->status === 'aprovado';
    }
}

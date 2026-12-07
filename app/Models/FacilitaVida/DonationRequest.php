<?php

namespace App\Models\FacilitaVida;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class DonationRequest extends Model
{
    use HasFactory;

    protected $table = 'donation_requests';

    protected $fillable = [
        'hospital_id',
        'requester_user_id',
        'provincia',
        'municipio',
        'latitude',
        'longitude',
        'blood_type',
        'quantidade',
        'urgencia',
        'mensagem',
        'status',
    ];

    public function hospital()
    {
        return $this->belongsTo(Hospital::class);
    }

    public function responses()
    {
        return $this->hasMany(DonationResponse::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requester_user_id');
    }
}

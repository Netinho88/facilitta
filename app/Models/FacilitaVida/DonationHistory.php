<?php

namespace App\Models\FacilitaVida;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DonationHistory extends Model
{
    use HasFactory;

    protected $table = 'donation_history';

    protected $fillable = [
        'user_id',
        'hospital_id',
        'blood_type',
        'data_doacao',
        'confirmado_por',
    ];

    protected $casts = [
        'data_doacao' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function hospital()
    {
        return $this->belongsTo(Hospital::class);
    }

    public function confirmer()
    {
        return $this->belongsTo(User::class, 'confirmado_por');
    }
}

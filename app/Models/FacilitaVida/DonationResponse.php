<?php

namespace App\Models\FacilitaVida;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DonationResponse extends Model
{
    use HasFactory;

    protected $table = 'donation_responses';

    protected $fillable = [
        'donation_request_id',
        'user_id',
        'status',
    ];

    public function donationRequest()
    {
        return $this->belongsTo(DonationRequest::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

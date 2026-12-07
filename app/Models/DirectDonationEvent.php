<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DirectDonationEvent extends Model
{
    protected $fillable = ['direct_donation_id', 'event_type', 'detail_code', 'actor_user_id'];

    public function donation()
    {
        return $this->belongsTo(DirectDonation::class, 'direct_donation_id');
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}

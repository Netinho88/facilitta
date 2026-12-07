<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DirectDonation extends Model
{
    protected $fillable = [
        'idempotency_key',
        'transfer_reference',
        'donor_user_id',
        'recipient_user_id',
        'amount',
        'status',
        'failure_code',
    ];

    public function donor()
    {
        return $this->belongsTo(User::class, 'donor_user_id');
    }

    public function recipient()
    {
        return $this->belongsTo(User::class, 'recipient_user_id');
    }

    public function events()
    {
        return $this->hasMany(DirectDonationEvent::class)->latest();
    }

    public function transactions()
    {
        return $this->hasMany(WalletTransaction::class, 'transfer_reference', 'transfer_reference');
    }
}

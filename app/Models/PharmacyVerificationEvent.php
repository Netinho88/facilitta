<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PharmacyVerificationEvent extends Model
{
    protected $fillable = ['pharmacy_id', 'admin_user_id', 'decision', 'reason'];

    public function pharmacy()
    {
        return $this->belongsTo(Pharmacy::class);
    }

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_user_id');
    }
}

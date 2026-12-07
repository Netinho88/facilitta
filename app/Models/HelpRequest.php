<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HelpRequest extends Model
{
    protected $fillable = ['user_id', 'category', 'title', 'description', 'urgency', 'provincia', 'municipio', 'status'];

    public function requester() { return $this->belongsTo(User::class, 'user_id'); }
    public function responses() { return $this->hasMany(HelpRequestResponse::class); }
    public function walletTransactions() { return $this->hasMany(WalletTransaction::class); }
}

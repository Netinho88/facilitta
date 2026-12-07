<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HelpRequestResponse extends Model
{
    protected $fillable = ['help_request_id', 'user_id', 'status'];
    public function helpRequest() { return $this->belongsTo(HelpRequest::class); }
    public function user() { return $this->belongsTo(User::class); }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminSecurityAttempt extends Model
{
    protected $table = 'admin_security_attempts';

    protected $fillable = [
        'admin_id',
        'attempt_type',
        'attempts',
        'last_error_at',
    ];

    protected $casts = [
        'last_error_at' => 'datetime',
    ];

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}

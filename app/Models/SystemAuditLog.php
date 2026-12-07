<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemAuditLog extends Model
{
    protected $table = 'system_audit_logs';

    protected $fillable = [
        'admin_id',
        'affected_user_id',
        'amount',
        'ip',
        'status',
        'action',
        'reason',
    ];

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function affectedUser()
    {
        return $this->belongsTo(User::class, 'affected_user_id');
    }
}

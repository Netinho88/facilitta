<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pharmacy extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_SUSPENDED = 'suspended';

    protected $fillable = [
        'company_id', 'hospital_id', 'legal_name', 'neighborhood', 'responsible_name', 'responsible_role',
        'responsible_phone', 'license_number', 'license_document_path', 'status',
        'verification_reason', 'verified_by', 'verified_at',
    ];

    protected $hidden = ['license_document_path'];

    protected $casts = ['verified_at' => 'datetime', 'expiry_alert_days' => 'integer'];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function hospital()
    {
        return $this->belongsTo(FacilitaVida\Hospital::class);
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function verificationEvents()
    {
        return $this->hasMany(PharmacyVerificationEvent::class)->latest();
    }

    public function offers()
    {
        return $this->hasMany(PharmacyOffer::class);
    }

    public function orderItems()
    {
        return $this->hasMany(PharmacyOrderItem::class);
    }

    public function orders()
    {
        return $this->hasMany(PharmacyOrder::class);
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }
}

<?php

namespace App\Models;

use App\Models\FacilitaVida\DonationHistory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\FacilitaVida\Hospital;
use App\Models\FacilitaVida\SolidarityPoint;
use App\Models\FacilitaVida\UserLevel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Models\Wallet;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'google_id',
        'password',
        'type',
        'account_type',
        'blood_group',
        'blood_type',
        'blood_visibility',
        'receives_solidarity_notifications',
        'needs_mode_enabled',
        'is_donor',
        'ultima_doacao',
        'disponivel_emergencia',
        'raio_disponivel_km',
        'provincia',
        'company_name',
        'nif',
        'category',
        'description',
        'phone_country_code',
        'phone_number',
        'latitude',
        'longitude',
        'location_accuracy',
        'location_updated_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_admin' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
        'location_accuracy' => 'float',
        'location_updated_at' => 'datetime',
        'blood_visibility' => 'boolean',
        'receives_solidarity_notifications' => 'boolean',
        'needs_mode_enabled' => 'boolean',
        'is_donor' => 'boolean',
        'disponivel_emergencia' => 'boolean',
        'ultima_doacao' => 'date',
    ];

    public function canManageAdmins(): bool
    {
        return $this->is_admin && $this->admin_level === 'super';
    }

    public function hasCompanyProfile(): bool
    {
        if ($this->relationLoaded('company')) {
            return $this->company !== null;
        }

        return $this->company()->exists();
    }

    public function canAccessCompanyArea(): bool
    {
        return ($this->account_type ?? null) === 'company'
            || ($this->type ?? null) === 'company'
            || $this->hasCompanyProfile()
            || $this->canManageAdmins();
    }

    public function isHospital(): bool
    {
        return ($this->account_type ?? null) === 'hospital' || ($this->type ?? null) === 'hospital';
    }

    public function isHospitalApproved(): bool
    {
        if (!$this->isHospital()) {
            return false;
        }

        if ($this->relationLoaded('hospital')) {
            return $this->hospital && $this->hospital->isApproved();
        }

        return $this->hospital()->where('status', 'aprovado')->exists();
    }

    public function canViewBloodData(): bool
    {
        return $this->isHospitalApproved();
    }

    public function canCreateHelpRequests(): bool
    {
        return $this->type === 'needy'
            || ($this->type === 'user' && (bool) $this->needs_mode_enabled);
    }

    public function getEffectiveBloodTypeAttribute(): ?string
    {
        return $this->blood_type ?: $this->blood_group;
    }

    public function company()
    {
        return $this->hasOne(Company::class);
    }

    public function wallet()
    {
        return $this->hasOne(Wallet::class);
    }

    public function hospital()
    {
        return $this->hasOne(Hospital::class);
    }

    public function helpRequests()
    {
        return $this->hasMany(HelpRequest::class);
    }

    public function helpRequestResponses()
    {
        return $this->hasMany(HelpRequestResponse::class);
    }

    public function solidarityPoints()
    {
        return $this->hasMany(SolidarityPoint::class);
    }

    public function userLevel()
    {
        return $this->hasOne(UserLevel::class);
    }

    public function donationHistories()
    {
        return $this->hasMany(DonationHistory::class);
    }

    public function productReviews()
    {
        return $this->hasMany(CompanyProductReview::class);
    }

    public function productReactions()
    {
        return $this->hasMany(CompanyProductReaction::class);
    }

    public function followers()
    {
        return $this->belongsToMany(
            self::class,
            'user_follows',
            'followed_user_id',
            'follower_user_id'
        )->withTimestamps();
    }

    public function followingUsers()
    {
        return $this->belongsToMany(
            self::class,
            'user_follows',
            'follower_user_id',
            'followed_user_id'
        )->withTimestamps();
    }

    public function isFollowingUser(int $userId): bool
    {
        return $this->followingUsers()->where('followed_user_id', $userId)->exists();
    }
}

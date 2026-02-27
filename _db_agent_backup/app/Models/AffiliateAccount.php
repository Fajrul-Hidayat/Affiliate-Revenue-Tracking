<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AffiliateAccount extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'account_name',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'deleted_at' => 'datetime',
        ];
    }

    // ─── Relationships ────────────────────────────────────────────────────────

    /** Users and their roles within this account */
    public function accountUserRoles(): HasMany
    {
        return $this->hasMany(AccountUserRole::class);
    }

    /** Tracking codes belonging to this account */
    public function trackingCodes(): HasMany
    {
        return $this->hasMany(TrackingCode::class);
    }

    /** Commission split rules configured for this account */
    public function commissionRules(): HasMany
    {
        return $this->hasMany(CommissionRule::class);
    }

    /** Revenue distributions associated with this account */
    public function revenueDistributions(): HasMany
    {
        return $this->hasMany(RevenueDistribution::class);
    }

    // ─── Scopes ───────────────────────────────────────────────────────────────

    /** Only active (non-deleted) accounts */
    public function scopeActive($query)
    {
        return $query->whereNull('deleted_at');
    }
}

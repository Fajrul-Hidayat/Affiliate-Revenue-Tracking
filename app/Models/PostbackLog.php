<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PostbackLog extends Model
{
    use HasFactory;

    // No SoftDeletes — postback logs are immutable audit records

    protected $fillable = [
        'tracking_code_id',
        'revenue_amount',
        'currency',
        'revenue_amount_eur',
        'exchange_rate_id',
        'click_id',
        'raw_payload',
        'ip_address',
        'is_valid',
        'is_processed',
        'received_at',
    ];

    protected function casts(): array
    {
        return [
            'revenue_amount'     => 'decimal:4',
            'revenue_amount_eur' => 'decimal:4',
            'raw_payload'        => 'array',
            'is_valid'           => 'boolean',
            'is_processed'       => 'boolean',
            'received_at'        => 'datetime',
        ];
    }

    // ─── Relationships ────────────────────────────────────────────────────────

    public function trackingCode(): BelongsTo
    {
        return $this->belongsTo(TrackingCode::class);
    }

    public function exchangeRate(): BelongsTo
    {
        return $this->belongsTo(ExchangeRate::class);
    }

    /** Revenue distribution rows calculated from this postback */
    public function revenueDistributions(): HasMany
    {
        return $this->hasMany(RevenueDistribution::class);
    }

    // ─── Scopes ───────────────────────────────────────────────────────────────

    public function scopeValid($query)
    {
        return $query->where('is_valid', true);
    }

    public function scopeUnprocessed($query)
    {
        return $query->where('is_valid', true)->where('is_processed', false);
    }
}

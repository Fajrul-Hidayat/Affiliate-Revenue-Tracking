<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RevenueDistribution extends Model
{
    use HasFactory;

    // No SoftDeletes — financial records are immutable.
    // Corrections must be done via reversal entries (new rows).

    protected $fillable = [
        'postback_log_id',
        'affiliate_account_id',
        'payee_user_id',
        'payee_role',
        'gross_revenue_eur',
        'share_percentage',
        'share_amount_eur',
        'calculated_at',
    ];

    protected function casts(): array
    {
        return [
            'gross_revenue_eur' => 'decimal:4',
            'share_percentage'  => 'decimal:4',
            'share_amount_eur'  => 'decimal:4',
            'calculated_at'     => 'datetime',
        ];
    }

    // ─── Relationships ────────────────────────────────────────────────────────

    public function postbackLog(): BelongsTo
    {
        return $this->belongsTo(PostbackLog::class);
    }

    public function affiliateAccount(): BelongsTo
    {
        return $this->belongsTo(AffiliateAccount::class);
    }

    /** The user who receives this distribution share */
    public function payee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payee_user_id');
    }

    // ─── Scopes ───────────────────────────────────────────────────────────────

    public function scopeAdmin($query)
    {
        return $query->where('payee_role', 'admin');
    }

    public function scopeForAccount($query, int $affiliateAccountId)
    {
        return $query->where('affiliate_account_id', $affiliateAccountId);
    }

    public function scopeInPeriod($query, string $from, string $to)
    {
        return $query->whereBetween('calculated_at', [$from, $to]);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CommissionRule extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'affiliate_account_id',
        'payee_user_id',
        'payee_role',
        'type',
        'amount',
        'priority',
    ];

    protected function casts(): array
    {
        return [
            'amount'     => 'decimal:4',
            'priority'   => 'integer',
            'deleted_at' => 'datetime',
        ];
    }

    // ─── Relationships ────────────────────────────────────────────────────────

    public function affiliateAccount(): BelongsTo
    {
        return $this->belongsTo(AffiliateAccount::class);
    }

    /** The user who receives this commission share */
    public function payee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payee_user_id');
    }

    // ─── Scopes ───────────────────────────────────────────────────────────────

    /** Only percentage-type rules — used for sum validation */
    public function scopePercentage($query)
    {
        return $query->where('type', 'percentage');
    }

    /** Rules for a specific affiliate account, non-deleted, ordered by priority */
    public function scopeForAccount($query, int $affiliateAccountId)
    {
        return $query
            ->where('affiliate_account_id', $affiliateAccountId)
            ->orderBy('priority');
    }
}

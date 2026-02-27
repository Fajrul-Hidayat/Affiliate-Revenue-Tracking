<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExchangeRate extends Model
{
    use HasFactory;

    // No SoftDeletes — historical rates are immutable; add new rows only

    protected $fillable = [
        'currency_from',
        'currency_to',
        'rate',
        'rate_date',
        'source',
    ];

    protected function casts(): array
    {
        return [
            'rate'      => 'decimal:6',
            'rate_date' => 'date',
        ];
    }

    // ─── Relationships ────────────────────────────────────────────────────────

    /** Postback logs that used this exchange rate */
    public function postbackLogs(): HasMany
    {
        return $this->hasMany(PostbackLog::class);
    }

    // ─── Scopes ───────────────────────────────────────────────────────────────

    /**
     * Get the most recent rate for a currency pair on or before a given date.
     *
     * @param  \Illuminate\Database\Eloquent\Builder $query
     * @param  string $currencyFrom
     * @param  string $date  (Y-m-d)
     */
    public function scopeLatestFor($query, string $currencyFrom, string $date, string $currencyTo = 'EUR')
    {
        return $query
            ->where('currency_from', $currencyFrom)
            ->where('currency_to', $currencyTo)
            ->where('rate_date', '<=', $date)
            ->orderByDesc('rate_date')
            ->limit(1);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WeeklyReport extends Model
{
    use HasFactory;

    // No SoftDeletes — report metadata is historical; managed by status enum

    protected $fillable = [
        'week_start',
        'week_end',
        'file_path',
        'file_size_kb',
        'generated_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'week_start'   => 'date',
            'week_end'     => 'date',
            'generated_at' => 'datetime',
        ];
    }

    // ─── Scopes ───────────────────────────────────────────────────────────────

    public function scopeGenerated($query)
    {
        return $query->where('status', 'generated');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    public function isGenerated(): bool
    {
        return $this->status === 'generated';
    }

    public function hasFailed(): bool
    {
        return $this->status === 'failed';
    }
}

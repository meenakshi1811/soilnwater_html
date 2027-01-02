<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A transfer the admin made to a teacher for a month's sales (made outside the site, recorded here).
 */
class TeacherPayout extends Model
{
    public const STATUS_PAID = 'paid';

    public const STATUS_CANCELLED = 'cancelled';

    public const METHODS = [
        'bank_transfer' => 'Bank transfer (NEFT / IMPS / RTGS)',
        'upi' => 'UPI',
        'cheque' => 'Cheque',
        'other' => 'Other',
    ];

    protected $fillable = [
        'educator_id',
        'educator_name',
        'period_month',
        'sales_count',
        'gross_amount',
        'commission_amount',
        'amount',
        'method',
        'reference',
        'note',
        'paid_to',
        'paid_on',
        'status',
        'paid_by',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'period_month' => 'date',
            'paid_on' => 'date',
            'gross_amount' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'amount' => 'decimal:2',
            'cancelled_at' => 'datetime',
        ];
    }

    public function educator(): BelongsTo
    {
        return $this->belongsTo(Educator::class);
    }

    public function earnings(): HasMany
    {
        return $this->hasMany(TeacherEarning::class);
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function scopePaid(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PAID);
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function methodLabel(): string
    {
        return self::METHODS[$this->method] ?? ucfirst((string) $this->method);
    }
}

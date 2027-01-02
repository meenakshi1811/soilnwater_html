<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One verified sale of a teacher's paid study material: what the buyer paid, SoilnWater's commission
 * (at the rate of that day) and the teacher's share, paid out with teacher_payout_id.
 */
class TeacherEarning extends Model
{
    protected $fillable = [
        'educator_id',
        'study_material_id',
        'listing_payment_submission_id',
        'teacher_payout_id',
        'educator_name',
        'material_title',
        'gross_amount',
        'commission_percent',
        'commission_amount',
        'net_amount',
        'earned_at',
    ];

    protected function casts(): array
    {
        return [
            'gross_amount' => 'decimal:2',
            'commission_percent' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'net_amount' => 'decimal:2',
            'earned_at' => 'datetime',
        ];
    }

    public function educator(): BelongsTo
    {
        return $this->belongsTo(Educator::class);
    }

    public function studyMaterial(): BelongsTo
    {
        return $this->belongsTo(StudyMaterial::class);
    }

    public function payout(): BelongsTo
    {
        return $this->belongsTo(TeacherPayout::class, 'teacher_payout_id');
    }

    public function scopeUnpaid(Builder $query): Builder
    {
        return $query->whereNull('teacher_payout_id');
    }

    public function scopeInMonth(Builder $query, Carbon $month): Builder
    {
        return $query->whereBetween('earned_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()]);
    }
}

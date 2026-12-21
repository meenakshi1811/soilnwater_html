<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * An Edu Exchange seller membership plan, set up by an admin (Admin > Edu Exchange > Selling Fee):
 * its price, how long it lasts (duration_days, null: no end) and how many For Sale listings it covers
 * (listing_limit, null: no limit). See EduSellerFee for what a membership gives.
 */
class EduSellerPlan extends Model
{
    protected $fillable = [
        'name',
        'description',
        'amount',
        'duration_days',
        'listing_limit',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'duration_days' => 'integer',
            'listing_limit' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** The plans members can take now, in the admin's order (then the cheapest first) */
    public function scopeOffered(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('amount', '>', 0)->orderBy('sort_order')->orderBy('amount')->orderBy('id');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('amount')->orderBy('id');
    }

    public function getFormattedAmountAttribute(): string
    {
        return PremiumPrice::formatAmount($this->amount);
    }

    /** What a payment keeps of its plan (the plan may change or be deleted later) */
    public function snapshot(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'amount' => (float) $this->amount,
            'duration_days' => $this->duration_days,
            'listing_limit' => $this->listing_limit,
        ];
    }

    /** For the payment popup and the pages: the plan and its labels */
    public function toOffer(): array
    {
        $total = (float) $this->amount;
        $base = round($total / 1.18, 2);

        return $this->snapshot() + [
            'description' => $this->description,
            'formatted' => $this->formatted_amount,
            'base' => PremiumPrice::formatAmount($base),
            'gst' => PremiumPrice::formatAmount(round($total - $base, 2)),
            'validity' => self::validityLabel($this->duration_days),
            'listings' => self::listingsLabel($this->listing_limit),
        ];
    }

    public static function validityLabel(?int $days): string
    {
        if (! $days) {
            return 'No end date';
        }
        if ($days % 365 === 0) {
            $years = intdiv($days, 365);

            return $years.' '.($years === 1 ? 'year' : 'years');
        }
        if ($days % 30 === 0) {
            $months = intdiv($days, 30);

            return $months.' '.($months === 1 ? 'month' : 'months');
        }

        return $days.' '.($days === 1 ? 'day' : 'days');
    }

    public static function listingsLabel(?int $limit): string
    {
        return $limit ? $limit.' For Sale '.($limit === 1 ? 'listing' : 'listings') : 'Unlimited For Sale listings';
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A Give Back to Education donation campaign ("Donate 500 School Books"), set up by an admin.
 * Members' approved donations given to it count toward its target.
 */
class EduDonationCampaign extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'summary',
        'description',
        'item_type',
        'target_quantity',
        'beneficiary',
        'location',
        'image_path',
        'starts_on',
        'ends_on',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_active' => 'boolean',
            'target_quantity' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function donations(): HasMany
    {
        return $this->hasMany(EduDonation::class, 'campaign_id');
    }

    /** Active, started and not ended: open for donations */
    public function scopeOpen(Builder $query): Builder
    {
        $today = now()->toDateString();

        return $query->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('starts_on')->orWhereDate('starts_on', '<=', $today))
            ->where(fn (Builder $q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', $today));
    }

    /** What visitors see: active ones (open, upcoming or ended) */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function isOpen(): bool
    {
        return $this->is_active
            && ($this->starts_on === null || $this->starts_on->lte(today()))
            && ($this->ends_on === null || $this->ends_on->gte(today()));
    }

    public function statusLabel(): string
    {
        if (! $this->is_active) {
            return 'Hidden';
        }
        if ($this->starts_on && $this->starts_on->gt(today())) {
            return 'Starts '.$this->starts_on->format('d M Y');
        }
        if ($this->ends_on && $this->ends_on->lt(today())) {
            return 'Ended';
        }

        return 'Open';
    }

    /** Items donated so far: approved donations given to it */
    public function donatedQuantity(): int
    {
        if (array_key_exists('donated_quantity', $this->attributes)) {
            return (int) $this->attributes['donated_quantity'];
        }

        return (int) $this->donations()
            ->where('mode', 'donate')
            ->where('approval_status', EduDonation::APPROVAL_APPROVED)
            ->sum('quantity');
    }

    /** 0–100 */
    public function progressPercent(): int
    {
        if (! $this->target_quantity) {
            return 0;
        }

        return (int) min(100, round($this->donatedQuantity() * 100 / $this->target_quantity));
    }

    /** Adds donated_quantity to a query (one query for a list of campaigns) */
    public function scopeWithDonatedQuantity(Builder $query): Builder
    {
        return $query->withSum(['donations as donated_quantity' => fn (Builder $donations) => $donations
            ->where('mode', 'donate')
            ->where('approval_status', EduDonation::APPROVAL_APPROVED)], 'quantity');
    }

    public function itemTypeLabel(): string
    {
        return EduDonation::TYPES[$this->item_type][0] ?? 'Any educational items';
    }

    public function itemTypeIcon(): string
    {
        return EduDonation::TYPES[$this->item_type][1] ?? 'fa-hand-holding-heart';
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? asset($this->image_path) : null;
    }

    public function publicUrl(): string
    {
        return route('edu-exchange.campaigns.show', $this);
    }

    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'campaign';
        $slug = $base;
        $n = 2;
        while (self::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }
}

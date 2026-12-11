<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** "Report listing" on an Edu Exchange item: an admin checks it (Admin > Edu Exchange Reports) */
class EduListingReport extends Model
{
    public const REASONS = [
        'prohibited' => 'Prohibited or unsafe item',
        'fake' => 'Fake product or misleading photos',
        'duplicate' => 'Duplicate listing',
        'wrong_info' => 'Wrong price, category or details',
        'not_available' => 'Item no longer available',
        'suspicious' => 'Suspicious seller or scam',
        'personal_info' => "Shows a child's personal details",
        'other' => 'Something else',
    ];

    public const STATUSES = [
        'open' => 'Open',
        'resolved' => 'Action taken',
        'dismissed' => 'Dismissed',
    ];

    protected $fillable = ['user_id', 'listing_type', 'listing_id', 'reason', 'details', 'status', 'admin_note', 'handled_at', 'handled_by'];

    protected function casts(): array
    {
        return ['handled_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function listing(): MorphTo
    {
        return $this->morphTo();
    }

    public function reasonLabel(): string
    {
        return self::REASONS[$this->reason] ?? 'Other';
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? 'Open';
    }
}

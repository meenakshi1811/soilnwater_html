<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An Edu Exchange "Platform Chat": a private two-person Community Chat group between a member
 * interested in a listing and its lister (App\Services\EduListingChatService). Deleted, with all
 * its messages, CHAT_DAYS after it starts.
 */
class EduListingChat extends Model
{
    public const CHAT_DAYS = 30;

    protected $fillable = [
        'edu_donation_id',
        'buyer_id',
        'lister_id',
        'group_topic_id',
        'topic_id',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(EduDonation::class, 'edu_donation_id');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function lister(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lister_id');
    }

    public function groupTopic(): BelongsTo
    {
        return $this->belongsTo(DiscussionTopic::class, 'group_topic_id');
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(DiscussionTopic::class, 'topic_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at === null || $this->expires_at->isPast();
    }
}

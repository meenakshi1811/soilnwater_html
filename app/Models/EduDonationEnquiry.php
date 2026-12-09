<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** "I'm interested" / "I can help" about a member's donation or request in Edu Exchange */
class EduDonationEnquiry extends Model
{
    protected $fillable = [
        'edu_donation_id',
        'user_id',
        'name',
        'email',
        'phone',
        'message',
        'status',
    ];

    public function donation(): BelongsTo
    {
        return $this->belongsTo(EduDonation::class, 'edu_donation_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

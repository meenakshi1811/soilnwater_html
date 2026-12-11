<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** A member's saved Edu Exchange item: a school's / seller's listing or a member's */
class EduFavourite extends Model
{
    /** The kinds of listing, as sent by the Save buttons => model */
    public const KINDS = [
        'material' => InstituteMaterial::class,
        'listing' => EduDonation::class,
    ];

    protected $fillable = ['user_id', 'listing_type', 'listing_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function listing(): MorphTo
    {
        return $this->morphTo();
    }

    /** "material" or "listing", for a Save / Report button */
    public static function kindOf(InstituteMaterial|EduDonation $listing): string
    {
        return $listing instanceof InstituteMaterial ? 'material' : 'listing';
    }

    /**
     * The keys ("material:12", "listing:3") of the items a member has saved, for marking the Save
     * buttons on a page.
     *
     * @return array<string, true>
     */
    public static function keysFor(?User $user): array
    {
        if (! $user) {
            return [];
        }

        return self::query()
            ->where('user_id', $user->id)
            ->get(['listing_type', 'listing_id'])
            ->mapWithKeys(fn (self $favourite) => [array_search($favourite->listing_type, self::KINDS, true).':'.$favourite->listing_id => true])
            ->all();
    }
}

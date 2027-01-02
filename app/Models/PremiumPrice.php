<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class PremiumPrice extends Model
{
    /** (not Edu Exchange's seller membership: its plans have the prices, Admin > Edu Exchange > Selling Fee) */
    public const TYPES = ['vendor', 'service', 'consultant', 'edu_sell_post'];

    /** The first price of a type (the admin changes it under Premium Prices) */
    private const DEFAULT_AMOUNTS = [
        'edu_seller' => 99.00,
        'edu_sell_post' => 29.00,
        // (not prices: Edu Exchange's high price charge, a percentage of the selling price, and how far
        // of the original price a selling price may reach before it applies, in %; see EduListingFee)
        'edu_sell_markup' => 5.00,
        'edu_sell_markup_limit' => 60.00,
        // (not a price either: SoilnWater's share of a teacher's study material sale, in %; see
        // TeacherPayoutService)
        'study_material_commission' => 10.00,
    ];

    /**
     * Off until an admin turns them on (Admin > Edu Exchange > Selling Fee): Edu Exchange's seller
     * membership, fee per listing and high price charge; selling is free meanwhile
     */
    public const OFF_BY_DEFAULT = ['edu_seller', 'edu_sell_post', 'edu_sell_markup'];

    /** Payment types priced by another type (a book seller's shop item: the per-listing price) */
    private const PRICED_AS = ['edu_shop_post' => 'edu_sell_post'];

    protected $fillable = [
        'profile_type',
        'amount',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return array{label: string, singular: string, icon: string, color: string, description: string}
     */
    public static function typeMeta(string $type): array
    {
        return match ($type) {
            'vendor' => [
                'label' => 'Vendors',
                'singular' => 'Vendor',
                'icon' => 'fa-store',
                'color' => 'green',
                'description' => 'Premium membership price for vendor profiles',
            ],
            'service' => [
                'label' => 'Service Providers',
                'singular' => 'Service Provider',
                'icon' => 'fa-screwdriver-wrench',
                'color' => 'orange',
                'description' => 'Premium membership price for service provider profiles',
            ],
            'consultant' => [
                'label' => 'Consultants',
                'singular' => 'Consultant',
                'icon' => 'fa-user-tie',
                'color' => 'blue',
                'description' => 'Premium membership price for consultant profiles',
            ],
            'edu_seller' => [
                'label' => 'Edu Exchange Sellers',
                'singular' => 'Edu Exchange Seller',
                'icon' => 'fa-graduation-cap',
                'color' => 'green',
                'description' => 'Edu Exchange seller membership: on or off (its plans and prices: Edu Exchange > Selling Fee)',
            ],
            'edu_sell_post' => [
                'label' => 'Edu Exchange Sale Listing',
                'singular' => 'Edu Exchange Sale Listing',
                'icon' => 'fa-tag',
                'color' => 'orange',
                'description' => 'Fee per For Sale listing for members and book sellers without the seller membership (inactive: no per-listing fee)',
            ],
            default => [
                'label' => ucfirst($type),
                'singular' => ucfirst($type),
                'icon' => 'fa-crown',
                'color' => 'green',
                'description' => 'Premium membership price',
            ],
        };
    }

    /**
     * Ensure one row exists for each supported profile type.
     *
     * @return Collection<int, self>
     */
    public static function ensureDefaults(): Collection
    {
        foreach (self::TYPES as $type) {
            self::query()->firstOrCreate(
                ['profile_type' => $type],
                ['amount' => self::DEFAULT_AMOUNTS[$type] ?? 999.00, 'is_active' => ! in_array($type, self::OFF_BY_DEFAULT, true)]
            );
        }

        $order = array_flip(self::TYPES);

        return self::query()
            ->whereIn('profile_type', self::TYPES)
            ->get()
            ->sortBy(fn (self $price) => $order[$price->profile_type] ?? 99)
            ->values();
    }

    public static function amountFor(string $type): float
    {
        $type = self::PRICED_AS[$type] ?? $type;
        $price = self::query()->where('profile_type', $type)->first();

        if (! $price) {
            $price = self::query()->firstOrCreate(
                ['profile_type' => $type],
                ['amount' => self::DEFAULT_AMOUNTS[$type] ?? 999.00, 'is_active' => ! in_array($type, self::OFF_BY_DEFAULT, true)]
            );
        }

        return (float) $price->amount;
    }

    public static function formatAmount(float|string|null $amount): string
    {
        return '₹'.number_format((float) $amount, 2);
    }

    public function getFormattedAmountAttribute(): string
    {
        return self::formatAmount($this->amount);
    }

    public function getMetaAttribute(): array
    {
        return self::typeMeta((string) $this->profile_type);
    }
}

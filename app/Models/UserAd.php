<?php

namespace App\Models;

use App\Models\Concerns\HasAdShareUrl;
use App\Support\ModulePermissions;
use App\Support\SocialShare;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UserAd extends Model
{
    use HasAdShareUrl;

    protected $fillable = [
        'user_id',
        'ad_template_id',
        'size_type',
        'title',
        'short_description',
        'category_id',
        'subcategory_id',
        'selected_modules',
        'selected_category_ids',
        'selected_subcategory_ids',
        'location',
        'location_lat',
        'location_lng',
        'status',
        'fields_json',
        'rendered_html',
        'final_image',
        'valid_until',
        'submitted_at',
        'reviewed_by',
        'reviewed_at',
        'review_note',
        'is_sponsored',
        'base_price_per_day',
        'total_days',
        'subtotal',
        'gst_rate',
        'gst_amount',
        'grand_total',
    ];

    protected $casts = [
        'fields_json' => 'array',
        'location_lat' => 'float',
        'location_lng' => 'float',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'valid_until' => 'date',
        'selected_modules' => 'array',
        'selected_category_ids' => 'array',
        'selected_subcategory_ids' => 'array',
        'is_sponsored' => 'boolean',
        'base_price_per_day' => 'decimal:2',
        'total_days' => 'integer',
        'subtotal' => 'decimal:2',
        'gst_rate' => 'decimal:2',
        'gst_amount' => 'decimal:2',
        'grand_total' => 'decimal:2',
    ];


    public function scopeSelectedForModule(Builder $query, string $module): Builder
    {
        $module = strtolower(trim($module));
        $moduleVariants = collect([$module, ModulePermissions::modules()[$module] ?? null])
            ->when($module === 'vendors', fn ($variants) => $variants->merge(['vendor', 'Vendor', 'Vendors']))
            ->when($module === 'consultants', fn ($variants) => $variants->merge(['consultant', 'Consultant', 'Consultants']))
            ->when($module === 'service_providers', fn ($variants) => $variants->merge(['services', 'Services', 'service_provider', 'service providers', 'Service Providers', 'ServiceProvider']))
            ->filter(fn ($variant) => is_string($variant) && $variant !== '')
            ->unique()
            ->values();

        return $query->where(function (Builder $moduleQuery) use ($moduleVariants): void {
            foreach ($moduleVariants as $variant) {
                $moduleQuery->orWhereJsonContains('selected_modules', $variant);
            }
        });
    }

    public function scopeAssignedToModule(Builder $query, string $module): Builder
    {
        $module = strtolower(trim($module));
        $moduleVariants = collect([$module, ModulePermissions::modules()[$module] ?? null])
            ->when($module === 'vendors', fn ($variants) => $variants->merge(['vendor', 'Vendor', 'Vendors']))
            ->when($module === 'consultants', fn ($variants) => $variants->merge(['consultant', 'Consultant', 'Consultants']))
            ->when($module === 'service_providers', fn ($variants) => $variants->merge(['services', 'Services', 'service_provider', 'service providers', 'Service Providers', 'ServiceProvider']))
            ->filter(fn ($variant) => is_string($variant) && $variant !== '')
            ->unique()
            ->values();

        static $categoryIdsByModule = [];

        $categoryIdsByModule[$module] ??= Category::query()
            ->where(function (Builder $categoryQuery) use ($moduleVariants): void {
                foreach ($moduleVariants as $variant) {
                    $categoryQuery->orWhereJsonContains('modules', $variant);
                }
            })
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values();

        $categoryIds = $categoryIdsByModule[$module];

        return $query->where(function (Builder $assignmentQuery) use ($moduleVariants, $categoryIds): void {
            foreach ($moduleVariants as $variant) {
                $assignmentQuery->orWhereJsonContains('selected_modules', $variant);
            }

            if ($categoryIds->isEmpty()) {
                return;
            }

            $assignmentQuery
                ->orWhereIn('category_id', $categoryIds)
                ->orWhereIn('subcategory_id', $categoryIds);

            foreach ($categoryIds as $categoryId) {
                $assignmentQuery
                    ->orWhereJsonContains('selected_category_ids', $categoryId)
                    ->orWhereJsonContains('selected_subcategory_ids', $categoryId);
            }
        });
    }


    protected static function booted(): void
    {
        static::updating(function (UserAd $ad): void {
            $editableFields = [
                'title',
                'short_description',
                'category_id',
                'subcategory_id',
                'selected_category_ids',
                'selected_subcategory_ids',
                'selected_modules',
                'location',
                'location_lat',
                'location_lng',
                'fields_json',
                'rendered_html',
                'final_image',
                'valid_until',
                'is_sponsored',
                'base_price_per_day',
                'total_days',
                'subtotal',
                'gst_rate',
                'gst_amount',
                'grand_total',
            ];

            $requiresReapproval = $ad->getOriginal('status') === 'approved'
                && collect($editableFields)->contains(fn (string $field) => $ad->isDirty($field));

            if (! $requiresReapproval) {
                return;
            }

            $ad->status = 'pending';
            $ad->reviewed_by = null;
            $ad->reviewed_at = null;
            $ad->review_note = null;
            $ad->submitted_at = now();
        });
    }
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(AdTemplate::class, 'ad_template_id');
    }

    public function adSize(): BelongsTo
    {
        return $this->belongsTo(AdSize::class, 'size_type', 'size_key');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'subcategory_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(AdReport::class, 'user_ad_id');
    }

    public function isExpired(): bool
    {
        return $this->valid_until !== null && $this->valid_until->lt(Carbon::today());
    }

    public function isCurrentlyActive(): bool
    {
        return $this->status === 'approved' && ! $this->isExpired();
    }

    public function seoTitle(): string
    {
        return $this->title.' | SoilnWater Ads Market';
    }

    public function seoDescription(): string
    {
        return filled($this->short_description)
            ? (string) $this->short_description
            : 'Special marketplace ad available now.';
    }

    /**
     * @return array{url: string, width: ?int, height: ?int, path: ?string}
     */
    public function openGraphImage(): array
    {
        return SocialShare::openGraphImageFromPublicPath($this->final_image);
    }

    public function seoImageUrl(): string
    {
        return $this->openGraphImage()['url'];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A book, book set, uniform or other school item a school, college or institute sells or donates.
 * Parents see it once an admin approves it (and the school has not hidden it), on the school's
 * "Books & Uniforms" section and in Edu Exchange, and contact the school about it directly.
 */
class InstituteMaterial extends Model
{
    public const MAX_PHOTOS = 5;

    /** key => [label, icon] */
    public const CATEGORIES = [
        'book' => ['Book', 'fa-book'],
        'book_set' => ['Book set', 'fa-book-open'],
        'uniform' => ['Uniform', 'fa-shirt'],
        'stationery' => ['Stationery', 'fa-pencil'],
        'bag_shoes' => ['Bags & shoes', 'fa-bag-shopping'],
        'other' => ['Other', 'fa-box-open'],
    ];

    public const LISTING_TYPES = [
        'sell' => 'For sale',
        'donate' => 'Free (donation)',
    ];

    public const CONDITIONS = [
        'new' => 'New',
        'like_new' => 'Like new',
        'good' => 'Good',
        'used' => 'Used',
        'needs_repair' => 'Needs minor repair',
    ];

    /** Who a free item is for (the same choices as the Edu Exchange donation form) */
    public const DONATION_FOR = [
        'individual' => 'Individual student / family',
        'school' => 'School / college',
        'ngo' => 'NGO / organisation',
        'open' => 'Open donation (any verified need)',
    ];

    /** How a free item is handed over (the same choices as the Edu Exchange donation form) */
    public const HANDOVER = [
        'pickup' => ['Pickup from us', 'Recipient can collect', 'fa-person-walking'],
        'deliver' => ['We can deliver', 'Within our city', 'fa-box-open'],
        'courier' => ['Courier / shipping', 'By arrangement', 'fa-truck-fast'],
    ];

    public const GENDERS = [
        'boys' => 'Boys',
        'girls' => 'Girls',
        'both' => 'Boys & girls',
    ];

    public const SEASONS = [
        'summer' => 'Summer',
        'winter' => 'Winter',
        'all' => 'All year',
    ];

    /** Suggestions for a uniform's item (the field is free text) */
    public const UNIFORM_ITEMS = ['Shirt', 'Trousers', 'Skirt', 'Tunic', 'Tie', 'Belt', 'Blazer', 'Sweater', 'Tracksuit', 'Sports T-shirt', 'Socks', 'Full uniform set'];

    public const STATUSES = [
        'available' => 'Available',
        'out_of_stock' => 'Out of stock',
        'hidden' => 'Hidden',
    ];

    public const APPROVAL_PENDING = 'pending';

    public const APPROVAL_APPROVED = 'approved';

    public const APPROVAL_DECLINED = 'declined';

    protected $fillable = [
        'institute_id',
        'category',
        'listing_type',
        'donation_for',
        'handover',
        'title',
        'class_label',
        'subject',
        'author',
        'publisher',
        'edition',
        'board',
        'isbn',
        'set_items',
        'item_type',
        'gender',
        'sizes',
        'season',
        'brand',
        'item_condition',
        'mrp',
        'price',
        'quantity',
        'description',
        'photos',
        'status',
        'approval_status',
        'reviewed_at',
        'reviewed_by',
        'review_note',
    ];

    protected function casts(): array
    {
        return [
            'set_items' => 'array',
            'photos' => 'array',
            'mrp' => 'decimal:2',
            'price' => 'decimal:2',
            'quantity' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function enquiries(): HasMany
    {
        return $this->hasMany(InstituteEnquiry::class);
    }

    /**
     * What parents may see: approved by an admin and not hidden by the school. (Columns named with
     * their table: Edu Exchange joins institutes, which has a "status" too.)
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query
            ->where($this->qualifyColumn('approval_status'), self::APPROVAL_APPROVED)
            ->where($this->qualifyColumn('status'), '!=', 'hidden');
    }

    /** Available first, then the newest */
    public function scopeForDisplay(Builder $query): Builder
    {
        return $query
            ->orderByRaw('case when '.$this->qualifyColumn('status')." = 'available' then 0 else 1 end")
            ->latest($this->qualifyColumn('updated_at'))
            ->latest($this->qualifyColumn('id'));
    }

    public function isPubliclyVisible(): bool
    {
        return $this->approval_status === self::APPROVAL_APPROVED && $this->status !== 'hidden';
    }

    public function isDonation(): bool
    {
        return $this->listing_type === 'donate';
    }

    public function isAvailable(): bool
    {
        return $this->status === 'available';
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category][0] ?? 'Item';
    }

    public function categoryIcon(): string
    {
        return self::CATEGORIES[$this->category][1] ?? 'fa-box-open';
    }

    public function conditionLabel(): string
    {
        return self::CONDITIONS[$this->item_condition] ?? 'New';
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? 'Available';
    }

    public function approvalLabel(): string
    {
        return match ($this->approval_status) {
            self::APPROVAL_APPROVED => 'Approved',
            self::APPROVAL_DECLINED => 'Declined',
            default => 'Waiting for approval',
        };
    }

    public static function formatRupees(float|string|null $amount): ?string
    {
        if ($amount === null || $amount === '') {
            return null;
        }

        $value = (float) $amount;
        $formatted = fmod($value, 1.0) === 0.0 ? number_format($value) : number_format($value, 2);

        return '₹'.$formatted;
    }

    /** "₹450", "Free" for a donation, null without a price */
    public function priceLabel(): ?string
    {
        return $this->isDonation() ? 'Free' : self::formatRupees($this->price);
    }

    /** The MRP, when it is more than the selling price (shown struck through) */
    public function mrpLabel(): ?string
    {
        if ($this->mrp === null || (! $this->isDonation() && $this->price !== null && (float) $this->mrp <= (float) $this->price)) {
            return null;
        }

        return self::formatRupees($this->mrp);
    }

    /** Percent off the MRP, e.g. 40 */
    public function discountPercent(): ?int
    {
        if ($this->isDonation() || $this->mrp === null || $this->price === null || (float) $this->mrp <= 0 || (float) $this->price >= (float) $this->mrp) {
            return null;
        }

        return (int) round((1 - (float) $this->price / (float) $this->mrp) * 100);
    }

    /** @return list<string> public URLs of the photos */
    public function photoUrls(): array
    {
        return collect($this->photos ?? [])
            ->filter(fn ($path) => is_string($path) && $path !== '')
            ->map(fn (string $path) => asset($path))
            ->values()
            ->all();
    }

    public function coverUrl(): ?string
    {
        return $this->photoUrls()[0] ?? null;
    }

    /** @return list<array{name: string, author: ?string, publisher: ?string, edition: ?string}> */
    public function setBooks(): array
    {
        return collect($this->set_items ?? [])
            ->filter(fn ($row) => is_array($row) && filled($row['name'] ?? null))
            ->map(fn (array $row) => [
                'name' => (string) $row['name'],
                'author' => filled($row['author'] ?? null) ? (string) $row['author'] : null,
                'publisher' => filled($row['publisher'] ?? null) ? (string) $row['publisher'] : null,
                'edition' => filled($row['edition'] ?? null) ? (string) $row['edition'] : null,
            ])
            ->values()
            ->all();
    }

    /** A short line under the title, e.g. "Class 5 · Mathematics · NCERT" or "Class 1–5 · Girls · Sizes 22–32" */
    public function summaryLine(): string
    {
        $parts = match ($this->category) {
            'book' => [$this->class_label, $this->subject, $this->publisher, $this->edition],
            'book_set' => [$this->class_label, $this->board, count($this->setBooks()) > 0 ? count($this->setBooks()).' '.\Illuminate\Support\Str::plural('book', count($this->setBooks())) : null],
            'uniform' => [$this->class_label, $this->item_type, self::GENDERS[$this->gender] ?? null, filled($this->sizes) ? 'Sizes '.$this->sizes : null],
            default => [$this->class_label, $this->brand],
        };

        return collect($parts)->filter(fn ($part) => filled($part))->implode(' · ');
    }

    /** Label => value pairs for the details table (blank ones left out) */
    public function detailRows(): array
    {
        $rows = [
            'Category' => $this->categoryLabel(),
            'Class' => $this->class_label,
            'Subject' => $this->subject,
            'Author' => $this->author,
            'Publisher' => $this->publisher,
            'Edition / year' => $this->edition,
            'Board' => $this->board,
            'ISBN' => $this->isbn,
            'Item' => $this->item_type,
            'For' => self::GENDERS[$this->gender] ?? null,
            'Sizes' => $this->sizes,
            'Season' => self::SEASONS[$this->season] ?? null,
            'Brand' => $this->brand,
            'Condition' => $this->conditionLabel(),
            'In stock' => $this->quantity !== null ? number_format($this->quantity) : null,
            // (a free item: who it is for and how it is handed over)
            'Donation for' => $this->isDonation() ? (self::DONATION_FOR[$this->donation_for] ?? null) : null,
            'Handover' => $this->isDonation() ? (self::HANDOVER[$this->handover][0] ?? null) : null,
        ];

        return array_filter($rows, fn ($value) => filled($value));
    }

    /**
     * Up to four key facts for the item page's highlight tiles, e.g. Class, Board, Books in set,
     * Sizes: label => [value, icon]
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public function highlights(): array
    {
        $books = count($this->setBooks());
        $facts = [
            'Class' => [$this->class_label, 'fa-graduation-cap'],
            'Board' => [$this->board, 'fa-building-columns'],
            'Books in set' => [$books > 0 ? (string) $books : null, 'fa-layer-group'],
            'Subject' => [$this->subject, 'fa-book'],
            'Publisher' => [$this->publisher, 'fa-print'],
            'Item' => [$this->item_type, 'fa-shirt'],
            'For' => [self::GENDERS[$this->gender] ?? null, 'fa-children'],
            'Sizes' => [$this->sizes, 'fa-ruler'],
            'Season' => [self::SEASONS[$this->season] ?? null, 'fa-sun'],
            'Brand' => [$this->brand, 'fa-certificate'],
        ];

        return array_slice(array_filter($facts, fn (array $fact) => filled($fact[0])), 0, 4, true);
    }

    /** The values the dashboard's edit form is filled with */
    public function toFormPayload(): array
    {
        return [
            'category' => $this->category,
            'listing_type' => $this->listing_type,
            'donation_for' => $this->donation_for,
            'handover' => $this->handover,
            'title' => $this->title,
            'class_label' => $this->class_label,
            'subject' => $this->subject,
            'author' => $this->author,
            'publisher' => $this->publisher,
            'edition' => $this->edition,
            'board' => $this->board,
            'isbn' => $this->isbn,
            'item_type' => $this->item_type,
            'gender' => $this->gender,
            'sizes' => $this->sizes,
            'season' => $this->season,
            'brand' => $this->brand,
            'item_condition' => $this->item_condition,
            'mrp' => $this->mrp,
            'price' => $this->price,
            'quantity' => $this->quantity,
            'description' => $this->description,
            'status' => $this->status,
            'set_items' => $this->setBooks(),
            'photos' => collect($this->photos ?? [])->map(fn ($path) => ['path' => $path, 'url' => asset($path)])->values()->all(),
        ];
    }

    /** The page parents see it on (Edu Exchange) */
    public function publicUrl(): string
    {
        return route('edu-exchange.items.show', $this);
    }

    /* The Edu Exchange grid shows these next to members' donations (EduDonation has the same) */

    /** Who lists it, e.g. "Doon Book Depot, Dehradun" */
    public function listerLine(): string
    {
        $institute = $this->institute;

        return trim(($institute?->displayName() ?? '').($institute?->city ? ', '.$institute->city : ''), ', ');
    }

    public function listerIcon(): string
    {
        return $this->institute?->user?->role === 'book_seller' ? 'fa-store' : 'fa-school';
    }

    /** "Class 5" and the like, after the category and condition on a card */
    public function cardExtra(): ?string
    {
        return $this->class_label;
    }

    /** The card's badge: [label, class] */
    public function badge(): array
    {
        return $this->isDonation() ? ['Donate', 'ex-badge--donate'] : ['For Sale', 'ex-badge--sale'];
    }

    /** The card's price line: [text, extra class] */
    public function cardPrice(): array
    {
        return $this->isDonation()
            ? ['Free (Donation)', 'ex-item__price--donate']
            : [$this->priceLabel() ?? 'Ask for price', ''];
    }

    /** Its Edu Exchange main category (EduExchangeCategories) */
    public function mainCategory(): string
    {
        return \App\Support\EduExchangeCategories::fromMaterial($this->category);
    }

    public function reports(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(EduListingReport::class, 'listing');
    }
}

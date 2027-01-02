<?php

namespace App\Models;

use App\Support\EducatorFileUploader;
use App\Support\HtmlExcerpt;
use App\Support\RichText;
use App\Support\StudyMaterialLocation;
use App\Support\StudyMaterialPreview;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class StudyMaterial extends Model
{
    /** @var list<string> */
    public const COURSE_MATERIAL_TYPES = [
        'study_guides',
        'videos',
        'reference_books',
        'sample_papers',
        'worksheets',
        'question_papers',
        'assignments',
    ];

    protected $fillable = [
        'educator_id',
        'user_id',
        'employee_id',
        'title',
        'slug',
        'description',
        'thumbnail',
        'file_path',
        'file_name',
        'file_type',
        'file_size',
        'pages',
        'material_type',
        'category',
        'class_course',
        'board_university',
        'subject',
        'topic_chapter',
        'exam_test',
        'language',
        'difficulty',
        'academic_year',
        'medium',
        'school_name',
        'city',
        'state',
        'latitude',
        'longitude',
        'is_free',
        'price',
        'preview_pages',
        'preview_percent',
        'is_trending',
        'is_verified',
        'tags',
        'contents',
        'meta',
        'average_rating',
        'reviews_count',
        'views_count',
        'downloads_count',
        'saves_count',
        'status',
        'approved_at',
        'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'contents' => 'array',
            'meta' => 'array',
            'is_free' => 'boolean',
            'price' => 'decimal:2',
            'preview_pages' => 'integer',
            'preview_percent' => 'integer',
            'preview_is_sample' => 'boolean',
            'preview_total_pages' => 'integer',
            'is_trending' => 'boolean',
            'is_verified' => 'boolean',
            'average_rating' => 'decimal:2',
            'approved_at' => 'datetime',
            'last_viewed_at' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    protected static function booted(): void
    {
        // School and city for the notes page counts and filters (see StudyMaterialLocation)
        static::saving(fn (StudyMaterial $material) => StudyMaterialLocation::fill($material));
        static::deleted(fn (StudyMaterial $material) => EducatorFileUploader::deleteIfExists($material->preview_file_path));
    }

    /** "12 Nov 2026, 12:06 PM" (site time), or a dash */
    public static function dashboardTime(?\DateTimeInterface $time, string $none = '—'): string
    {
        return $time ? \Illuminate\Support\Carbon::instance($time)->timezone(config('app.timezone'))->format('d M Y, h:i A') : $none;
    }

    public function educator(): BelongsTo
    {
        return $this->belongsTo(Educator::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The employee who uploaded it from the employee portal (owned by the admin team in user_id)
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(StudyMaterialReview::class)->latest();
    }

    public function bookmarkedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'study_material_bookmarks')->withTimestamps();
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(StudyMaterialPurchase::class);
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function fileUrl(): ?string
    {
        return $this->contentFileUrl('file', $this->file_path);
    }

    /**
     * The address of one of its files: a paid material's opens only for people who bought it, so it
     * goes through the site (StudyMaterialLibraryController::file) instead of straight to the file.
     */
    private function contentFileUrl(string $which, ?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        return $this->isPaidMaterial()
            ? route('study-materials.file', ['slug' => $this->slug, 'which' => $which])
            : asset($path);
    }

    /** The path of one of its files ("file", "solution" or "solved-worksheet") */
    public function contentFilePath(string $which): ?string
    {
        return match ($which) {
            'file' => $this->file_path,
            'solution' => data_get($this->meta, 'solution_file_path'),
            'solved-worksheet' => data_get($this->meta, 'solved_worksheet_file_path'),
            default => null,
        };
    }

    public function thumbnailUrl(): ?string
    {
        return $this->coverImageUrl();
    }

    public function coverImageUrl(): ?string
    {
        if (filled($this->thumbnail)) {
            return asset($this->thumbnail);
        }

        $coverUrl = trim((string) data_get($this->meta, 'cover_url'));

        return filled($coverUrl) ? $coverUrl : null;
    }

    /**
     * Picture for listing cards: the cover image (Thumbnail), else the file itself when it is an
     * image. Null shows the file-type icon instead.
     */
    public function cardImageUrl(): ?string
    {
        return $this->coverImageUrl()
            ?: ($this->fileTypeMeta()['tone'] === 'img' && ! $this->isPaidMaterial() ? $this->fileUrl() : null);
    }

    public function publicUrl(): string
    {
        return route('study-materials.show', $this->slug);
    }

    public function fileSizeLabel(): string
    {
        if (! $this->file_size) {
            return '—';
        }

        $bytes = (int) $this->file_size;
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1).' MB';
        }

        if ($bytes >= 1024) {
            return round($bytes / 1024, 1).' KB';
        }

        return $bytes.' B';
    }

    public function materialTypeLabel(): string
    {
        return match ($this->material_type) {
            'notes' => 'Notes',
            'question_papers' => 'Question Papers',
            'sample_papers' => 'Sample Papers',
            'worksheets' => 'Worksheets',
            'assignments' => 'Assignments',
            'reference_books' => 'Reference Books',
            'study_guides' => 'Study Guides',
            'videos' => 'Videos',
            default => ucfirst(str_replace('_', ' ', (string) $this->material_type)),
        };
    }

    /**
     * @return array{label: string, icon: string, tone: string}
     */
    public function fileTypeMeta(): array
    {
        $type = strtolower((string) $this->file_type);

        return match (true) {
            str_contains($type, 'pdf') => ['label' => 'PDF', 'icon' => 'fa-file-pdf', 'tone' => 'pdf'],
            str_contains($type, 'doc') => ['label' => 'DOC', 'icon' => 'fa-file-word', 'tone' => 'doc'],
            str_contains($type, 'ppt') => ['label' => 'PPT', 'icon' => 'fa-file-powerpoint', 'tone' => 'ppt'],
            str_contains($type, 'xls') => ['label' => 'XLS', 'icon' => 'fa-file-excel', 'tone' => 'xls'],
            str_contains($type, 'jpg'), str_contains($type, 'jpeg'), str_contains($type, 'png'), str_contains($type, 'webp'), str_contains($type, 'gif') => ['label' => 'IMG', 'icon' => 'fa-file-image', 'tone' => 'img'],
            default => ['label' => strtoupper($type ?: 'FILE'), 'icon' => 'fa-file-lines', 'tone' => 'file'],
        };
    }

    /**
     * @return list<array{index: int, title: string, page_label: string, page_start: int, page_end: int}>
     */
    public function contentPages(): array
    {
        $sections = collect($this->contents ?? [])->filter()->values();
        $totalPages = max((int) $this->pages, $sections->count(), 1);

        if ($sections->isEmpty()) {
            return [[
                'index' => 0,
                'title' => $this->topic_chapter ?: 'Full Document',
                'page_label' => $totalPages > 1 ? 'Page 1-'.$totalPages : 'Page 1',
                'page_start' => 1,
                'page_end' => $totalPages,
            ]];
        }

        $pagesPerSection = max(1, (int) floor($totalPages / $sections->count()));
        $pageStart = 1;

        return $sections->values()->map(function ($title, $index) use ($sections, $totalPages, $pagesPerSection, &$pageStart) {
            $isLast = $index === ($sections->count() - 1);
            $pageEnd = $isLast ? $totalPages : min($pageStart + $pagesPerSection - 1, $totalPages);
            $pageLabel = $pageStart === $pageEnd
                ? 'Page '.$pageStart
                : 'Page '.$pageStart.'-'.$pageEnd;

            $item = [
                'index' => $index,
                'title' => (string) $title,
                'page_label' => $pageLabel,
                'page_start' => $pageStart,
                'page_end' => $pageEnd,
            ];

            $pageStart = $pageEnd + 1;

            return $item;
        })->all();
    }

    /**
     * @return list<array{label: string, url: string|null}>
     */
    public function breadcrumbTrail(): array
    {
        $items = [
            ['label' => 'Home', 'url' => route('frontend.index')],
            ['label' => 'Study Materials Library', 'url' => route('study-materials.library')],
        ];

        if (filled($this->category)) {
            $items[] = [
                'label' => $this->category,
                'url' => route('study-materials.notes', ['category' => $this->category]),
            ];
        }

        if (filled($this->class_course)) {
            $items[] = [
                'label' => $this->class_course,
                'url' => route('study-materials.notes', ['class_course' => $this->class_course]),
            ];
        }

        if (filled($this->subject)) {
            $items[] = [
                'label' => $this->subject,
                'url' => route('study-materials.notes', ['subject' => $this->subject]),
            ];
        }

        $items[] = ['label' => $this->title, 'url' => null];

        return $items;
    }

    public function isPersonalNote(): bool
    {
        return $this->material_type === 'notes'
            && data_get($this->meta, 'visibility', 'public') === 'personal';
    }

    public function isPublicNote(): bool
    {
        return $this->material_type !== 'notes'
            || data_get($this->meta, 'visibility', 'public') === 'public';
    }

    public function isPaidMaterial(): bool
    {
        return ! $this->is_free && (float) ($this->price ?? 0) > 0;
    }

    /** The teacher who is paid for its sales (only teachers sell study material) */
    public function seller(): ?Educator
    {
        $educator = $this->educator;

        return $educator && (int) $educator->user_id === (int) $this->user_id ? $educator : null;
    }

    public function previewFileUrl(): ?string
    {
        return $this->isPaidMaterial() && filled($this->preview_file_path) ? asset($this->preview_file_path) : null;
    }

    public function previewIsPdf(): bool
    {
        return str_ends_with(strtolower((string) $this->preview_file_path), '.pdf');
    }

    /** Pages in the PDF preview (not for a sample file, whose pages aren't counted) */
    public function previewPageCount(): ?int
    {
        if ($this->preview_is_sample || ! $this->previewIsPdf() || ! $this->preview_total_pages) {
            return null;
        }

        return min($this->preview_pages ?: StudyMaterialPreview::DEFAULT_PAGES, $this->preview_total_pages - 1);
    }

    /** The beginning of a paid written note, as much as its teacher shows before buying */
    public function previewHtml(): ?string
    {
        if (! $this->isPaidMaterial() || ! $this->hasCustomWrittenContent()) {
            return null;
        }

        return HtmlExcerpt::percent((string) $this->customNoteHtml(), $this->preview_percent ?: StudyMaterialPreview::DEFAULT_PERCENT) ?: null;
    }

    /** "2 of 20 pages", "The first 20%" or "A sample", for the preview's notice; null without a preview */
    public function previewLabel(): ?string
    {
        if ($this->previewFileUrl()) {
            return match (true) {
                $this->preview_is_sample => 'A sample',
                $this->previewPageCount() !== null => $this->previewPageCount().' of '.$this->preview_total_pages.' pages',
                default => 'The first '.($this->preview_percent ?: StudyMaterialPreview::DEFAULT_PERCENT).'%',
            };
        }

        return $this->previewHtml() !== null ? 'The first '.($this->preview_percent ?: StudyMaterialPreview::DEFAULT_PERCENT).'%' : null;
    }

    /** @deprecated Use isPaidMaterial() */
    public function isPaidNote(): bool
    {
        return $this->isPaidMaterial();
    }

    public function formattedPrice(): string
    {
        return '₹'.number_format((float) ($this->price ?? 0), 2);
    }

    public function isOwnedBy(User|Employee|null $user): bool
    {
        // An employee owns what they uploaded (the record itself belongs to the admin team)
        if ($user instanceof Employee) {
            return $this->employee_id !== null && (int) $this->employee_id === (int) $user->id;
        }

        return $user && (int) $this->user_id === (int) $user->id;
    }

    public function ownerMaterialsUrl(): string
    {
        $owner = $this->relationLoaded('user') ? $this->user : $this->user()->first();

        if ($owner?->isAdmin()) {
            return route('admin.materials.index');
        }

        if ($owner?->isStudent()) {
            return route('child.materials.index');
        }

        if ($owner?->hasParentProfileEnabled()) {
            return route('parent.materials.index');
        }

        return route('educator.materials.index');
    }

    public function ownerShowUrl(): string
    {
        $owner = $this->relationLoaded('user') ? $this->user : $this->user()->first();

        if ($owner?->isAdmin()) {
            return route('admin.materials.show', $this);
        }

        if ($owner?->isStudent()) {
            return route('child.materials.show', $this);
        }

        if ($owner?->hasParentProfileEnabled()) {
            return route('parent.materials.show', $this);
        }

        return route('educator.materials.show', $this);
    }

    public function hasPurchasedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $this->purchases()
            ->where('user_id', $user->id)
            ->exists();
    }

    public function canAccessContent(?User $user): bool
    {
        if ($this->isPersonalNote()) {
            return $this->isOwnedBy($user);
        }

        if ($this->isOwnedBy($user)) {
            return true;
        }

        if ($this->isPaidMaterial()) {
            return $this->hasPurchasedBy($user);
        }

        return true;
    }

    /**
     * @return array{mode: string, submitted_at: ?\Illuminate\Support\Carbon, last_rejected_note: ?string}
     */
    public function resolvePaymentStateFor(?User $user): array
    {
        if (! $this->isPaidMaterial()) {
            return ['mode' => 'free', 'submitted_at' => null, 'last_rejected_note' => null];
        }

        if ($this->canAccessContent($user)) {
            return ['mode' => 'purchased', 'submitted_at' => null, 'last_rejected_note' => null];
        }

        if (! $user) {
            return ['mode' => 'login_required', 'submitted_at' => null, 'last_rejected_note' => null];
        }

        $pending = ListingPaymentSubmission::query()
            ->where('listing_type', ListingPaymentSubmission::TYPE_STUDY_MATERIAL)
            ->where('listing_id', $this->id)
            ->where('user_id', $user->id)
            ->where('status', ListingPaymentSubmission::STATUS_PENDING)
            ->latest('submitted_at')
            ->first();

        if ($pending) {
            return [
                'mode' => 'pending',
                'submitted_at' => $pending->submitted_at,
                'last_rejected_note' => null,
            ];
        }

        $rejected = ListingPaymentSubmission::query()
            ->where('listing_type', ListingPaymentSubmission::TYPE_STUDY_MATERIAL)
            ->where('listing_id', $this->id)
            ->where('user_id', $user->id)
            ->where('status', ListingPaymentSubmission::STATUS_REJECTED)
            ->latest('reviewed_at')
            ->first();

        return [
            'mode' => 'payment_required',
            'submitted_at' => null,
            'last_rejected_note' => $rejected?->admin_note,
        ];
    }

    public function isCustomNote(): bool
    {
        return $this->material_type === 'notes'
            && data_get($this->meta, 'content_mode') === 'custom';
    }

    public function isCustomSolvedPaper(): bool
    {
        return $this->material_type === 'sample_papers'
            && data_get($this->meta, 'content_mode') === 'custom';
    }

    public function isCustomWorksheet(): bool
    {
        return $this->material_type === 'worksheets'
            && data_get($this->meta, 'content_mode') === 'custom';
    }

    public function isCustomAssignment(): bool
    {
        return $this->material_type === 'assignments'
            && data_get($this->meta, 'content_mode') === 'custom';
    }

    public function hasCustomWrittenContent(): bool
    {
        return in_array($this->material_type, ['notes', 'sample_papers', 'worksheets', 'assignments'], true)
            && data_get($this->meta, 'content_mode') === 'custom'
            && filled($this->customNoteHtml());
    }

    public function customWrittenContentLabel(): string
    {
        return match ($this->material_type) {
            'sample_papers' => 'Written solved paper',
            'worksheets' => 'Written worksheet',
            'assignments' => 'Written assignment',
            default => 'Written note',
        };
    }

    public function customNoteHtml(): ?string
    {
        $html = data_get($this->meta, 'custom_note_html');

        return filled($html) ? RichText::clean((string) $html) : null;
    }

    public function isBoardQuestionPaper(): bool
    {
        return $this->material_type === 'question_papers'
            && filter_var(data_get($this->meta, 'is_board'), FILTER_VALIDATE_BOOLEAN);
    }

    public function isCustomBoardSolution(): bool
    {
        return $this->isBoardQuestionPaper()
            && data_get($this->meta, 'solution_mode') === 'custom'
            && filled($this->customSolutionHtml());
    }

    public function customSolutionHtml(): ?string
    {
        $html = data_get($this->meta, 'custom_solution_html');

        return filled($html) ? RichText::clean((string) $html) : null;
    }

    public function hasBoardSolution(): bool
    {
        if (! $this->isBoardQuestionPaper()) {
            return false;
        }

        return $this->isCustomBoardSolution()
            || filled(data_get($this->meta, 'solution_file_path'));
    }

    public function solutionFileUrl(): ?string
    {
        return $this->contentFileUrl('solution', $this->contentFilePath('solution'));
    }

    public function solutionFileName(): ?string
    {
        $name = data_get($this->meta, 'solution_file_name');

        return filled($name) ? (string) $name : null;
    }

    public function solutionFileType(): ?string
    {
        $type = data_get($this->meta, 'solution_file_type');

        return filled($type) ? strtolower((string) $type) : null;
    }

    public function solutionFileSizeLabel(): string
    {
        $bytes = (int) data_get($this->meta, 'solution_file_size', 0);

        if ($bytes >= 1048576) {
            return rtrim(rtrim(number_format($bytes / 1048576, 1), '0'), '.').' MB';
        }

        if ($bytes >= 1024) {
            return rtrim(rtrim(number_format($bytes / 1024, 1), '0'), '.').' KB';
        }

        return $bytes > 0 ? $bytes.' B' : '—';
    }

    public function canPreviewSolutionInline(): bool
    {
        if ($this->isCustomBoardSolution()) {
            return true;
        }

        $type = strtolower((string) $this->solutionFileType());

        return str_contains($type, 'pdf')
            || str_contains($type, 'jpg')
            || str_contains($type, 'jpeg')
            || str_contains($type, 'png')
            || str_contains($type, 'webp');
    }

    public function isCustomSolvedWorksheet(): bool
    {
        return $this->material_type === 'worksheets'
            && data_get($this->meta, 'solved_worksheet_mode') === 'custom'
            && filled($this->customSolvedWorksheetHtml());
    }

    public function customSolvedWorksheetHtml(): ?string
    {
        $html = data_get($this->meta, 'custom_solved_worksheet_html');

        return filled($html) ? RichText::clean((string) $html) : null;
    }

    public function hasSolvedWorksheet(): bool
    {
        if ($this->material_type !== 'worksheets') {
            return false;
        }

        return $this->isCustomSolvedWorksheet()
            || filled(data_get($this->meta, 'solved_worksheet_file_path'));
    }

    public function solvedWorksheetFileUrl(): ?string
    {
        return $this->contentFileUrl('solved-worksheet', $this->contentFilePath('solved-worksheet'));
    }

    public function solvedWorksheetFileName(): ?string
    {
        $name = data_get($this->meta, 'solved_worksheet_file_name');

        return filled($name) ? (string) $name : null;
    }

    public function solvedWorksheetFileType(): ?string
    {
        $type = data_get($this->meta, 'solved_worksheet_file_type');

        return filled($type) ? strtolower((string) $type) : null;
    }

    public function solvedWorksheetFileSizeLabel(): string
    {
        $bytes = (int) data_get($this->meta, 'solved_worksheet_file_size', 0);

        if ($bytes >= 1048576) {
            return rtrim(rtrim(number_format($bytes / 1048576, 1), '0'), '.').' MB';
        }

        if ($bytes >= 1024) {
            return rtrim(rtrim(number_format($bytes / 1024, 1), '0'), '.').' KB';
        }

        return $bytes > 0 ? $bytes.' B' : '—';
    }

    public function canPreviewSolvedWorksheetInline(): bool
    {
        if ($this->isCustomSolvedWorksheet()) {
            return true;
        }

        $type = strtolower((string) $this->solvedWorksheetFileType());

        return str_contains($type, 'pdf')
            || str_contains($type, 'jpg')
            || str_contains($type, 'jpeg')
            || str_contains($type, 'png')
            || str_contains($type, 'webp');
    }

    public function canPreviewInline(): bool
    {
        if ($this->hasCustomWrittenContent()) {
            return true;
        }

        $type = strtolower((string) $this->file_type);

        return str_contains($type, 'pdf')
            || str_contains($type, 'jpg')
            || str_contains($type, 'jpeg')
            || str_contains($type, 'png')
            || str_contains($type, 'webp');
    }

    public static function formatCompactCount(int|float|null $value, bool $millionPlus = false): string
    {
        $value = (int) ($value ?? 0);

        if ($value >= 1000000) {
            $formatted = rtrim(rtrim(number_format($value / 1000000, 1), '0'), '.').'M';

            return $millionPlus ? $formatted.'+' : $formatted;
        }

        if ($value >= 1000) {
            return rtrim(rtrim(number_format($value / 1000, 1), '0'), '.').'K';
        }

        return (string) $value;
    }

    public static function fileTypeGroup(?string $fileType): string
    {
        $type = strtolower((string) $fileType);

        return match (true) {
            str_contains($type, 'pdf') => 'pdf',
            str_contains($type, 'doc') => 'doc',
            str_contains($type, 'ppt') => 'ppt',
            str_contains($type, 'xls') => 'xls',
            str_contains($type, 'jpg'), str_contains($type, 'jpeg'), str_contains($type, 'png'), str_contains($type, 'webp'), str_contains($type, 'gif') => 'image',
            default => 'other',
        };
    }

    /**
     * @return array{label: string, icon: string, tone: string}
     */
    public static function materialTypeMeta(?string $materialType): array
    {
        return match ($materialType) {
            'notes' => ['label' => 'Notes', 'icon' => 'fa-note-sticky', 'tone' => 'notes'],
            'question_papers' => ['label' => 'Question Papers', 'icon' => 'fa-file-circle-question', 'tone' => 'question'],
            'sample_papers' => ['label' => 'Sample Papers', 'icon' => 'fa-file-lines', 'tone' => 'sample'],
            'worksheets' => ['label' => 'Worksheets', 'icon' => 'fa-file-pen', 'tone' => 'worksheet'],
            'assignments' => ['label' => 'Assignments', 'icon' => 'fa-clipboard-list', 'tone' => 'assignment'],
            'reference_books' => ['label' => 'Reference Books', 'icon' => 'fa-book', 'tone' => 'reference'],
            'study_guides' => ['label' => 'Study Guides', 'icon' => 'fa-book-open-reader', 'tone' => 'guide'],
            'videos' => ['label' => 'Videos', 'icon' => 'fa-circle-play', 'tone' => 'video'],
            default => ['label' => ucfirst(str_replace('_', ' ', (string) $materialType ?: 'Other')), 'icon' => 'fa-folder-open', 'tone' => 'other'],
        };
    }

    public function recalculateRating(): void
    {
        $stats = StudyMaterialReview::query()
            ->where('study_material_id', $this->id)
            ->selectRaw('COUNT(*) as total, COALESCE(AVG(rating), 0) as avg_rating')
            ->first();

        // (a visitor's review isn't an edit of the material: its "Updated" time stays as it was)
        static::withoutTimestamps(fn () => $this->forceFill([
            'reviews_count' => (int) ($stats->total ?? 0),
            'average_rating' => round((float) ($stats->avg_rating ?? 0), 2),
        ])->save());
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }

    /**
     * Published materials, and also the ones this user bought while an edit of them waits for approval
     * again (buyers keep what they paid for).
     */
    public function scopeOpenTo(Builder $query, ?User $user): Builder
    {
        return $query->where(function (Builder $open) use ($user): void {
            $open->where('status', 'approved');
            if ($user) {
                $open->orWhere(fn (Builder $waiting) => $waiting
                    ->where('status', 'pending')
                    ->whereHas('purchases', fn (Builder $purchase) => $purchase->where('user_id', $user->id)));
            }
        });
    }

    /** Question papers of a board exam (the upload form's default: is_board on, or not recorded) */
    public function scopeBoardPapers(Builder $query): Builder
    {
        return $query->where('material_type', 'question_papers')
            ->where(fn (Builder $board) => $board->whereNull('meta->is_board')->orWhere('meta->is_board', true));
    }

    /** Question papers of a school's own exams (not a board's) */
    public function scopeSchoolPapers(Builder $query): Builder
    {
        return $query->where('material_type', 'question_papers')
            ->where('meta->is_board', false)
            ->where('meta->institution_type', 'school');
    }

    public function scopePubliclyListed(Builder $query): Builder
    {
        return $query->where(function (Builder $builder): void {
            $builder->where('material_type', '!=', 'notes')
                ->orWhere(function (Builder $notes): void {
                    $notes->where('material_type', 'notes')
                        ->where(function (Builder $visibility): void {
                            $visibility->whereNull('meta->visibility')
                                ->orWhere('meta->visibility', 'public');
                        });
                });
        });
    }

    public function scopeNotes(Builder $query): Builder
    {
        return $query->where('material_type', 'notes');
    }

    public function scopeQuestionPapers(Builder $query): Builder
    {
        return $query->where('material_type', 'question_papers');
    }

    public function scopeCourses(Builder $query): Builder
    {
        return $query->whereIn('material_type', self::COURSE_MATERIAL_TYPES);
    }

    /**
     * The title for search engines. Different papers are often uploaded under one title ("... | ModelPaper |
     * Class 10 | 2022"): those are numbered in the order they were added.
     */
    public function seoTitle(): string
    {
        $sameTitle = static::query()->approved()->publiclyListed()->where('title', $this->title)->orderBy('id')->limit(100)->pluck('id');
        $position = $sameTitle->search($this->id);

        return $this->title.($sameTitle->count() > 1 && $position !== false ? ' | '.($this->material_type === 'question_papers' ? 'Paper ' : 'No. ').($position + 1) : '');
    }

    public static function generateUniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'study-material';
        $slug = $base;
        $i = 1;

        while (static::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i;
            $i++;
        }

        return $slug;
    }
}

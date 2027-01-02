<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\ListingPaymentSubmission;
use App\Models\StudyMaterial;
use App\Models\StudyMaterialPurchase;
use App\Models\StudyMaterialReview;
use App\Services\PortalNotificationService;
use App\Support\StudyMaterialDownloadWatermark;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StudyMaterialLibraryController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        return redirect()->route('study-materials.notes', $request->query());
    }

    public function notes(Request $request): View|JsonResponse
    {
        $data = $this->buildNotesPageData($request);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok' => true,
                'results_html' => view('frontend.study-materials.partials.notes-results', $data)->render(),
                'category_tabs_html' => view('frontend.study-materials.partials.category-tabs', $data)->render(),
                'url' => route('study-materials.notes', $request->query()),
            ]);
        }

        return view('frontend.study-materials.notes', $data);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildNotesPageData(Request $request): array
    {
        $base = StudyMaterial::query()->approved()->publiclyListed()->with([
            'educator:id,display_name,slug,profile_photo,is_verified,type,professional_headline',
        ]);

        $filters = $this->filtersFromRequest($request);
        $filtered = (clone $base);
        $this->applyFilters($filtered, $filters);
        $this->applySort($filtered, $request->string('sort')->toString() ?: 'recent');

        if (auth()->check()) {
            $filtered->withExists([
                'bookmarkedBy as is_bookmarked' => fn ($query) => $query->where('user_id', auth()->id()),
            ]);
        }

        $stats = [
            'total' => (clone $base)->count(),
            'subjects' => (int) StudyMaterial::query()->approved()->publiclyListed()->whereNotNull('subject')->where('subject', '!=', '')->distinct()->count('subject'),
            'downloads' => (int) (clone $base)->sum('downloads_count'),
            'contributors' => (int) StudyMaterial::query()->approved()->publiclyListed()->distinct()->count('educator_id'),
            'schools' => (int) StudyMaterial::query()->approved()->publiclyListed()->whereNotNull('school_name')->distinct()->count('school_name'),
            'cities' => (int) StudyMaterial::query()->approved()->publiclyListed()->whereNotNull('city')->distinct()->count('city'),
        ];

        $categories = StudyMaterial::query()
            ->approved()
            ->publiclyListed()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->select('category', DB::raw('COUNT(*) as total'))
            ->groupBy('category')
            ->orderByDesc('total')
            ->limit(12)
            ->get();

        $materialTypes = StudyMaterial::query()
            ->approved()
            ->publiclyListed()
            ->select('material_type', DB::raw('COUNT(*) as total'))
            ->groupBy('material_type')
            ->orderByDesc('total')
            ->get();

        $fileTypes = StudyMaterial::query()
            ->approved()
            ->publiclyListed()
            ->whereNotNull('file_type')
            ->where('file_type', '!=', '')
            ->select('file_type', DB::raw('COUNT(*) as total'))
            ->groupBy('file_type')
            ->orderByDesc('total')
            ->get();

        $popularSubjects = StudyMaterial::query()
            ->approved()
            ->publiclyListed()
            ->whereNotNull('subject')
            ->where('subject', '!=', '')
            ->select('subject', DB::raw('COUNT(*) as total'))
            ->groupBy('subject')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        $topContributors = StudyMaterial::query()
            ->approved()
            ->publiclyListed()
            ->select(
                'educator_id',
                DB::raw('COUNT(*) as materials_count'),
                DB::raw('SUM(downloads_count) as downloads_sum'),
                DB::raw('SUM(views_count) as views_sum')
            )
            ->groupBy('educator_id')
            ->orderByDesc('materials_count')
            ->limit(5)
            ->with('educator:id,display_name,slug,profile_photo,is_verified,type,professional_headline')
            ->get();

        $viewParam = $request->string('view')->toString();
        $viewMode = $viewParam === 'list' ? 'list' : 'grid';
        $sort = $request->string('sort')->toString() ?: 'recent';
        $materials = $filtered->paginate(12)->withQueryString();

        $categoryTabs = collect([
            ['label' => 'All Notes', 'value' => null],
            ['label' => 'School Education', 'value' => 'School Education'],
            ['label' => 'Engineering', 'value' => 'Engineering'],
            ['label' => 'Medical', 'value' => 'Medical'],
            ['label' => 'Commerce', 'value' => 'Commerce'],
            ['label' => 'Arts & Humanities', 'value' => 'Arts & Humanities'],
            ['label' => 'Competitive Exams', 'value' => 'Competitive Exams'],
            ['label' => 'Skill Development', 'value' => 'Skill Development'],
        ]);

        foreach ($categories as $category) {
            if ($categoryTabs->contains(fn ($tab) => $tab['value'] === $category->category)) {
                continue;
            }

            $categoryTabs->push([
                'label' => $category->category,
                'value' => $category->category,
            ]);
        }

        return array_merge(compact(
            'materials',
            'stats',
            'categories',
            'materialTypes',
            'fileTypes',
            'popularSubjects',
            'topContributors',
            'filters',
            'viewMode',
            'sort',
            'categoryTabs'
        ), [
            'classOptions' => $this->distinctFilterOptions('class_course'),
            'boardOptions' => $this->distinctFilterOptions('board_university'),
            'subjectOptions' => $this->distinctFilterOptions('subject'),
            'topicOptions' => $this->distinctFilterOptions('topic_chapter'),
            'schoolOptions' => $this->countedFilterOptions('school_name'),
            'cityOptions' => $this->countedFilterOptions('city'),
            'queryWithoutPage' => $request->except('page'),
        ]);
    }

    public function show(string $slug): View
    {
        $material = StudyMaterial::query()
            ->openTo(auth()->user())
            ->where('slug', $slug)
            ->with([
                'educator:id,display_name,slug,profile_photo,is_verified,type,professional_headline,city',
                'reviews' => fn ($q) => $q->with('user:id,name,profile_image')->latest()->limit(20),
            ])
            ->firstOrFail();

        if ($material->isPersonalNote() && ! $material->isOwnedBy(auth()->user())) {
            abort(404);
        }

        // (a view is counted and its time kept as "Last viewed"; it isn't an edit, so "Updated" stays)
        StudyMaterial::withoutTimestamps(fn () => $material->increment('views_count', 1, ['last_viewed_at' => now()]));

        $canAccessContent = $material->canAccessContent(auth()->user());
        $paymentState = $this->resolvePaymentState($material);

        $related = StudyMaterial::query()
            ->approved()
            ->publiclyListed()
            ->where('id', '!=', $material->id)
            ->where(function ($q) use ($material) {
                $q->where('subject', $material->subject)
                    ->orWhere('category', $material->category)
                    ->orWhere('material_type', $material->material_type);
            })
            ->with('educator:id,display_name,slug')
            ->latest()
            ->limit(6)
            ->get();

        $isBookmarked = auth()->check()
            && $material->bookmarkedBy()->where('user_id', auth()->id())->exists();

        $authUser = auth()->user();
        $userReview = $authUser
            ? StudyMaterialReview::query()
                ->where('study_material_id', $material->id)
                ->where('user_id', $authUser->id)
                ->first()
            : null;
        $canWriteReview = $authUser?->canWriteEducatorReview($material->educator) ?? false;

        return view('frontend.study-materials.show', compact('material', 'related', 'isBookmarked', 'userReview', 'canWriteReview', 'canAccessContent', 'paymentState'));
    }

    public function download(string $slug): BinaryFileResponse|RedirectResponse
    {
        $material = StudyMaterial::query()->openTo(auth()->user())->where('slug', $slug)->firstOrFail();

        if ($material->isPersonalNote() && ! $material->isOwnedBy(auth()->user())) {
            abort(403);
        }

        abort_unless($material->canAccessContent(auth()->user()), 403, 'Please buy this study material to download it.');

        abort_unless(filled($material->file_path) && is_file(public_path($material->file_path)), 404);

        StudyMaterial::withoutTimestamps(fn () => $material->increment('downloads_count'));

        return $this->watermarkedFileDownload(
            public_path($material->file_path),
            $material->file_name ?: basename($material->file_path)
        );
    }

    public function downloadSolution(string $slug): BinaryFileResponse|RedirectResponse
    {
        $material = StudyMaterial::query()->openTo(auth()->user())->where('slug', $slug)->firstOrFail();

        abort_unless($material->canAccessContent(auth()->user()), 403);
        abort_unless($material->hasBoardSolution(), 404);

        $solutionPath = data_get($material->meta, 'solution_file_path');
        abort_unless(filled($solutionPath) && is_file(public_path($solutionPath)), 404);

        return $this->watermarkedFileDownload(
            public_path($solutionPath),
            $material->solutionFileName() ?: basename($solutionPath)
        );
    }

    public function downloadSolvedWorksheet(string $slug): BinaryFileResponse|RedirectResponse
    {
        $material = StudyMaterial::query()->openTo(auth()->user())->where('slug', $slug)->firstOrFail();

        abort_unless($material->canAccessContent(auth()->user()), 403);
        abort_unless($material->hasSolvedWorksheet(), 404);

        $filePath = data_get($material->meta, 'solved_worksheet_file_path');
        abort_unless(filled($filePath) && is_file(public_path($filePath)), 404);

        return $this->watermarkedFileDownload(
            public_path($filePath),
            $material->solvedWorksheetFileName() ?: basename($filePath)
        );
    }

    /**
     * A paid material's file shown in the page (StudyMaterial::fileUrl): for people who bought it, its
     * owner, and the admin team, who review it.
     */
    public function file(string $slug, string $which): BinaryFileResponse
    {
        $material = StudyMaterial::query()->where('slug', $slug)->firstOrFail();
        $user = Auth::guard('web')->user();
        $employee = Auth::guard('employee')->user();

        $allowed = $user?->isAdmin()
            || $material->isOwnedBy($user)
            || $material->isOwnedBy($employee)
            || $employee?->canModule('study_materials', 'read')
            || (in_array($material->status, ['approved', 'pending'], true) && $material->hasPurchasedBy($user));
        abort_unless($allowed, 403);

        $path = $material->contentFilePath($which);
        abort_unless(filled($path) && is_file(public_path($path)), 404);

        return response()->file(public_path($path), [
            'Cache-Control' => 'private, no-store',
            'X-Robots-Tag' => 'noindex',
        ]);
    }

    /** The study materials this user bought, and their payments still waiting for the admin */
    public function purchases(): View
    {
        $user = auth()->user();

        return view('frontend.study-materials.purchases', [
            'purchases' => StudyMaterialPurchase::query()
                ->where('user_id', $user->id)
                ->with(['studyMaterial.educator:id,display_name,slug', 'paymentSubmission'])
                ->latest('granted_at')
                ->paginate(20),
            'pending' => ListingPaymentSubmission::query()
                ->where('user_id', $user->id)
                ->where('listing_type', ListingPaymentSubmission::TYPE_STUDY_MATERIAL)
                ->where('status', ListingPaymentSubmission::STATUS_PENDING)
                ->latest('submitted_at')
                ->get(),
        ]);
    }

    private function watermarkedFileDownload(string $absolutePath, string $downloadName): BinaryFileResponse
    {
        $prepared = StudyMaterialDownloadWatermark::prepare($absolutePath);
        $response = response()->download($prepared['path'], $downloadName);

        if ($prepared['temporary']) {
            $response->deleteFileAfterSend(true);
        }

        return $response;
    }

    public function bookmark(Request $request, string $slug): RedirectResponse|JsonResponse
    {
        $material = StudyMaterial::query()->approved()->where('slug', $slug)->firstOrFail();
        $userId = auth()->id();

        $exists = $material->bookmarkedBy()->where('user_id', $userId)->exists();
        if ($exists) {
            $material->bookmarkedBy()->detach($userId);
            StudyMaterial::withoutTimestamps(fn () => $material->decrement('saves_count'));
            $bookmarked = false;
            $message = 'Removed from saved.';
        } else {
            $material->bookmarkedBy()->attach($userId);
            StudyMaterial::withoutTimestamps(fn () => $material->increment('saves_count'));
            $bookmarked = true;
            $message = 'Saved successfully.';
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'saved' => $bookmarked,
                'bookmarked' => $bookmarked,
                'saves_count' => (int) $material->fresh()->saves_count,
            ]);
        }

        return back()->with('status', $message);
    }

    public function review(Request $request, string $slug): RedirectResponse|JsonResponse
    {
        $material = StudyMaterial::query()
            ->approved()
            ->with(['educator.user', 'user'])
            ->where('slug', $slug)
            ->firstOrFail();

        $user = auth()->user();
        abort_unless($user && $user->canWriteEducatorReview($material->educator), 403, 'Only parent and student accounts can leave reviews. Child profiles cannot submit reviews.');

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'review' => ['nullable', 'string', 'max:2000'],
        ]);

        $wasExisting = StudyMaterialReview::query()
            ->where('study_material_id', $material->id)
            ->where('user_id', auth()->id())
            ->exists();

        $review = StudyMaterialReview::updateOrCreate(
            [
                'study_material_id' => $material->id,
                'user_id' => auth()->id(),
            ],
            [
                'rating' => $validated['rating'],
                'review' => $validated['review'] ?? null,
            ]
        );

        $review->load('user:id,name,profile_image');
        $material->recalculateRating();
        $material->refresh();
        $material->educator?->recalculateRating();

        $owner = $material->educator?->user ?: $material->user;
        if ($owner && (int) $owner->id !== (int) auth()->id() && ! $wasExisting) {
            $reviewerName = auth()->user()?->name ?: 'Someone';
            PortalNotificationService::notifyUser(
                $owner,
                'New review on your study material',
                $reviewerName.' left a '.$validated['rating'].'-star review on "'.$material->title.'".',
                $material->ownerShowUrl(),
                'engagement'
            );
        }

        $message = $wasExisting ? 'Review updated.' : 'Review submitted.';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'average_rating' => number_format((float) $material->average_rating, 1),
                'reviews_count' => (int) $material->reviews_count,
                'review_html' => view('frontend.study-materials.partials.review-item', [
                    'review' => $review,
                ])->render(),
                'review_id' => $review->id,
            ]);
        }

        return back()->with('status', $message);
    }

    /**
     * @return array<string, string|null>
     */
    private function filtersFromRequest(Request $request): array
    {
        return [
            'q' => $request->string('q')->toString() ?: null,
            'category' => $request->string('category')->toString() ?: null,
            'material_type' => $request->string('material_type')->toString() ?: null,
            'material_types' => array_values(array_filter((array) $request->input('material_types', []))),
            'file_types' => array_values(array_filter((array) $request->input('file_types', []))),
            'subject' => $request->string('subject')->toString() ?: null,
            'class_course' => $request->string('class_course')->toString() ?: null,
            'board_university' => $request->string('board_university')->toString() ?: null,
            'topic_chapter' => $request->string('topic_chapter')->toString() ?: null,
            'school' => $request->string('school')->toString() ?: null,
            // (question papers: a board's, or a school's own exams)
            'paper_source' => in_array($request->string('paper_source')->toString(), ['board', 'school'], true) ? $request->string('paper_source')->toString() : null,
            'city' => $request->string('city')->toString() ?: null,
            'language' => $request->string('language')->toString() ?: null,
            'difficulty' => $request->string('difficulty')->toString() ?: null,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyFilters($query, array $filters): void
    {
        if ($filters['q']) {
            $q = '%'.$filters['q'].'%';
            $query->where(function ($builder) use ($q) {
                $builder->where('title', 'like', $q)
                    ->orWhere('description', 'like', $q)
                    ->orWhere('subject', 'like', $q)
                    ->orWhere('topic_chapter', 'like', $q);
            });
        }

        foreach (['category', 'material_type', 'subject', 'class_course', 'board_university', 'topic_chapter', 'language', 'difficulty'] as $field) {
            if (! empty($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        if (! empty($filters['school'])) {
            $query->where('school_name', $filters['school']);
        }

        if (($filters['paper_source'] ?? null) === 'board') {
            $query->boardPapers();
        } elseif (($filters['paper_source'] ?? null) === 'school') {
            $query->schoolPapers();
        }

        if (! empty($filters['city'])) {
            $query->where('city', $filters['city']);
        }

        if (! empty($filters['material_types'])) {
            $query->whereIn('material_type', $filters['material_types']);
        }

        if (! empty($filters['file_types'])) {
            $query->where(function ($builder) use ($filters) {
                foreach ($filters['file_types'] as $group) {
                    $builder->orWhere(function ($sub) use ($group) {
                        match ($group) {
                            'pdf' => $sub->where('file_type', 'like', '%pdf%'),
                            'doc' => $sub->where('file_type', 'like', '%doc%'),
                            'ppt' => $sub->where('file_type', 'like', '%ppt%'),
                            'xls' => $sub->where('file_type', 'like', '%xls%'),
                            'image' => $sub->where(function ($imageQuery) {
                                $imageQuery->where('file_type', 'like', '%jpg%')
                                    ->orWhere('file_type', 'like', '%jpeg%')
                                    ->orWhere('file_type', 'like', '%png%')
                                    ->orWhere('file_type', 'like', '%webp%')
                                    ->orWhere('file_type', 'like', '%gif%');
                            }),
                            default => $sub->where('file_type', $group),
                        };
                    });
                }
            });
        }
    }

    private function applySort($query, string $sort): void
    {
        match ($sort) {
            'downloads' => $query->orderByDesc('downloads_count')->orderByDesc('id'),
            'rating' => $query->orderByDesc('average_rating')->orderByDesc('reviews_count')->orderByDesc('id'),
            'title' => $query->orderBy('title')->orderByDesc('id'),
            default => $query->latest()->orderByDesc('id'),
        };
    }

    /**
     * Values of a column with how many materials have each, most first: [value => count].
     */
    private function countedFilterOptions(string $column): \Illuminate\Support\Collection
    {
        return StudyMaterial::query()
            ->approved()
            ->publiclyListed()
            ->whereNotNull($column)
            ->where($column, '!=', '')
            ->select($column, DB::raw('COUNT(*) as total'))
            ->groupBy($column)
            ->orderByDesc('total')
            ->orderBy($column)
            ->pluck('total', $column);
    }

    private function distinctFilterOptions(string $column): \Illuminate\Support\Collection
    {
        return StudyMaterial::query()
            ->approved()
            ->publiclyListed()
            ->whereNotNull($column)
            ->where($column, '!=', '')
            ->distinct()
            ->orderBy($column)
            ->pluck($column);
    }

    /**
     * @return array{mode: string, submitted_at: ?\Illuminate\Support\Carbon, last_rejected_note: ?string}
     */
    private function resolvePaymentState(StudyMaterial $material): array
    {
        return $material->resolvePaymentStateFor(auth()->user());
    }
}

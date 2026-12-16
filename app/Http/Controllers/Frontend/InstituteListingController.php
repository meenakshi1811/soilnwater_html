<?php

namespace App\Http\Controllers\Frontend;

use App\Support\SchoolInstituteHelper;
use App\Http\Controllers\Controller;
use App\Models\Institute;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class InstituteListingController extends Controller
{
    /** The "owner role" of the page listing every educational institution (schools, colleges and institutes) */
    public const ALL = 'all';

    /** /educational-institutions: every approved school, college and institute together */
    public function allIndex(Request $request): View|JsonResponse
    {
        return $this->index($request, self::ALL);
    }

    public function schoolIndex(Request $request): View|JsonResponse
    {
        return $this->index($request, 'school');
    }

    public function schoolListings(Request $request): RedirectResponse
    {
        return $this->listings($request, 'school');
    }

    public function instituteIndex(Request $request): View|JsonResponse
    {
        return $this->index($request, 'institute');
    }

    public function instituteListings(Request $request): RedirectResponse
    {
        return $this->listings($request, 'institute');
    }

    public function collegeIndex(Request $request): View|JsonResponse
    {
        return $this->index($request, 'college');
    }

    public function collegeListings(Request $request): RedirectResponse
    {
        return $this->listings($request, 'college');
    }

    /** The listing page (/schools, /colleges, /institutes): every approved one, with the filters */
    public function index(Request $request, string $ownerRole = 'school'): View|JsonResponse
    {
        $listingData = $this->listingPageData($request, 24, $ownerRole);

        if ($request->ajax() || $request->wantsJson()) {
            return $this->listingJsonResponse($listingData);
        }

        return view('frontend.institutes.listings', $this->listingViewData($listingData, $ownerRole));
    }

    /** The old "all listings" address (/schools/listings, …): now the listing page itself */
    public function listings(Request $request, string $ownerRole = 'school'): RedirectResponse
    {
        return redirect()->route(SchoolInstituteHelper::listingContext($ownerRole).'.index', $request->query(), 301);
    }

    /**
     * @param  array<string, mixed>  $listingData
     * @return array<string, mixed>
     */
    private function listingViewData(array $listingData, string $ownerRole): array
    {
        return array_merge($listingData, [
            'ownerRole' => $ownerRole,
            'listingContext' => $ownerRole === self::ALL ? 'institutions' : SchoolInstituteHelper::listingContext($ownerRole),
            'instituteStats' => $this->listingStats($ownerRole),
        ]);
    }

    /**
     * @return array{
     *     institutes: \Illuminate\Contracts\Pagination\LengthAwarePaginator,
     *     cities: Collection<int, string>,
     *     types: Collection<int, string>,
     *     boards: Collection<int, string>,
     *     hasLocation: bool
     * }
     */
    private function listingPageData(Request $request, int $perPage, string $ownerRole = 'school'): array
    {
        $lat = $request->filled('lat') ? (float) $request->input('lat') : session('frontend_lat');
        $lng = $request->filled('lng') ? (float) $request->input('lng') : session('frontend_lng');
        $hasLocation = is_numeric($lat) && is_numeric($lng);

        $institutes = $this->baseQuery(
            $request,
            $hasLocation ? (float) $lat : null,
            $hasLocation ? (float) $lng : null,
            $ownerRole
        )
            ->paginate($perPage)
            ->appends($request->query());

        return [
            'institutes' => $institutes,
            'cities' => $this->availableCities($ownerRole),
            'types' => $this->availableTypes($ownerRole),
            'boards' => $this->availableBoards($ownerRole),
            'hasLocation' => $hasLocation,
        ];
    }

    /**
     * @param  array{institutes: \Illuminate\Contracts\Pagination\LengthAwarePaginator, hasLocation: bool}  $listingData
     */
    private function listingJsonResponse(array $listingData): JsonResponse
    {
        return response()->json([
            'html' => view('frontend.institutes.partials.cards', [
                'institutes' => $listingData['institutes'],
                'hasLocation' => $listingData['hasLocation'],
            ])->render(),
            'next_page_url' => $listingData['institutes']->nextPageUrl(),
            'loaded_to' => $listingData['institutes']->lastItem() ?? 0,
            'total' => $listingData['institutes']->total(),
        ]);
    }

    private function baseQuery(Request $request, ?float $lat = null, ?float $lng = null, string $ownerRole = 'school'): Builder
    {
        $search = trim((string) $request->input('search', $request->input('q', '')));
        $city = trim((string) $request->input('city', ''));
        $type = trim((string) $request->input('type', ''));
        $board = trim((string) $request->input('board', ''));
        $radius = $request->filled('radius') ? (float) $request->input('radius') : null;
        $sort = (string) $request->input('sort', 'recent');
        // ("board" filter: the university for colleges and institutes, the board for schools)
        $affiliationColumn = $this->affiliationColumn($ownerRole);

        $query = $this->approvedFor($ownerRole)
            ->with(['user:id,name,profile_image,role']);

        // With the visitor's location (picked in the header, or the logged-in user's): each school's
        // distance — none (null) for a school without a map pin, which still shows; only a "within"
        // distance filter needs one
        if ($lat !== null && $lng !== null) {
            $distanceSql = '(6371 * acos(cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude))))';
            $query->select('institutes.*')
                ->selectRaw($distanceSql.' as distance_km', [$lat, $lng, $lat]);

            if ($radius !== null && $radius > 0) {
                $query->whereRaw($distanceSql.' <= ?', [$lat, $lng, $lat, $radius]);
            }
        }

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('institution_name', 'like', '%'.$search.'%')
                    ->orWhere('display_name', 'like', '%'.$search.'%')
                    ->orWhere('tagline', 'like', '%'.$search.'%')
                    ->orWhere('board_affiliation', 'like', '%'.$search.'%')
                    ->orWhere('university_affiliation', 'like', '%'.$search.'%')
                    ->orWhere('city', 'like', '%'.$search.'%');
            });
        }

        if ($city !== '') {
            $query->where('city', 'like', '%'.$city.'%');
        }

        if ($type !== '') {
            $query->where('institution_type', $type);
        }

        if ($board !== '') {
            if ($ownerRole === self::ALL) {
                // (every kind: a school's board or a college's / institute's university)
                $query->where(fn (Builder $q) => $q->where('board_affiliation', 'like', '%'.$board.'%')
                    ->orWhere('university_affiliation', 'like', '%'.$board.'%'));
            } else {
                $query->where($affiliationColumn, 'like', '%'.$board.'%');
            }
        }

        return match ($sort) {
            'name' => $query->orderBy('institution_name'),
            // (nearest first; those without a map pin after them)
            'distance' => ($lat !== null && $lng !== null)
                ? $query->orderByRaw('distance_km is null')->orderBy('distance_km')->latest('approved_at')
                : $query->latest('approved_at'),
            default => $query->latest('approved_at'),
        };
    }

    /**
     * @return array{total: int, cities: int}
     */
    private function listingStats(string $ownerRole = 'school'): array
    {
        $approved = $this->approvedFor($ownerRole);

        return [
            'total' => (clone $approved)->count(),
            'cities' => $this->availableCities()->count(),
        ];
    }

    /**
     * @return Collection<int, string>
     */
    private function availableCities(string $ownerRole = 'school'): Collection
    {
        return $this->approvedFor($ownerRole)
            ->whereNotNull('city')
            ->where('city', '!=', '')
            ->distinct()
            ->orderBy('city')
            ->pluck('city')
            ->filter()
            ->values();
    }

    /**
     * @return Collection<int, string>
     */
    private function availableTypes(string $ownerRole = 'school'): Collection
    {
        return $this->approvedFor($ownerRole)
            ->whereNotNull('institution_type')
            ->where('institution_type', '!=', '')
            ->distinct()
            ->orderBy('institution_type')
            ->pluck('institution_type')
            ->filter()
            ->values();
    }

    /**
     * @return Collection<int, string>
     */
    private function availableBoards(string $ownerRole = 'school'): Collection
    {
        if ($ownerRole === self::ALL) {
            // (every kind: the schools' boards and the colleges' / institutes' universities)
            return $this->availableBoards('school')
                ->merge($this->availableBoards('college'))
                ->merge($this->availableBoards('institute'))
                ->unique(fn (string $board) => mb_strtolower($board))
                ->sort(SORT_NATURAL | SORT_FLAG_CASE)
                ->values();
        }

        $column = $this->affiliationColumn($ownerRole);

        return $this->approvedFor($ownerRole)
            ->whereNotNull($column)
            ->where($column, '!=', '')
            ->distinct()
            ->orderBy($column)
            ->pluck($column)
            ->filter()
            ->values();
    }

    /** The approved listings of a kind (school, college or institute), or of every educational kind (ALL) */
    private function approvedFor(string $ownerRole): Builder
    {
        $query = Institute::query()->approved();

        return $ownerRole === self::ALL
            ? $query->educational()
            : $query->forOwnerRole($ownerRole);
    }

    /** Colleges and institutes are filtered by university, schools by board */
    private function affiliationColumn(string $ownerRole): string
    {
        return Institute::roleUsesUniversity($ownerRole) ? 'university_affiliation' : 'board_affiliation';
    }
}

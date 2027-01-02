<?php

namespace App\Http\Controllers\Educator;

use App\Http\Controllers\Controller;
use App\Models\ListingPaymentSubmission;
use App\Models\TeacherEarning;
use App\Services\TeacherPayoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** The teacher's study material sales, month by month, and what was paid out for them */
class EducatorEarningsController extends Controller
{
    public function index(Request $request): View
    {
        $educator = $request->user()->educator;
        abort_unless($educator, 403);

        $months = $educator->earnings()->orderByDesc('earned_at')->pluck('earned_at')
            ->map(fn (Carbon $time) => $time->format('Y-m'))
            ->unique()
            ->take(24)
            ->map(function (string $month) use ($educator): array {
                $start = Carbon::createFromFormat('!Y-m', $month);

                return ['month' => $start] + (TeacherPayoutService::monthSummary($start, $educator->id)->first() ?? []);
            });

        return view('backend.educator.earnings.index', [
            'educator' => $educator,
            'bankAccount' => $educator->bankAccount,
            'commission' => TeacherPayoutService::commissionPercent(),
            'months' => $months,
            'totals' => [
                'sales' => (float) $educator->earnings()->sum('gross_amount'),
                'due' => (float) $educator->earnings()->unpaid()->sum('net_amount'),
                'paid' => (float) $educator->payouts()->paid()->sum('amount'),
            ],
            'waiting' => ListingPaymentSubmission::query()
                ->where('listing_type', ListingPaymentSubmission::TYPE_STUDY_MATERIAL)
                ->where('status', ListingPaymentSubmission::STATUS_PENDING)
                ->whereIn('listing_id', $educator->studyMaterials()->reorder()->select('id'))
                ->count(),
            'sales' => $educator->earnings()->with('payout')->orderByDesc('earned_at')->orderByDesc('id')->paginate(20),
            'payouts' => $educator->payouts()->paid()->orderByDesc('paid_on')->orderByDesc('id')->limit(24)->get(),
        ]);
    }
}

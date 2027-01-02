<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Educator;
use App\Models\EducatorBankAccount;
use App\Models\TeacherPayout;
use App\Services\TeacherPayoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

/**
 * Admin > Teacher Payouts: what each teacher earned from paid study material in a month, their bank
 * details, and recording the transfer made to them. For admins only, not employees: these routes
 * have no module in ModulePermissions.
 */
class TeacherPayoutController extends Controller
{
    public function index(Request $request): View
    {
        $month = $this->month($request);
        $teachers = TeacherPayoutService::monthSummary($month);

        return view('backend.admin.teacher-payouts.index', [
            'month' => $month,
            'teachers' => $teachers,
            'withBank' => EducatorBankAccount::query()->whereIn('educator_id', $teachers->pluck('educator_id')->filter())->pluck('educator_id')->flip(),
            'commission' => TeacherPayoutService::commissionPercent(),
        ]);
    }

    public function show(Request $request, Educator $educator): View
    {
        $month = $this->month($request);

        return view('backend.admin.teacher-payouts.show', [
            'month' => $month,
            'educator' => $educator->load(['user', 'bankAccount']),
            'summary' => TeacherPayoutService::monthSummary($month, $educator->id)->first(),
            'earnings' => $educator->earnings()->inMonth($month)->orderBy('earned_at')->get(),
            'payouts' => $educator->payouts()->with('payer')->orderByDesc('paid_on')->orderByDesc('id')->limit(36)->get(),
        ]);
    }

    public function store(Request $request, Educator $educator): RedirectResponse
    {
        $month = $this->month($request);
        $details = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'method' => ['required', Rule::in(array_keys(TeacherPayout::METHODS))],
            'reference' => ['nullable', 'required_if:method,bank_transfer,upi', 'string', 'max:120'],
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:1000'],
            'expected_sales' => ['required', 'integer', 'min:1'],
        ], [
            'reference.required_if' => 'Enter the UTR / transaction number of the transfer.',
        ]);

        $page = redirect()->route('admin.teacher-payouts.show', [$educator, 'month' => $month->format('Y-m')]);

        try {
            $payout = TeacherPayoutService::pay($educator, $month, $details, $request->user());
        } catch (InvalidArgumentException $exception) {
            return $page->withInput()->withErrors(['amount' => $exception->getMessage()]);
        }

        return $page->with('status', TeacherPayoutService::money($payout->amount).' recorded as paid to '.$payout->educator_name.'. They have been notified.');
    }

    public function cancel(TeacherPayout $payout): RedirectResponse
    {
        try {
            TeacherPayoutService::cancel($payout);
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['amount' => $exception->getMessage()]);
        }

        return back()->with('status', 'Payout record cancelled. Its sales are unpaid again.');
    }

    public function updateCommission(Request $request): RedirectResponse
    {
        $validated = $request->validate(['commission' => ['required', 'numeric', 'min:0', 'max:90']]);
        TeacherPayoutService::setCommissionPercent((float) $validated['commission']);

        return back()->with('status', 'Commission set to '.TeacherPayoutService::percent($validated['commission']).' for sales verified from now on.');
    }

    /** The month asked for ("2027-01"), else this month */
    private function month(Request $request): Carbon
    {
        $month = $request->string('month')->toString();

        return preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $month)
            ? Carbon::createFromFormat('!Y-m', $month)
            : now()->startOfMonth();
    }
}

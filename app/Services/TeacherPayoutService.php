<?php

namespace App\Services;

use App\Mail\StudyMaterialSaleMail;
use App\Models\Educator;
use App\Models\EducatorBankAccount;
use App\Models\ListingPaymentSubmission;
use App\Models\PremiumPrice;
use App\Models\StudyMaterial;
use App\Models\TeacherEarning;
use App\Models\TeacherPayout;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;
use Throwable;

/**
 * Teachers' earnings from paid study material. Buyers pay SoilnWater; each verified sale is recorded
 * with SoilnWater's commission, and at the end of the month the admin transfers the rest to the
 * teacher's bank account (outside the site) and records the payout here.
 */
final class TeacherPayoutService
{
    private const COMMISSION = 'study_material_commission';

    /** SoilnWater's share of a sale, in % */
    public static function commissionPercent(): float
    {
        return PremiumPrice::amountFor(self::COMMISSION);
    }

    /** (for sales verified from now on; the earlier ones keep their rate) */
    public static function setCommissionPercent(float $percent): void
    {
        PremiumPrice::amountFor(self::COMMISSION); // (creates the row the first time)
        PremiumPrice::query()->where('profile_type', self::COMMISSION)->update(['amount' => round($percent, 2)]);
    }

    /** Records a verified sale, when a teacher is to be paid for it. */
    public static function recordSale(ListingPaymentSubmission $submission, StudyMaterial $material): ?TeacherEarning
    {
        $seller = $material->seller();
        $gross = round((float) $submission->amount, 2);
        if (! $seller || $gross <= 0) {
            return null;
        }

        $percent = self::commissionPercent();
        $commission = round($gross * $percent / 100, 2);

        return TeacherEarning::query()->firstOrCreate(
            ['listing_payment_submission_id' => $submission->id],
            [
                'educator_id' => $seller->id,
                'study_material_id' => $material->id,
                'educator_name' => (string) $seller->display_name,
                'material_title' => (string) $material->title,
                'gross_amount' => $gross,
                'commission_percent' => $percent,
                'commission_amount' => $commission,
                'net_amount' => round($gross - $commission, 2),
                'earned_at' => now(),
            ]
        );
    }

    public static function notifySale(TeacherEarning $earning): void
    {
        $educator = $earning->educator;
        if (! $educator?->user) {
            return;
        }

        $hasBank = $educator->bankAccount()->exists();
        $message = '"'.$earning->material_title.'" was bought for '.self::money($earning->gross_amount).'. Your share is '
            .self::money($earning->net_amount).' (after '.self::percent($earning->commission_percent).' commission).'
            .($hasBank ? '' : ' Add your bank details to receive your payout.');
        $url = $hasBank ? route('educator.earnings.index') : self::bankDetailsUrl();

        PortalNotificationService::notifyUser($educator->user, 'Study material sold', $message, $url, 'engagement');
        self::mail($educator->email ?: $educator->user->email, new StudyMaterialSaleMail(
            'Your study material was sold',
            $educator->display_name,
            $message,
            [
                'Study material' => $earning->material_title,
                'Sale amount' => self::money($earning->gross_amount),
                'Commission ('.self::percent($earning->commission_percent).')' => self::money($earning->commission_amount),
                'Your share' => self::money($earning->net_amount),
            ],
            $hasBank ? 'View my earnings' : 'Add bank details',
            $url
        ));
    }

    /**
     * Each teacher's sales of the month, the ones still to be paid first.
     *
     * @return Collection<int, array{educator_id: ?int, name: string, sales: int, gross: float, commission: float, net: float, due: float, due_sales: int, paid: float, status: string}>
     */
    public static function monthSummary(Carbon $month, ?int $educatorId = null): Collection
    {
        $paid = TeacherPayout::query()->paid()
            ->whereDate('period_month', $month->copy()->startOfMonth()->toDateString())
            ->when($educatorId, fn ($query) => $query->where('educator_id', $educatorId))
            ->get()
            ->groupBy(fn (TeacherPayout $payout) => $payout->educator_id ?? 'x'.$payout->educator_name)
            ->map(fn (Collection $payouts) => round((float) $payouts->sum('amount'), 2));

        return TeacherEarning::query()->inMonth($month)
            ->when($educatorId, fn ($query) => $query->where('educator_id', $educatorId))
            ->get()
            ->groupBy(fn (TeacherEarning $earning) => $earning->educator_id ?? 'x'.$earning->educator_name)
            ->map(function (Collection $earnings, int|string $key) use ($paid): array {
                $unpaid = $earnings->whereNull('teacher_payout_id');

                return [
                    'educator_id' => $earnings->first()->educator_id,
                    'name' => $earnings->last()->educator_name,
                    'sales' => $earnings->count(),
                    'gross' => round((float) $earnings->sum('gross_amount'), 2),
                    'commission' => round((float) $earnings->sum('commission_amount'), 2),
                    'net' => round((float) $earnings->sum('net_amount'), 2),
                    'due' => round((float) $unpaid->sum('net_amount'), 2),
                    'due_sales' => $unpaid->count(),
                    'paid' => $paid[$key] ?? 0.0,
                    'status' => match ($unpaid->count()) {
                        0 => 'paid',
                        $earnings->count() => 'pending',
                        default => 'partly_paid',
                    },
                ];
            })
            ->sortBy([['due', 'desc'], ['name', 'asc']])
            ->values();
    }

    /**
     * Records a transfer for all of the month's unpaid sales.
     *
     * @param  array{amount: float|string, method: string, reference: ?string, note: ?string, paid_on: string, expected_sales: int|string}  $details
     */
    public static function pay(Educator $educator, Carbon $month, array $details, User $admin): TeacherPayout
    {
        $payout = DB::transaction(function () use ($educator, $month, $details, $admin): TeacherPayout {
            $earnings = TeacherEarning::query()->where('educator_id', $educator->id)->inMonth($month)->unpaid()->lockForUpdate()->get();

            if ($earnings->isEmpty()) {
                throw new InvalidArgumentException('There is nothing left to pay for this month.');
            }
            // (a sale was verified, or another admin recorded the payout, after the page was opened)
            if ($earnings->count() !== (int) $details['expected_sales']) {
                throw new InvalidArgumentException('The unpaid sales changed since you opened this page. Check the new amount and try again.');
            }

            $gross = round((float) $earnings->sum('gross_amount'), 2);
            $amount = round((float) $details['amount'], 2);
            if ($amount > $gross) {
                throw new InvalidArgumentException('The amount can\'t be more than the month\'s unpaid sales ('.self::money($gross).').');
            }

            $payout = TeacherPayout::query()->create([
                'educator_id' => $educator->id,
                'educator_name' => (string) $educator->display_name,
                'period_month' => $month->copy()->startOfMonth()->toDateString(),
                'sales_count' => $earnings->count(),
                'gross_amount' => $gross,
                'commission_amount' => round($gross - $amount, 2),
                'amount' => $amount,
                'method' => $details['method'],
                'reference' => $details['reference'] ?? null,
                'note' => $details['note'] ?? null,
                'paid_to' => $educator->bankAccount?->label(),
                'paid_on' => $details['paid_on'],
                'status' => TeacherPayout::STATUS_PAID,
                'paid_by' => $admin->id,
            ]);
            TeacherEarning::query()->whereKey($earnings->modelKeys())->update(['teacher_payout_id' => $payout->id]);

            return $payout;
        });

        self::notifyPayout($payout, $educator);

        return $payout;
    }

    /** A payout recorded by mistake: its sales are unpaid again. */
    public static function cancel(TeacherPayout $payout): void
    {
        DB::transaction(function () use ($payout): void {
            $locked = TeacherPayout::query()->whereKey($payout->id)->lockForUpdate()->firstOrFail();
            if (! $locked->isPaid()) {
                throw new InvalidArgumentException('This payout was already cancelled.');
            }

            $locked->earnings()->update(['teacher_payout_id' => null]);
            $locked->update(['status' => TeacherPayout::STATUS_CANCELLED, 'cancelled_at' => now()]);
        });

        PortalNotificationService::notifyUser(
            $payout->educator?->user,
            'Payout record corrected',
            'The '.self::money($payout->amount).' payout recorded for '.$payout->period_month->format('F Y').' was cancelled by the admin. Those sales show as pending again.',
            route('educator.earnings.index'),
            'reviewed'
        );
    }

    /** On the 1st: tells the admins which teachers are still to be paid for earlier months. */
    public static function remindAdmins(): int
    {
        $due = TeacherEarning::query()->unpaid()->whereNotNull('educator_id')->where('earned_at', '<', now()->startOfMonth())->get();
        if ($due->isEmpty()) {
            return 0;
        }

        $teachers = $due->pluck('educator_id')->unique()->count();
        $oldest = Carbon::parse($due->min('earned_at'));
        PortalNotificationService::notifyAdmins(
            'Teacher payouts due',
            self::money($due->sum('net_amount')).' is to be paid to '.$teachers.' '.($teachers === 1 ? 'teacher' : 'teachers').' for study material sold up to '.now()->subMonthNoOverflow()->format('F Y').'.',
            route('admin.teacher-payouts.index', ['month' => $oldest->format('Y-m')]),
            'approval'
        );

        return $teachers;
    }

    public static function notifyBankDetailsSaved(Educator $educator, EducatorBankAccount $account): void
    {
        $message = 'Your payouts will be sent to '.$account->label().'. If you did not change your bank details, change your password and contact us straight away.';

        PortalNotificationService::notifyUser($educator->user, 'Bank details saved', $message, self::bankDetailsUrl(), 'reviewed');
        self::mail($educator->email ?: $educator->user?->email, new StudyMaterialSaleMail(
            'Your bank details were changed',
            $educator->display_name,
            $message,
            ['Account holder' => $account->account_holder_name, 'Bank' => $account->bank_name, 'Account number' => $account->maskedNumber(), 'IFSC' => $account->ifsc_code],
            'View bank details',
            self::bankDetailsUrl()
        ));
    }

    public static function bankDetailsUrl(): string
    {
        return route('educator.profile.edit').'#edu-section-bank';
    }

    public static function money(float|string|null $amount): string
    {
        return '₹'.number_format((float) $amount, 2);
    }

    /** "10%", "12.5%" */
    public static function percent(float|string|null $percent): string
    {
        return rtrim(rtrim(number_format((float) $percent, 2), '0'), '.').'%';
    }

    /** An email must never undo what it is about: a failed one is only logged. */
    public static function mail(?string $recipient, StudyMaterialSaleMail $mail): void
    {
        if (blank($recipient)) {
            return;
        }

        try {
            Mail::to($recipient)->send($mail);
        } catch (Throwable $exception) {
            Log::error('Failed to send study material sale mail', ['subject' => $mail->subjectLine, 'error' => $exception->getMessage()]);
        }
    }

    private static function notifyPayout(TeacherPayout $payout, Educator $educator): void
    {
        $month = $payout->period_month->format('F Y');
        $message = self::money($payout->amount).' was paid to you for your '.$month.' study material sales'
            .($payout->reference ? ' (reference '.$payout->reference.')' : '').'.';

        PortalNotificationService::notifyUser($educator->user, 'Payout sent', $message, route('educator.earnings.index'), 'reviewed');
        self::mail($educator->email ?: $educator->user?->email, new StudyMaterialSaleMail(
            'Your payout for '.$month,
            $educator->display_name,
            $message,
            array_filter([
                'Month' => $month,
                'Sales' => $payout->sales_count.' ('.self::money($payout->gross_amount).')',
                'Commission' => self::money($payout->commission_amount),
                'Amount paid' => self::money($payout->amount),
                'Paid on' => $payout->paid_on->format('d M Y'),
                'Paid by' => $payout->methodLabel(),
                'Reference' => $payout->reference,
                'Paid to' => $payout->paid_to,
                'Note' => $payout->note,
            ]),
            'View my earnings',
            route('educator.earnings.index')
        ));
    }
}

<?php

namespace App\Http\Controllers\Educator;

use App\Http\Controllers\Controller;
use App\Models\EducatorBankAccount;
use App\Services\TeacherPayoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * The teacher's bank details, on their profile page: where the admin transfers what they earn from
 * paid study material. Only the teacher can change them.
 */
class EducatorBankAccountController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $educator = $request->user()->educator;
        abort_unless($educator, 403);

        $account = $educator->bankAccount()->first();
        $request->merge([
            'account_number' => preg_replace('/[\s-]+/', '', (string) $request->input('account_number')),
            'account_number_confirmation' => preg_replace('/[\s-]+/', '', (string) $request->input('account_number_confirmation')),
            'ifsc_code' => strtoupper(trim((string) $request->input('ifsc_code'))),
            'pan_number' => strtoupper(trim((string) $request->input('pan_number'))) ?: null,
        ]);

        $validator = Validator::make($request->all(), [
            'account_holder_name' => ['required', 'string', 'max:120'],
            'bank_name' => ['required', 'string', 'max:120'],
            'branch_name' => ['nullable', 'string', 'max:120'],
            // (left empty: keeps the saved number)
            'account_number' => [$account ? 'nullable' : 'required', 'digits_between:9,18', 'confirmed'],
            'ifsc_code' => ['required', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/'],
            'account_type' => ['required', Rule::in(array_keys(EducatorBankAccount::ACCOUNT_TYPES))],
            'upi_id' => ['nullable', 'string', 'max:120', 'regex:/^[\w.\-]{2,}@[A-Za-z][A-Za-z0-9.\-]*$/'],
            'pan_number' => ['nullable', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/'],
        ], [
            'account_number.digits_between' => 'The account number must be 9 to 18 digits.',
            'account_number.confirmed' => 'The two account numbers are not the same.',
            'ifsc_code.regex' => 'Enter a valid IFSC code, like SBIN0001234.',
            'upi_id.regex' => 'Enter a valid UPI ID, like name@bank.',
            'pan_number.regex' => 'Enter a valid PAN, like ABCDE1234F.',
        ]);

        if ($validator->fails()) {
            // (the account number and PAN are never put in the session)
            return redirect()->to(TeacherPayoutService::bankDetailsUrl())
                ->withErrors($validator, 'bank')
                ->withInput($request->except(['account_number', 'account_number_confirmation', 'pan_number']));
        }

        $details = $validator->validated();
        foreach (['account_number', 'pan_number'] as $secret) {
            if ($account && blank($details[$secret] ?? null)) {
                unset($details[$secret]);
            }
        }

        $account ??= new EducatorBankAccount(['educator_id' => $educator->id]);
        $account->fill($details);
        if ($account->isDirty()) {
            $account->save();
            TeacherPayoutService::notifyBankDetailsSaved($educator, $account);
        }

        return redirect()->to(TeacherPayoutService::bankDetailsUrl())->with('bank_status', 'Bank details saved.');
    }
}

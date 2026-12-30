<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\DiscussionGroupInvitationService;
use App\Services\PortalNotificationService;
use App\Mail\ConsultantStatusMail;
use App\Mail\ServiceProviderStatusMail;
use App\Mail\OtpMail;
use App\Mail\InstituteStatusMail;
use App\Mail\VendorStatusMail;
use App\Models\User;
use App\Services\InstituteRegistrationService;
use App\Services\VendorRegistrationService;
use App\Services\ConsultantRegistrationService;
use App\Services\EducatorRegistrationService;
use App\Services\ServiceProviderRegistrationService;
use App\Support\OtpGuard;
use App\Support\UserFileUploader;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use GuzzleHttp\Client;

class RegisterController extends Controller
{
    use RegistersUsers;

    /**
     * Create a new controller instance.
     */
    public function __construct()
    {
        $this->middleware('guest');
    }

    /**
     * Get a validator for an incoming registration request.
     */
    protected function validator(array $data)
    {
        $validator = Validator::make($data, [
            'fullname' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc,dns', 'max:255', 'unique:users,email'],
            'phone_number' => ['required', 'string', 'regex:/^[0-9]{10,15}$/', 'unique:users,phone_number'],
            'whatsapp_number' => ['required', 'string', 'regex:/^[0-9]{10,15}$/'],
            'whatsapp_same_as_phone' => ['nullable', 'boolean'],
            'address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:120'],
            'pincode' => ['required', 'string', 'regex:/^[0-9]{4,10}$/'],
            'role' => ['required', 'in:user,vendor,builder,developer,consultant,service_provider,teacher,student,school,college,institute,book_seller'],
            'pan_number' => ['nullable', 'required_if:role,vendor,consultant,service_provider,school,college,institute,book_seller', 'string', 'max:20'],
            'has_gst' => ['nullable', 'required_if:role,vendor,consultant,service_provider,school,college,institute,book_seller', 'in:0,1'],
            'gst_number' => ['nullable', 'required_if:has_gst,1', 'string', 'max:20'],
            'government_certificate_number' => ['nullable', 'string', 'max:100'],
            'profile_image' => ['nullable', 'required_if:role,user,vendor,consultant,service_provider,teacher,student,school,college,institute,book_seller', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'date_of_birth' => ['required', 'date', 'before_or_equal:'.now()->toDateString()],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'accept_terms' => ['accepted'],
        ], [
            'phone_number.regex' => 'Phone number must contain only digits and be between 10 and 15 characters.',
            'phone_number.unique' => 'This phone number is already registered.',
            'whatsapp_number.regex' => 'WhatsApp number must contain only digits and be between 10 and 15 characters.',
            'pincode.regex' => 'Pincode must contain only digits and be between 4 and 10 characters.',
            'pan_number.required_if' => 'PAN number is required for vendor, consultant, service, school, college, and institute registrations.',
            'has_gst.required_if' => 'Please select whether you have a GST number.',
            'gst_number.required_if' => 'GST number is required when you select yes for GST.',
            'profile_image.required_if' => 'A profile image is required for user, vendor, consultant, service, teacher / tutor, student, school, college, and institute registrations.',
            'accept_terms.accepted' => 'Please accept the terms and conditions to continue.',
        ]);

        $validator->after(function ($validator) use ($data): void {
            if ($validator->errors()->has('date_of_birth') || empty($data['date_of_birth'])) {
                return;
            }

            $dateOfBirth = \Illuminate\Support\Carbon::parse($data['date_of_birth']);
            $role = (string) ($data['role'] ?? '');

            if ($role === 'student') {
                if ($dateOfBirth->gt(now()->subYears(16))) {
                    $validator->errors()->add(
                        'date_of_birth',
                        'You are not eligible for this as you are not 16+. Please tell your parent to create a user profile here and enable parent mode.'
                    );
                }

                return;
            }

            if ($dateOfBirth->gt(now()->subYears(18))) {
                $validator->errors()->add(
                    'date_of_birth',
                    'You must be at least 18 years old to register.'
                );
            }
        });

        return $validator;
    }

    /**
     * Create a new user instance after a valid registration.
     */
    protected function create(array $data)
    {
        return User::create([
            'name' => $data['fullname'],
            'full_name' => $data['fullname'],
            'email' => $data['email'],
            'phone_number' => $data['phone_number'],
            'whatsapp_number' => $data['whatsapp_number'],
            'address' => $data['address'],
            'city' => $data['city'],
            'pincode' => $data['pincode'],
            'role' => $data['role'],
            'date_of_birth' => $data['date_of_birth'],
            'password' => Hash::make($data['password']),
        ]);
    }

    /**
     * Handle a registration request for the application.
     */
    public function register(Request $request)
    {
        $payload = $this->normalizeRegistrationContact($request->all());
        $this->validator($payload)->validate();

        $user = $this->create($payload);

        if (($user->isGeneralUser() || $user->isStudent()) && $request->hasFile('profile_image')) {
            $user->forceFill([
                'profile_image' => UserFileUploader::storeImage($request->file('profile_image'), 'profiles'),
            ])->save();
        }

        $vendor = null;
        if ($user->isVendor()) {
            $vendor = VendorRegistrationService::createProfileForUser($user, $request->only([
                'whatsapp_number',
                'address',
                'city',
                'pincode',
                'pan_number',
                'has_gst',
                'gst_number',
                'government_certificate_number',
                'profile_image',
            ]));
            $user->forceFill(['profile_image' => $vendor->logo])->save();
        }

        $consultant = null;
        if ($user->isConsultant()) {
            $consultant = ConsultantRegistrationService::createProfileForUser($user, $request->only([
                'whatsapp_number',
                'address',
                'city',
                'pincode',
                'pan_number',
                'has_gst',
                'gst_number',
                'government_certificate_number',
                'profile_image',
            ]));
            $user->forceFill(['profile_image' => $consultant->logo])->save();
        }


        $serviceProvider = null;
        if ($user->isServiceProvider()) {
            $serviceProvider = ServiceProviderRegistrationService::createProfileForUser($user, $request->only([
                'whatsapp_number',
                'address',
                'city',
                'pincode',
                'pan_number',
                'has_gst',
                'gst_number',
                'government_certificate_number',
                'profile_image',
            ]));
            $user->forceFill(['profile_image' => $serviceProvider->logo])->save();
        }

        $institute = null;
        if ($user->isSchoolOrInstitute()) {
            $institute = InstituteRegistrationService::createProfileForUser($user, $request->only([
                'whatsapp_number',
                'address',
                'city',
                'pincode',
                'pan_number',
                'has_gst',
                'gst_number',
                'government_certificate_number',
                'profile_image',
            ]));
            $user->forceFill(['profile_image' => $institute->logo])->save();
        }

        $educator = null;
        if ($user->isEducator()) {
            $educator = EducatorRegistrationService::createProfileForUser($user, $request->only([
                'whatsapp_number',
                'address',
                'city',
                'pincode',
                'latitude',
                'longitude',
                'profile_image',
            ]));
            $user->forceFill(['profile_image' => $educator->profile_photo])->save();
        }

        // Students, teachers / tutors, schools, colleges and institutes: no admin approval. They
        // verify their email and phone with the codes, and their account opens (on their dashboard).
        if (\App\Support\EducationOnboarding::applies($user)) {
            return $this->startContactVerification(
                $request,
                $user,
                'Registration successful. We sent separate 6-digit verification codes to your email and phone number. Verify them to open your dashboard.'
            );
        }

        if ($user->isGeneralUser()) {
            return $this->startContactVerification(
                $request,
                $user,
                'Registration successful. We sent separate 6-digit verification codes to your email and phone number.'
            );
        }

        if ($vendor || $consultant || $serviceProvider || $institute) {
            if ($vendor) {
                Mail::to($user->email)->send(VendorStatusMail::forVendor($vendor, 'pending'));
                $message = 'Thank you for registering. Your vendor profile is under observation. Admin will check and approve it soon.';
                PortalNotificationService::notifyAdminsOfApprovalRequest('Vendor account', $vendor->company_name, route('admin.vendors.show', $vendor));
            } elseif ($institute) {
                // (a book seller: schools, colleges and institutes verify their contact above)
                Mail::to($user->email)->send(InstituteStatusMail::forInstitute($institute, 'pending'));
                $message = 'Thank you for registering. Your '.strtolower(\App\Support\SchoolInstituteHelper::label($user->role)).' profile is under observation. Admin will check and approve it soon.';
                PortalNotificationService::notifyAdminsOfApprovalRequest(
                    \App\Support\SchoolInstituteHelper::label($user?->role).' account',
                    $institute->institution_name,
                    \App\Support\SchoolInstituteHelper::adminShowRoute($institute)
                );
            } elseif ($consultant) {
                Mail::to($user->email)->send(ConsultantStatusMail::forConsultant($consultant, 'pending'));
                $message = 'Thank you for registering. Your consultant profile is under observation. Admin will check and approve it soon.';
                PortalNotificationService::notifyAdminsOfApprovalRequest('Consultant account', $consultant->company_name, route('admin.consultants.show', $consultant));
            } else {
                Mail::to($user->email)->send(ServiceProviderStatusMail::forServiceProvider($serviceProvider, 'pending'));
                $message = 'Thank you for registering. Your service profile is under observation. Admin will check and approve it soon.';
                PortalNotificationService::notifyAdminsOfApprovalRequest('Service account', $serviceProvider->company_name, route('admin.service_providers.show', $serviceProvider));
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'redirect' => route('login'),
                ]);
            }

            return redirect()->route('login')->with('status', $message);
        }

        $user->sendEmailVerificationNotification();

        $message = 'Thank you for registering. Please verify your account, we have sent you the verification mail on your registered email.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'redirect' => route('login'),
            ]);
        }

        return redirect()->route('login')->with('status', $message);
    }

    public function showContactVerificationForm(Request $request): RedirectResponse|\Illuminate\View\View
    {
        $user = $this->verificationUserFromSession($request);

        if (! $user) {
            return redirect()->route('login')->withErrors([
                'email' => 'Verification session expired. Please login and request verification again.',
            ]);
        }

        $otpData = Cache::get($this->contactOtpCacheKey($user->id));

        if (! $otpData) {
            return redirect()->route('login')->withErrors([
                'email' => 'Verification code has expired. Please request a new code.',
            ]);
        }

        return view('auth.contact-verify', [
            'email' => $user->email,
            'phoneNumber' => $user->phone_number,
            'expiresAt' => $otpData['expires_at'],
            'debugEmailOtp' => $this->shouldRevealContactOtps() ? (string) ($otpData['email_otp'] ?? '') : null,
            'debugPhoneOtp' => $this->shouldRevealContactOtps() ? (string) ($otpData['phone_otp'] ?? '') : null,
        ]);
    }

    public function verifyContactOtp(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'email_otp' => ['required', 'digits:6'],
            'phone_otp' => ['required', 'digits:6'],
        ]);

        $user = $this->verificationUserFromSession($request);

        if (! $user) {
            return $this->contactVerificationErrorResponse($request, 'Verification session expired. Please register or login again.');
        }

        $cacheKey = $this->contactOtpCacheKey($user->id);
        $otpData = Cache::get($cacheKey);

        if (! $otpData || now()->isAfter($otpData['expires_at'])) {
            Cache::forget($cacheKey);

            return $this->contactVerificationErrorResponse($request, 'Verification code has expired. Please resend the code.');
        }

        // Check both codes together and give one answer, so neither can be guessed on its own.
        $emailMatches = hash_equals((string) $otpData['email_otp'], (string) $request->string('email_otp'));
        $phoneMatches = hash_equals((string) $otpData['phone_otp'], (string) $request->string('phone_otp'));

        if (! $emailMatches || ! $phoneMatches) {
            $message = OtpGuard::registerFailure($cacheKey)
                ? OtpGuard::TOO_MANY_FAILURES_MESSAGE
                : 'The verification codes are incorrect. Please check both codes and try again.';

            return $this->contactVerificationErrorResponse($request, $message, 422, 'email_otp');
        }

        OtpGuard::reset($cacheKey);

        $firstVerification = ! $user->hasVerifiedContact();

        $user->forceFill([
            'email_verified_at' => $user->email_verified_at ?? now(),
            'phone_verified_at' => now(),
        ])->save();

        app(DiscussionGroupInvitationService::class)->claimPendingInvitationsForUser($user->fresh());

        Cache::forget($cacheKey);
        $request->session()->forget('contact_verification_user_id');

        // Students, teachers / tutors, schools, colleges and institutes: approved now, welcomed, and
        // signed in on their dashboard (which asks them to complete their profile)
        if (\App\Support\EducationOnboarding::applies($user) && ! $user->isBlocked() && ! \App\Support\EducationOnboarding::isRejected($user)) {
            return $this->signInEducationUser($request, $user->fresh(), $firstVerification);
        }

        $message = 'Your email and phone number are verified successfully. Please login to continue.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'redirect' => route('login'),
            ]);
        }

        return redirect()->route('login')->with('status', $message);
    }

    public function resendContactOtp(Request $request): RedirectResponse|JsonResponse
    {
        $user = $this->verificationUserFromSession($request);

        if (! $user) {
            return $this->contactVerificationErrorResponse($request, 'Verification session expired. Please login and request verification again.');
        }

        $otpPayload = $this->sendContactVerificationOtp($user);

        $message = 'New email and phone verification codes were sent successfully.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'expires_at' => $otpPayload['expires_at'],
                'debug_otp' => $this->shouldRevealContactOtps() ? $otpPayload['debug'] : null,
                'debug_email_otp' => $this->shouldRevealContactOtps() ? $otpPayload['email_otp'] : null,
                'debug_phone_otp' => $this->shouldRevealContactOtps() ? $otpPayload['phone_otp'] : null,
            ]);
        }

        return back()->with('status', $message);
    }

    public function startContactVerificationFromLogin(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ]);
        $user = User::where('email', $data['email'])->first();

        // Same answer for unknown and already-verified addresses, so this link can't be used to find accounts.
        if (! $user || $user->hasVerifiedContact()) {
            return redirect()->route('login')->with('status', 'If this account still needs verification, sign in with it to receive new codes. Already verified? Just sign in.');
        }

        $request->session()->put('contact_verification_user_id', $user->id);
        $this->sendContactVerificationOtp($user);

        return redirect()->route('register.contact.verify.form')->with('status', 'We sent new email and phone verification codes.');
    }

    public function startPhoneVerification(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! $user->isGeneralUser() || $user->phone_verified_at) {
            return redirect()->route('login')->with('status', 'If this account still needs its mobile number verified, sign in with it to continue. Already verified? Just sign in.');
        }

        $request->session()->put('phone_verification_user_id', $user->id);

        return redirect()->route('register.phone.verify.form');
    }

    public function showPhoneVerificationForm(Request $request): RedirectResponse|\Illuminate\View\View
    {
        $user = $this->phoneVerificationUserFromSession($request);

        if (! $user) {
            return redirect()->route('login')->withErrors([
                'email' => 'Phone verification session expired. Please start again from login.',
            ]);
        }

        if ($user->phone_verified_at) {
            $request->session()->forget('phone_verification_user_id');

            return redirect()->route('login')->with('status', 'Your mobile number is already verified. Please login.');
        }

        $otpData = Cache::get($this->phoneOtpCacheKey($user->id));

        return view('auth.phone-verify', [
            'email' => $user->email,
            'phoneNumber' => old('phone_number', $user->phone_number),
            'expiresAt' => $otpData['expires_at'] ?? null,
        ]);
    }

    public function sendPhoneVerificationOtp(Request $request): RedirectResponse|JsonResponse
    {
        $user = $this->phoneVerificationUserFromSession($request);

        if (! $user) {
            return $this->contactVerificationErrorResponse($request, 'Phone verification session expired. Please start again from login.');
        }

        $data = $request->validate([
            'phone_number' => ['required', 'string', 'regex:/^[0-9]{10,15}$/', Rule::unique('users', 'phone_number')->ignore($user->id)],
        ], [
            'phone_number.regex' => 'Phone number must contain only digits and be between 10 and 15 characters.',
        ]);

        $phoneOtpCode = (string) random_int(100000, 999999);
        $expiresAt = now()->addMinutes(5);

        $user->forceFill([
            'phone_number' => $data['phone_number'],
            'phone_verified_at' => null,
        ])->save();

        Cache::put($this->phoneOtpCacheKey($user->id), [
            'otp' => $phoneOtpCode,
            'phone_number' => $data['phone_number'],
            'expires_at' => $expiresAt->toIso8601String(),
        ], $expiresAt);
        OtpGuard::reset($this->phoneOtpCacheKey($user->id));

        $this->sendOtpToPhone($data['phone_number'], $phoneOtpCode);

        $message = 'OTP sent to your mobile number. Please enter the 6-digit code to verify.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'expires_at' => $expiresAt->toIso8601String(),
                'debug_otp' => app()->isLocal() ? $phoneOtpCode : null,
            ]);
        }

        return back()->with('status', $message);
    }

    public function verifyPhoneOtp(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'otp' => ['required', 'digits:6'],
            'phone_number' => ['required', 'string', 'regex:/^[0-9]{10,15}$/'],
        ], [
            'phone_number.regex' => 'Phone number must contain only digits and be between 10 and 15 characters.',
        ]);

        $user = $this->phoneVerificationUserFromSession($request);

        if (! $user) {
            return $this->contactVerificationErrorResponse($request, 'Phone verification session expired. Please start again from login.');
        }

        $cacheKey = $this->phoneOtpCacheKey($user->id);
        $otpData = Cache::get($cacheKey);

        if (! $otpData || now()->isAfter($otpData['expires_at'])) {
            Cache::forget($cacheKey);

            return $this->contactVerificationErrorResponse($request, 'Verification code has expired. Please request a new OTP.', 422, 'otp');
        }

        if (! hash_equals((string) $otpData['phone_number'], (string) $request->string('phone_number'))) {
            return $this->contactVerificationErrorResponse($request, 'Phone number mismatch. Please request OTP again.', 422, 'phone_number');
        }

        if (! hash_equals((string) $otpData['otp'], (string) $request->string('otp'))) {
            $message = OtpGuard::registerFailure($cacheKey)
                ? OtpGuard::TOO_MANY_FAILURES_MESSAGE
                : 'Invalid OTP. Please try again.';

            return $this->contactVerificationErrorResponse($request, $message, 422, 'otp');
        }

        OtpGuard::reset($cacheKey);

        $user->forceFill([
            'phone_number' => $otpData['phone_number'],
            'email_verified_at' => $user->email_verified_at ?? now(),
            'phone_verified_at' => now(),
        ])->save();

        app(DiscussionGroupInvitationService::class)->claimPendingInvitationsForUser($user->fresh());

        Cache::forget($cacheKey);
        $request->session()->forget('phone_verification_user_id');

        $message = 'Your mobile number has been verified successfully. Please login to continue.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'redirect' => route('login'),
            ]);
        }

        return redirect()->route('login')->with('status', $message);
    }

    /**
     * A student, teacher / tutor or institution has verified their email and phone: approve their
     * profile, welcome them (and tell the admin) the first time, sign them in and open their
     * dashboard with the "complete your profile" popup.
     */
    private function signInEducationUser(Request $request, User $user, bool $firstVerification): RedirectResponse|JsonResponse
    {
        \App\Support\EducationOnboarding::activate($user);
        $user->load(['educator', 'institute']);

        if ($firstVerification) {
            \App\Support\EducationOnboarding::welcome($user);
        }

        \Illuminate\Support\Facades\Auth::guard('employee')->logout();
        \Illuminate\Support\Facades\Auth::login($user, true);
        $request->session()->regenerate();
        $request->session()->put(\App\Support\EducationOnboarding::WELCOME_SESSION_KEY, true);

        $message = 'Your email and phone number are verified. Welcome to SoilnWater! Your account is ready.';
        $dashboard = \App\Support\UserDashboard::url($user);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'redirect' => $dashboard,
            ]);
        }

        return redirect()->to($dashboard)->with('status', $message);
    }

    /** Send the email and phone codes and go to the page where they enter them */
    private function startContactVerification(Request $request, User $user, string $message): RedirectResponse|JsonResponse
    {
        $otpPayload = $this->sendContactVerificationOtp($user);
        $request->session()->put('contact_verification_user_id', $user->id);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'redirect' => route('register.contact.verify.form'),
                'expires_at' => $otpPayload['expires_at'],
                'debug_otp' => $this->shouldRevealContactOtps() ? $otpPayload['debug'] : null,
            ]);
        }

        return redirect()->route('register.contact.verify.form')->with('status', $message);
    }

    private function sendContactVerificationOtp(User $user): array
    {
        $emailOtpCode = (string) random_int(100000, 999999);
        $phoneOtpCode = (string) random_int(100000, 999999);
        $expiresAt = now()->addMinutes(5);

        Cache::put($this->contactOtpCacheKey($user->id), [
            'email_otp' => $emailOtpCode,
            'phone_otp' => $phoneOtpCode,
            'expires_at' => $expiresAt->toIso8601String(),
        ], $expiresAt);
        OtpGuard::reset($this->contactOtpCacheKey($user->id));

        Mail::to($user->email)->send(new OtpMail(
            otpCode: $emailOtpCode,
            subjectLine: 'Your SoilNWater Email Verification OTP',
            headline: 'Verify your email address',
            contextLine: 'Use the OTP below to complete your SoilNWater registration and verify your email address.',
        ));

        if (filled($user->phone_number)) {
            $this->sendOtpToPhone((string) $user->phone_number, $phoneOtpCode);
        }

        return [
            'expires_at' => $expiresAt->toIso8601String(),
            'email_otp' => $emailOtpCode,
            'phone_otp' => $phoneOtpCode,
            'debug' => "email:{$emailOtpCode}|phone:{$phoneOtpCode}",
        ];
    }

    private function sendOtpToPhone(string $phoneNumber, string $phoneOtpCode): void
    {
        try {
            $apikey   = config('services.message.api_key');
            $username = config('services.message.username');
            $sender   = config('services.message.sender');
            $smstype  = config('services.message.smstype');
            $peid     = config('services.message.peid');

            $message = "Verification OTP Your login verification code is {$phoneOtpCode} This code is valid for 5 minutes. Do not share it with anyone. – Annuvedant Team";

            $url = 'http://sms.messageindia.in/v2/sendSMS?' . http_build_query([
                'username'   => $username,
                'message'    => $message, // let http_build_query encode it
                'sendername' => $sender,
                'smstype'    => $smstype,
                'numbers'    => $phoneNumber,
                'apikey'     => $apikey,
                'peid'       => $peid,
                'templateid' => 1707177571854887443,
            ]);

            $curl = curl_init();

            curl_setopt_array($curl, [
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'GET',
            ]);

            $response = curl_exec($curl);

            if (curl_errno($curl)) {
                throw new \Exception(curl_error($curl));
            }

            curl_close($curl);
            Log::info('SMS sent successfully', [
                'phone' => $phoneNumber,
                'response' => $response,
            ]);

        } catch (\Throwable $e) {
            Log::error('SMS sending failed', [
                'phone' => $phoneNumber,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function verificationUserFromSession(Request $request): ?User
    {
        $userId = $request->session()->get('contact_verification_user_id');

        if (! $userId) {
            return null;
        }

        return User::find($userId);
    }

    private function phoneVerificationUserFromSession(Request $request): ?User
    {
        $userId = $request->session()->get('phone_verification_user_id');

        if (! $userId) {
            return null;
        }

        return User::find($userId);
    }

    private function contactVerificationErrorResponse(Request $request, string $message, int $status = 422, string $field = 'email'): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], $status);
        }

        return back()->withErrors([$field => $message]);
    }

    private function contactOtpCacheKey(int $userId): string
    {
        return 'contact_verification_otp_'.$userId;
    }

    private function phoneOtpCacheKey(int $userId): string
    {
        return 'phone_verification_otp_'.$userId;
    }

    /**
     * Reveal OTPs on the verification UI for non-production environments (local/staging).
     */
    private function shouldRevealContactOtps(): bool
    {
        // Allowlist, not "anything but production": a live .env with APP_ENV=live (or a typo) must never reveal codes.
        return app()->environment(['local', 'staging', 'testing']);
    }

    private function normalizeRegistrationContact(array $data): array
    {
        if (filter_var($data['whatsapp_same_as_phone'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $data['whatsapp_number'] = $data['phone_number'] ?? $data['whatsapp_number'] ?? null;
        }

        return $data;
    }
}

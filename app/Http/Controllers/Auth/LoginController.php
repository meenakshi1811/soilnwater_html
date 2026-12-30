<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\DiscussionGroupInvitationService;
use App\Services\PortalNotificationService;
use App\Services\PremiumPromptService;
use App\Support\GoogleGeocoder;
use App\Support\OtpGuard;
use App\Support\UserDashboard;
use App\Support\UserFileUploader;
use App\Mail\ConsultantStatusMail;
use App\Mail\ServiceProviderStatusMail;
use App\Mail\OtpMail;
use App\Mail\VendorStatusMail;
use App\Models\User;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = '/home';

    /**
     * Create a new controller instance.
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
        $this->middleware('auth')->only('logout');
    }

    /** The page someone was on when they opened the login (where they go back after logging in) */
    private const RETURN_PAGE_KEY = 'login.return_to';

    /**
     * Where to go after logging in, when no protected page sent them to the login: admin and staff to
     * their dashboard; users and businesses back to the page they came from, or the homepage.
     */
    protected function redirectTo(): string
    {
        $user = Auth::user();
        $returnPage = session()->pull(self::RETURN_PAGE_KEY);

        if ($user && $user->isStaff()) {
            return UserDashboard::url($user);
        }

        return is_string($returnPage) && $returnPage !== '' ? $returnPage : route('frontend.index');
    }

    /** The login page: remembers the page it was opened from */
    public function showLoginForm(Request $request)
    {
        $this->rememberReturnPage($request);

        return view('auth.login');
    }

    /** Where the login sends them: the protected page they were sent from, else redirectTo() */
    private function afterLoginUrl(Request $request): string
    {
        // (a login from a popup on a page: back to that page)
        if (! $request->session()->has(self::RETURN_PAGE_KEY)) {
            $this->rememberReturnPage($request);
        }

        return redirect()->intended($this->redirectPath())->getTargetUrl();
    }

    /**
     * Remember the referring page of this site, unless it is a login, sign-up, password, verification
     * or employee page (going back there after logging in makes no sense).
     */
    private function rememberReturnPage(Request $request): void
    {
        $referer = (string) $request->headers->get('referer', '');
        if ($referer === '') {
            return;
        }

        $host = parse_url($referer, PHP_URL_HOST);
        $path = '/'.ltrim((string) (parse_url($referer, PHP_URL_PATH) ?? '/'), '/');
        if (! is_string($host) || strcasecmp($host, $request->getHost()) !== 0) {
            return;
        }

        if (preg_match('#^/(login|logout|register|password|email|verification|auth|employee|admin)(/|$)#i', $path)) {
            return;
        }

        $request->session()->put(self::RETURN_PAGE_KEY, $referer);
    }

    /**
     * Ensure unverified users do not proceed after password login.
     */
    protected function authenticated(Request $request, $user): RedirectResponse|JsonResponse|null
    {
        $blockedResponse = $this->ensureAccountNotBlocked($request, $user, true);
        if ($blockedResponse) {
            return $blockedResponse;
        }

        if ($user->requiresContactVerification() && ! $user->hasVerifiedContact()) {
            Auth::logout();

            return $this->contactVerificationRequiredResponse(
                $request,
                $user,
                'Your email and phone number are not verified yet. Please verify your account before signing in.'
            );
        }

        $approvalResponse = $this->ensureApprovedMarketplaceAccount($request, $user, true);
        if ($approvalResponse) {
            return $approvalResponse;
        }

        $childApprovalResponse = $this->ensureApprovedChildAccount($request, $user, true);
        if ($childApprovalResponse) {
            return $childApprovalResponse;
        }

        if ($this->isMarketplaceUser($user) && ! $user->isEducator() && ! $user->hasVerifiedContact()) {
            Auth::logout();

            return $this->contactVerificationRequiredResponse(
                $request,
                $user,
                'Your account is approved. Please verify your email and phone number before signing in.'
            );
        }

        if (! $this->isMarketplaceUser($user) && ! $user->requiresContactVerification() && ! $user->hasVerifiedEmail()) {
            Auth::logout();

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Your account is not verified yet. Please verify your email before signing in.',
                    'verification_redirect' => route('register.contact.verify.start', ['email' => $user->email]),
                ], 403);
            }

            return redirect()
                ->route('login')
                ->withInput([
                    'login' => $request->input('login'),
                    'remember' => $request->boolean('remember'),
                    'verification_email' => $user->email,
                ])
                ->withErrors([
                    'email' => 'Your account is not verified yet. Please verify your email before signing in.',
                ]);
        }

        PremiumPromptService::flashForUser($user);
        app(DiscussionGroupInvitationService::class)->claimPendingInvitationsForUser($user);

        Auth::guard('employee')->logout();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Login successful.',
                'redirect' => $this->afterLoginUrl($request),
            ]);
        }

        return null;
    }

    public function sendOtp(Request $request): RedirectResponse|JsonResponse
    {
        $credentials = $request->validate([
            'login_contact' => ['required', 'email'],
        ]);

        $user = $this->findUserByLogin($credentials['login_contact']);

        if (! $user) {
            // Answer exactly as for a real account, so this form can't be used to find out who is registered.
            $request->session()->forget('otp_login_user_id');
            $request->session()->put('otp_login_unknown_email', $credentials['login_contact']);
            $request->session()->put('otp_login_unknown_expires_at', now()->addMinutes(5)->toIso8601String());
            $request->session()->forget('otp_login_unknown_failures');

            return $this->otpSentResponse($request);
        }

        $blockedResponse = $this->ensureAccountNotBlocked($request, $user);
        if ($blockedResponse) {
            return $blockedResponse;
        }

        if ($user->requiresContactVerification() && ! $user->hasVerifiedContact()) {
            return $this->contactVerificationRequiredResponse(
                $request,
                $user,
                'Your email and phone number are not verified yet. Please verify your account first.',
                $credentials['login_contact']
            );
        }

        $approvalResponse = $this->ensureApprovedMarketplaceAccount($request, $user);
        if ($approvalResponse) {
            return $approvalResponse;
        }

        $childApprovalResponse = $this->ensureApprovedChildAccount($request, $user);
        if ($childApprovalResponse) {
            return $childApprovalResponse;
        }

        if ($this->isMarketplaceUser($user) && ! $user->isEducator() && ! $user->hasVerifiedContact()) {
            return $this->contactVerificationRequiredResponse(
                $request,
                $user,
                'Your account is approved. Please verify your email and phone number before signing in.',
                $credentials['login_contact']
            );
        }

        $otpCode = (string) random_int(100000, 999999);
        $cacheKey = $this->otpCacheKey($user->id);
        $expiresAt = now()->addMinutes(5);

        Cache::put($cacheKey, [
            'otp' => $otpCode,
            'expires_at' => $expiresAt->toIso8601String(),
        ], $expiresAt);
        OtpGuard::reset($cacheKey);

        Mail::to($user->email)->send(new OtpMail(
            otpCode: $otpCode,
            subjectLine: 'Your SoilNWater Login OTP',
            headline: 'Confirm your sign in',
            contextLine: 'Use the OTP below to securely complete your login to your SoilNWater account.',
        ));

        $request->session()->forget(['otp_login_unknown_email', 'otp_login_unknown_expires_at', 'otp_login_unknown_failures']);
        $request->session()->put('otp_login_user_id', $user->id);

        return $this->otpSentResponse($request);
    }

    private function otpSentResponse(Request $request): RedirectResponse|JsonResponse
    {
        $message = 'If an account exists for this email address, we have sent a one-time password (OTP) to it.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'redirect' => route('login.otp.form'),
            ]);
        }

        return redirect()
            ->route('login.otp.form')
            ->with('status', $message);
    }

    public function showOtpForm(Request $request)
    {
        $userId = $request->session()->get('otp_login_user_id');

        if (! $userId) {
            // An email with no account gets the same screen (see sendOtp)
            $unknownEmail = $request->session()->get('otp_login_unknown_email');
            if ($unknownEmail) {
                $expiresAt = (string) $request->session()->get('otp_login_unknown_expires_at');
                if ($expiresAt === '' || now()->isAfter($expiresAt)) {
                    return redirect()->route('login')->withErrors([
                        'otp' => 'OTP has expired. Please request a new code.',
                    ]);
                }

                return view('auth.otp-login', [
                    'email' => $unknownEmail,
                    'expiresAt' => $expiresAt,
                ]);
            }

            return redirect()->route('login');
        }

        $user = User::find($userId);
        if (! $user) {
            return redirect()->route('login');
        }

        $otpData = Cache::get($this->otpCacheKey($user->id));

        if (! $otpData) {
            return redirect()->route('login')->withErrors([
                'otp' => 'OTP has expired. Please request a new code.',
            ]);
        }

        return view('auth.otp-login', [
            'email' => $user->email,
            'expiresAt' => $otpData['expires_at'],
        ]);
    }

    public function verifyOtp(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'otp' => ['required', 'digits:6'],
        ]);

        $userId = $request->session()->get('otp_login_user_id');

        if (! $userId && $request->session()->has('otp_login_unknown_email')) {
            return $this->rejectUnknownEmailOtp($request);
        }

        if (! $userId) {
            $message = 'Your OTP session has expired. Please login again.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return redirect()->route('login')->withErrors([
                'otp' => $message,
            ]);
        }

        $otpData = Cache::get($this->otpCacheKey($userId));

        if (! $otpData || now()->isAfter($otpData['expires_at'])) {
            Cache::forget($this->otpCacheKey($userId));
            $message = 'OTP has expired. Please request a new code.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return redirect()->route('login')->withErrors([
                'otp' => $message,
            ]);
        }

        if (! hash_equals((string) $otpData['otp'], (string) $request->string('otp'))) {
            // After a few wrong codes the code is discarded, so it can't be guessed.
            throw ValidationException::withMessages([
                'otp' => OtpGuard::registerFailure($this->otpCacheKey($userId))
                    ? OtpGuard::TOO_MANY_FAILURES_MESSAGE
                    : 'Invalid OTP. Please try again.',
            ]);
        }

        OtpGuard::reset($this->otpCacheKey($userId));

        $user = User::find($userId);

        if (! $user) {
            Cache::forget($this->otpCacheKey($userId));
            $request->session()->forget('otp_login_user_id');
            $message = 'Your account could not be found. Please login again.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return redirect()->route('login')->withErrors([
                'email' => $message,
            ]);
        }

        $blockedResponse = $this->ensureAccountNotBlocked($request, $user);
        if ($blockedResponse) {
            Cache::forget($this->otpCacheKey($userId));
            $request->session()->forget('otp_login_user_id');

            return $blockedResponse;
        }

        $approvalResponse = $this->ensureApprovedMarketplaceAccount($request, $user);
        if ($approvalResponse) {
            Cache::forget($this->otpCacheKey($userId));
            $request->session()->forget('otp_login_user_id');

            return $approvalResponse;
        }

        $childApprovalResponse = $this->ensureApprovedChildAccount($request, $user);
        if ($childApprovalResponse) {
            Cache::forget($this->otpCacheKey($userId));
            $request->session()->forget('otp_login_user_id');

            return $childApprovalResponse;
        }

        if (($user->requiresContactVerification() || $this->isMarketplaceUser($user)) && ! $user->hasVerifiedContact()) {
            Cache::forget($this->otpCacheKey($userId));
            $request->session()->forget('otp_login_user_id');

            $message = $user->requiresContactVerification()
                ? 'Your email and phone number are not verified yet. Please verify your account first.'
                : 'Your account is approved. Please verify your email and phone number before signing in.';

            return $this->contactVerificationRequiredResponse(
                $request,
                $user,
                $message
            );
        }

        if (! $this->isMarketplaceUser($user) && ! $user->isGeneralUser() && ! $user->isStudent() && ! $user->hasVerifiedEmail()) {
            Cache::forget($this->otpCacheKey($userId));
            $request->session()->forget('otp_login_user_id');
            $message = 'Your account is not verified yet. Please verify your email before signing in.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'verification_redirect' => route('register.contact.verify.start', ['email' => $user->email]),
                ], 403);
            }

            return redirect()->route('login')->withInput([
                'verification_email' => $user->email,
            ])->withErrors([
                'email' => $message,
            ]);
        }

        Cache::forget($this->otpCacheKey($userId));
        $request->session()->forget('otp_login_user_id');

        Auth::guard('employee')->logout();
        Auth::login($user, true);

        PremiumPromptService::flashForUser($user);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Login successful.',
                'redirect' => $this->afterLoginUrl($request),
            ]);
        }

        return redirect()->intended($this->redirectPath());
    }

    public function googleLogin(Request $request): RedirectResponse
    {
        $request->session()->put('google_auth.intent', 'login');
        $request->session()->forget(['google_auth.role', 'google_auth.registration']);

        $stateToken = $this->storeGoogleAuthState([
            'intent' => 'login',
        ]);

        return Socialite::driver('google')
            ->stateless()
            ->with(['state' => $stateToken])
            ->redirect();
    }

    public function googleRegister(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', 'in:user,vendor,builder,developer,consultant,service_provider,teacher,school,college,institute,book_seller'],
            'phone_number' => ['required', 'string', 'regex:/^[0-9]{10,15}$/', 'unique:users,phone_number'],
            'whatsapp_number' => ['required', 'string', 'regex:/^[0-9]{10,15}$/'],
            'whatsapp_same_as_phone' => ['nullable', 'boolean'],
            'address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:120'],
            'pincode' => ['required', 'string', 'regex:/^[0-9]{4,10}$/'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'date_of_birth' => ['required', 'date', 'before_or_equal:'.now()->subYears(18)->toDateString()],
        ], [
            'role.required' => 'Please select a role before continuing with Google.',
            'phone_number.regex' => 'Phone number must contain only digits and be between 10 and 15 characters.',
            'phone_number.unique' => 'This phone number is already registered.',
            'whatsapp_number.regex' => 'WhatsApp number must contain only digits and be between 10 and 15 characters.',
            'pincode.regex' => 'Pincode must contain only digits and be between 4 and 10 characters.',
            'date_of_birth.before_or_equal' => 'You must be at least 18 years old to register.',
        ]);

        if (filter_var($data['whatsapp_same_as_phone'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $data['whatsapp_number'] = $data['phone_number'];
        }

        $registrationPayload = [
            'phone_number' => $data['phone_number'],
            'whatsapp_number' => $data['whatsapp_number'],
            'address' => $data['address'],
            'city' => $data['city'],
            'pincode' => $data['pincode'],
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'date_of_birth' => $data['date_of_birth'],
        ];

        $request->session()->put('google_auth.intent', 'register');
        $request->session()->put('google_auth.role', $data['role']);
        $request->session()->put('google_auth.registration', $registrationPayload);

        $stateToken = $this->storeGoogleAuthState([
            'intent' => 'register',
            'role' => $data['role'],
            'registration' => $registrationPayload,
        ]);

        return Socialite::driver('google')
            ->stateless()
            ->with(['state' => $stateToken])
            ->redirect();
    }

    public function googleCallback(Request $request): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->stateless()->user();
        } catch (\Throwable $exception) {
            return redirect()->route('login')->withErrors([
                'google' => 'Google authentication failed. Please try again.',
            ]);
        }

        $authState = $this->resolveGoogleAuthState($request);
        $intent = (string) ($authState['intent'] ?? 'login');
        $roleFromRegisterFlow = $authState['role'] ?? null;
        $registrationFromRegisterFlow = is_array($authState['registration'] ?? null)
            ? $authState['registration']
            : [];
        $email = strtolower((string) $googleUser->getEmail());

        if ($email === '') {
            return redirect()->route('login')->withErrors([
                'google' => 'Google account email is missing. Please use another login method.',
            ]);
        }

        $user = User::where('email', $email)->first();

        if ($intent === 'register' && $registrationFromRegisterFlow !== []) {
            $registrationFromRegisterFlow = $this->resolveGoogleRegistrationCoordinates($registrationFromRegisterFlow);
        }

        $createdUser = false;
        if (! $user) {
            $displayName = trim((string) ($googleUser->getName() ?: 'Google User'));
            $role = $intent === 'register' ? $roleFromRegisterFlow : 'user';
            $validRole = in_array($role, ['user', 'vendor', 'builder', 'developer', 'consultant', 'service_provider', 'teacher'], true);
            $registrationComplete = $this->googleRegistrationIsComplete($registrationFromRegisterFlow);

            if ($intent === 'register' && $validRole && $registrationComplete) {
                $user = $this->createGoogleUser($email, $displayName, $role, $registrationFromRegisterFlow);
                $createdUser = true;
            } else {
                $this->storeGooglePendingAuth(
                    $request,
                    $email,
                    $displayName,
                    $intent,
                    $validRole ? $role : 'user',
                    $registrationFromRegisterFlow
                );

                return redirect()
                    ->route('register.google.complete')
                    ->with('status', 'Your Google sign-in was successful. Please complete the required details to create your account.');
            }
        } elseif ($intent === 'register') {
            $this->applyGoogleRegistrationDetails($user, $roleFromRegisterFlow, $registrationFromRegisterFlow);
        }

        $blockedResponse = $this->ensureAccountNotBlocked($request, $user);
        if ($blockedResponse) {
            return $blockedResponse;
        }

        if ($user->requiresContactVerification() && ! $user->hasVerifiedContact()) {
            return $this->contactVerificationRequiredResponse(
                $request,
                $user,
                'Your email and phone number are not verified yet. Please verify your account to continue.'
            );
        }

        if ($this->isMarketplaceUser($user)) {
            $this->ensureMarketplaceProfile($user);

            if ($createdUser && $intent === 'register') {
                if ($user->isVendor() && $user->vendor) {
                    Mail::to($user->email)->send(VendorStatusMail::forVendor($user->vendor, 'pending'));
                } elseif ($user->isConsultant() && $user->consultant) {
                    Mail::to($user->email)->send(ConsultantStatusMail::forConsultant($user->consultant, 'pending'));
                } elseif ($user->isServiceProvider() && $user->serviceProvider) {
                    Mail::to($user->email)->send(ServiceProviderStatusMail::forServiceProvider($user->serviceProvider, 'pending'));
                } elseif ($user->isBookSeller() && $user->institute) {
                    Mail::to($user->email)->send(\App\Mail\InstituteStatusMail::forInstitute($user->institute, 'pending'));
                    PortalNotificationService::notifyAdminsOfApprovalRequest(
                        \App\Support\SchoolInstituteHelper::label($user?->role).' account',
                        $user->institute->institution_name,
                        \App\Support\SchoolInstituteHelper::adminShowRoute($user->institute)
                    );
                }
                // (teachers, schools, colleges and institutes: no approval; welcomed once they verify)
            }

            $approvalResponse = $this->ensureApprovedMarketplaceAccount($request, $user, true);
            if ($approvalResponse) {
                return $approvalResponse;
            }

            $childApprovalResponse = $this->ensureApprovedChildAccount($request, $user, true);
            if ($childApprovalResponse) {
                return $childApprovalResponse;
            }

            if (! $user->isEducator() && ! $user->hasVerifiedContact()) {
                return $this->contactVerificationRequiredResponse(
                    $request,
                    $user,
                    'Your account is approved. Please verify your email and phone number before signing in.'
                );
            }
        }

        Auth::guard('employee')->logout();
        Auth::login($user, true);

        PremiumPromptService::flashForUser($user);

        return redirect()->intended($this->redirectPath());
    }

    public function showGoogleCompleteProfile(Request $request): RedirectResponse|\Illuminate\View\View
    {
        $pending = $this->pullGooglePendingAuth($request);

        if (! $pending) {
            return redirect()->route('login')->withErrors([
                'google' => 'Your Google sign-in session has expired. Please try again.',
            ]);
        }

        $email = strtolower((string) $pending['email']);

        if (User::where('email', $email)->exists()) {
            $request->session()->forget('google_pending_auth');

            return redirect()->route('login')->with('status', 'An account with this Google email already exists. Please sign in.');
        }

        $registration = is_array($pending['registration'] ?? null) ? $pending['registration'] : [];

        return view('auth.google-complete-profile', [
            'email' => $email,
            'fullname' => old('fullname', (string) ($pending['name'] ?? '')),
            'role' => old('role', (string) ($pending['role'] ?? 'user')),
            'whatsappNumber' => old('whatsapp_number', (string) ($registration['whatsapp_number'] ?? '')),
            'address' => old('address', (string) ($registration['address'] ?? '')),
            'city' => old('city', (string) ($registration['city'] ?? '')),
            'pincode' => old('pincode', (string) ($registration['pincode'] ?? '')),
            'latitude' => old('latitude', (string) ($registration['latitude'] ?? '')),
            'longitude' => old('longitude', (string) ($registration['longitude'] ?? '')),
            'dateOfBirth' => old('date_of_birth', (string) ($registration['date_of_birth'] ?? '')),
        ]);
    }

    public function storeGoogleCompleteProfile(Request $request): RedirectResponse
    {
        $pending = $this->pullGooglePendingAuth($request);

        if (! $pending) {
            return redirect()->route('login')->withErrors([
                'google' => 'Your Google sign-in session has expired. Please try again.',
            ]);
        }

        $sessionEmail = strtolower((string) $pending['email']);

        $data = $request->validate([
            'email' => ['required', 'email', Rule::in([$sessionEmail])],
            'fullname' => ['required', 'string', 'max:255'],
            'whatsapp_number' => ['required', 'string', 'regex:/^[0-9]{10,15}$/'],
            'address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:120'],
            'pincode' => ['required', 'string', 'regex:/^[0-9]{4,10}$/'],
            'role' => ['required', 'in:user,vendor,builder,developer,consultant,service_provider,teacher,school,college,institute,book_seller'],
            'pan_number' => ['nullable', 'required_if:role,vendor,consultant,service_provider,school,college,institute,book_seller', 'string', 'max:20'],
            'has_gst' => ['nullable', 'required_if:role,vendor,consultant,service_provider,school,college,institute,book_seller', 'in:0,1'],
            'gst_number' => ['nullable', 'required_if:has_gst,1', 'string', 'max:20'],
            'government_certificate_number' => ['nullable', 'string', 'max:100'],
            'profile_image' => ['nullable', 'required_if:role,user,vendor,consultant,service_provider,teacher,school,college,institute,book_seller', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'date_of_birth' => ['required', 'date', 'before_or_equal:'.now()->subYears(18)->toDateString()],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'accept_terms' => ['accepted'],
        ], [
            'whatsapp_number.regex' => 'WhatsApp number must contain only digits and be between 10 and 15 characters.',
            'pincode.regex' => 'Pincode must contain only digits and be between 4 and 10 characters.',
            'pan_number.required_if' => 'PAN number is required for vendor, consultant, and service registrations.',
            'has_gst.required_if' => 'Please select whether you have a GST number.',
            'gst_number.required_if' => 'GST number is required when you select yes for GST.',
            'profile_image.required_if' => 'A profile image is required for user, vendor, consultant, service, and teacher / tutor registrations.',
            'date_of_birth.before_or_equal' => 'You must be at least 18 years old to register.',
            'accept_terms.accepted' => 'Please accept the terms and conditions to continue.',
        ]);

        if (User::where('email', $sessionEmail)->exists()) {
            $request->session()->forget('google_pending_auth');

            return redirect()->route('login')->with('status', 'An account with this Google email already exists. Please sign in.');
        }

        $registrationPayload = [
            // (the phone number given before Google, which the verification code goes to)
            'phone_number' => $pending['registration']['phone_number'] ?? null,
            'whatsapp_number' => $data['whatsapp_number'],
            'address' => $data['address'],
            'city' => $data['city'],
            'pincode' => $data['pincode'],
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'date_of_birth' => $data['date_of_birth'],
        ];

        $registrationPayload = $this->resolveGoogleRegistrationCoordinates($registrationPayload);

        $user = $this->createGoogleUser($sessionEmail, $data['fullname'], $data['role'], $registrationPayload);
        $request->session()->forget('google_pending_auth');

        if ($user->isGeneralUser() && $request->hasFile('profile_image')) {
            $user->forceFill([
                'profile_image' => UserFileUploader::storeImage($request->file('profile_image'), 'profiles'),
            ])->save();
        }

        $vendor = null;
        $consultant = null;
        $serviceProvider = null;
        $institute = null;
        $educator = null;

        if ($user->isVendor()) {
            $vendor = \App\Services\VendorRegistrationService::createProfileForUser($user, $request->only([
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

        if ($user->isConsultant()) {
            $consultant = \App\Services\ConsultantRegistrationService::createProfileForUser($user, $request->only([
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

        if ($user->isServiceProvider()) {
            $serviceProvider = \App\Services\ServiceProviderRegistrationService::createProfileForUser($user, $request->only([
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

        if ($user->isSchoolOrInstitute()) {
            $institute = \App\Services\InstituteRegistrationService::createProfileForUser($user, $request->only([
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

        if ($user->isEducator()) {
            $educator = \App\Services\EducatorRegistrationService::createProfileForUser($user, $request->only([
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

        // Teachers / tutors, schools, colleges and institutes: no admin approval; they verify their
        // email and phone, then their account opens on their dashboard
        if (\App\Support\EducationOnboarding::applies($user) && filled($user->phone_number)) {
            return redirect()
                ->route('register.contact.verify.start', ['email' => $user->email])
                ->with('status', 'Registration successful. Please verify your email and phone number with the OTPs we sent.');
        }

        if ($user->isGeneralUser()) {
            Auth::guard('employee')->logout();
            Auth::login($user, true);
            PremiumPromptService::flashForUser($user);

            return redirect()->intended($this->redirectPath());
        }

        if ($vendor || $consultant || $serviceProvider || $institute) {
            if ($vendor) {
                Mail::to($user->email)->send(VendorStatusMail::forVendor($vendor, 'pending'));
                $message = 'Thank you for registering. Your vendor profile is under observation. Admin will check and approve it soon.';
                PortalNotificationService::notifyAdminsOfApprovalRequest('Vendor account', $vendor->company_name, route('admin.vendors.show', $vendor));
            } elseif ($institute) {
                Mail::to($user->email)->send(\App\Mail\InstituteStatusMail::forInstitute($institute, 'pending'));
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

            return redirect()->route('login')->with('status', $message);
        }

        return redirect()->route('login')->with('status', 'Your account has been created. Please sign in to continue.');
    }

    /**
     * OTP check for an email with no account: behaves like a wrong code for a real
     * account (same messages, same expiry, same attempt limit) and never succeeds.
     */
    private function rejectUnknownEmailOtp(Request $request): RedirectResponse|JsonResponse
    {
        $expiresAt = (string) $request->session()->get('otp_login_unknown_expires_at');

        if ($expiresAt === '' || now()->isAfter($expiresAt)) {
            $request->session()->forget(['otp_login_unknown_email', 'otp_login_unknown_expires_at', 'otp_login_unknown_failures']);
            $message = 'OTP has expired. Please request a new code.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return redirect()->route('login')->withErrors(['otp' => $message]);
        }

        $failures = (int) $request->session()->get('otp_login_unknown_failures', 0) + 1;
        $request->session()->put('otp_login_unknown_failures', $failures);

        if ($failures >= OtpGuard::MAX_FAILED_ATTEMPTS) {
            $request->session()->put('otp_login_unknown_expires_at', now()->subSecond()->toIso8601String());
        }

        throw ValidationException::withMessages([
            'otp' => $failures >= OtpGuard::MAX_FAILED_ATTEMPTS
                ? OtpGuard::TOO_MANY_FAILURES_MESSAGE
                : 'Invalid OTP. Please try again.',
        ]);
    }

    public function resendVerification(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::where('email', $data['email'])->first();

        // Same answer whether or not the address is registered (or already verified).
        $message = 'If this email belongs to an account that still needs verification, a new verification email is on its way. Already verified? Just sign in.';

        if (! $user || $user->hasVerifiedEmail()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $message]);
            }

            return redirect()->route('login')->with('status', $message);
        }

        $user->sendEmailVerificationNotification();

        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return redirect()->route('login')->with('status', $message);
    }

    public function username(): string
    {
        return 'login';
    }

    protected function validateLogin(Request $request): void
    {
        // An email address, or the phone number (an account the admin added without an email)
        $request->validate([
            'login' => ['required', 'string', function (string $attribute, mixed $value, \Closure $fail): void {
                if ($this->loginPhoneNumber((string) $value) === null && ! filter_var(trim((string) $value), FILTER_VALIDATE_EMAIL)) {
                    $fail('Please enter a valid email address or phone number.');
                }
            }],
            'password' => ['required', 'string'],
        ]);
    }

    protected function credentials(Request $request): array
    {
        $login = (string) $request->input('login');
        $phone = $this->loginPhoneNumber($login);

        return $phone !== null
            ? ['phone_number' => $phone, 'password' => $request->input('password')]
            : ['email' => strtolower(trim($login)), 'password' => $request->input('password')];
    }

    /** The digits of a phone number typed to sign in (spaces, dashes and a leading + allowed), else null. */
    private function loginPhoneNumber(string $login): ?string
    {
        $login = trim($login);
        if ($login === '' || ! preg_match('/^\+?[0-9\s\-()]{10,20}$/', $login)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $login);

        // "+91 98…" typed for a number saved without the country code
        if (strlen($digits) === 12 && str_starts_with($digits, '91') && ! User::where('phone_number', $digits)->exists()) {
            $digits = substr($digits, 2);
        }

        return strlen($digits) >= 10 && strlen($digits) <= 15 ? $digits : null;
    }

    private function findUserByLogin(string $login): ?User
    {
        return User::where('email', strtolower(trim($login)))->first();
    }

    private function sendLoginOtpToPhone(string $phoneNumber, string $otpCode): void
    {
       try {
            $apikey   = config('services.message.api_key');
            $username = config('services.message.username');
            $sender   = config('services.message.sender');
            $smstype  = config('services.message.smstype');
            $peid     = config('services.message.peid');

            $message = "Verification OTP Your login verification code is {$otpCode} This code is valid for 5 minutes. Do not share it with anyone. – Annuvedant Team";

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

    private function contactVerificationRequiredResponse(Request $request, User $user, string $message, ?string $login = null): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'verification_redirect' => route('register.contact.verify.start', ['email' => $user->email]),
            ], 403);
        }

        return redirect()
            ->route('register.contact.verify.start', ['email' => $user->email])
            ->withInput([
                'login' => $login ?? $user->email,
                'verification_email' => $user->email,
            ])
            ->with('status', $message);
    }

    private function ensureAccountNotBlocked(Request $request, User $user, bool $logout = false): RedirectResponse|JsonResponse|null
    {
        // (an associate book seller is managed by the admin and has no login)
        $isAssociate = $user->isAssociateBookSeller();
        if (! $user->isBlocked() && ! $isAssociate) {
            return null;
        }

        if ($logout) {
            Auth::logout();
        }

        $message = $isAssociate
            ? 'This book seller account is managed by SoilnWater and cannot sign in. Please contact support.'
            : 'Your account has been blocked by the admin. Please contact support for assistance.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 403);
        }

        return redirect()->route('login')->withErrors(['email' => $message]);
    }

    private function ensureApprovedChildAccount(Request $request, User $user, bool $logout = false): RedirectResponse|JsonResponse|null
    {
        if (! $user->isParentManagedChild()) {
            return null;
        }

        $message = 'Child profiles cannot sign in directly. Please ask your parent to sign in and select your profile from the parent dashboard.';

        if ($logout) {
            Auth::logout();
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 403);
        }

        return redirect()->route('login')->withErrors(['email' => $message]);
    }

    private function ensureApprovedMarketplaceAccount(Request $request, User $user, bool $logout = false): RedirectResponse|JsonResponse|null
    {
        if (! $this->isMarketplaceUser($user)) {
            return null;
        }

        $this->ensureMarketplaceProfile($user);

        // Teachers / tutors, schools, colleges and institutes need no admin approval: once their
        // email and phone are verified their profile is approved (also one still pending from before);
        // not verified yet, the checks after this send them to verify. (One the admin rejected stays out.)
        if (\App\Support\EducationOnboarding::applies($user) && ! \App\Support\EducationOnboarding::isRejected($user)) {
            if ($user->hasVerifiedContact() && \App\Support\EducationOnboarding::activate($user)) {
                $user->load(['educator', 'institute']);
            }

            return null;
        }

        $message = null;
        if ($user->isVendor() && ! $user->vendor?->isApproved()) {
            $message = $user->vendor?->isRejected()
                ? 'Your vendor account has been rejected by the admin. Please contact support for more information.'
                : 'Your vendor account is pending admin approval. You will be able to log in once approved.';
        } elseif ($user->isConsultant() && ! $user->consultant?->isApproved()) {
            $message = $user->consultant?->isRejected()
                ? 'Your consultant account has been rejected by the admin. Please contact support for more information.'
                : 'Your consultant account is pending admin approval. You will be able to log in once approved.';
        } elseif ($user->isServiceProvider() && ! $user->serviceProvider?->isApproved()) {
            $message = $user->serviceProvider?->isRejected()
                ? 'Your service account has been rejected by the admin. Please contact support for more information.'
                : 'Your service account is pending admin approval. You will be able to log in once approved.';
        } elseif ($user->isEducator() && ! $user->educator?->isApproved()) {
            $message = $user->educator?->isRejected()
                ? 'Your '.$user->educator->roleLabel().' account has been rejected by the admin. Please contact support for more information.'
                : 'Your '.$user->educator->roleLabel().' account is pending admin approval. You will be able to log in once approved.';
        } elseif ($user->isSchoolOrInstitute() && ! $user->institute?->isApproved()) {
            $message = $user->institute?->isRejected()
                ? 'Your '.strtolower(\App\Support\SchoolInstituteHelper::label($user?->role)).' account has been rejected by the admin. Please contact support for more information.'
                : 'Your '.strtolower(\App\Support\SchoolInstituteHelper::label($user?->role)).' account is pending admin approval. You will be able to log in once approved.';
        }

        if (! $message) {
            return null;
        }

        if ($logout) {
            Auth::logout();
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 403);
        }

        return redirect()->route('login')->withErrors(['email' => $message]);
    }

    private function ensureMarketplaceProfile(User $user): void
    {
        if ($user->isVendor() && ! $user->vendor) {
            \App\Services\VendorRegistrationService::createProfileForUser($user);
            $user->load('vendor');
        }

        if ($user->isConsultant() && ! $user->consultant) {
            \App\Services\ConsultantRegistrationService::createProfileForUser($user);
            $user->load('consultant');
        }

        if ($user->isServiceProvider() && ! $user->serviceProvider) {
            \App\Services\ServiceProviderRegistrationService::createProfileForUser($user);
            $user->load('serviceProvider');
        }

        if ($user->isEducator() && ! $user->educator) {
            \App\Services\EducatorRegistrationService::createProfileForUser($user);
            $user->load('educator');
        }

        if ($user->isSchoolOrInstitute() && ! $user->institute) {
            \App\Services\InstituteRegistrationService::createProfileForUser($user);
            $user->load('institute');
        }
    }

    private function isMarketplaceUser(User $user): bool
    {
        return $user->isVendor() || $user->isConsultant() || $user->isServiceProvider() || $user->isEducator() || $user->isSchoolOrInstitute();
    }

    private function otpCacheKey(int $userId): string
    {
        return 'login_otp_'.$userId;
    }

    private function googleAuthCacheKey(string $token): string
    {
        return 'google_auth_state_'.$token;
    }

    private function storeGoogleAuthState(array $payload): string
    {
        $stateToken = str()->random(64);
        Cache::put($this->googleAuthCacheKey($stateToken), $payload, now()->addMinutes(20));

        return $stateToken;
    }

    private function resolveGoogleAuthState(Request $request): array
    {
        $stateToken = (string) $request->query('state', '');

        if ($stateToken !== '') {
            $cached = Cache::pull($this->googleAuthCacheKey($stateToken));
            if (is_array($cached) && $cached !== []) {
                return $cached;
            }
        }

        return [
            'intent' => $request->session()->pull('google_auth.intent', 'login'),
            'role' => $request->session()->pull('google_auth.role'),
            'registration' => $request->session()->pull('google_auth.registration', []),
        ];
    }

    private function googleRegistrationIsComplete(array $registration): bool
    {
        return isset(
            $registration['whatsapp_number'],
            $registration['address'],
            $registration['city'],
            $registration['pincode'],
            $registration['date_of_birth']
        );
    }

    private function storeGooglePendingAuth(Request $request, string $email, string $name, string $intent, ?string $role, array $registration): void
    {
        $request->session()->put('google_pending_auth', [
            'email' => strtolower($email),
            'name' => $name,
            'intent' => $intent,
            'role' => $role,
            'registration' => $registration,
        ]);
    }

    private function pullGooglePendingAuth(Request $request): ?array
    {
        $pending = $request->session()->get('google_pending_auth');

        if (! is_array($pending) || empty($pending['email'])) {
            return null;
        }

        return $pending;
    }

    private function createGoogleUser(string $email, string $displayName, string $role, array $registration, ?string $phoneNumber = null): User
    {
        return User::create([
            'name' => $displayName,
            'full_name' => $displayName,
            'email' => strtolower($email),
            'phone_number' => $registration['phone_number'] ?? $phoneNumber,
            'whatsapp_number' => $registration['whatsapp_number'] ?? null,
            'address' => $registration['address'] ?? null,
            'city' => $registration['city'] ?? null,
            'pincode' => $registration['pincode'] ?? null,
            'latitude' => $registration['latitude'] ?? null,
            'longitude' => $registration['longitude'] ?? null,
            'role' => $role,
            'date_of_birth' => $registration['date_of_birth'] ?? null,
            'password' => Hash::make(str()->random(40)),
            'email_verified_at' => now(),
        ]);
    }

    private function applyGoogleRegistrationDetails(User $user, ?string $role, array $details): void
    {
        if ($details === [] || ! isset($details['whatsapp_number'], $details['address'], $details['city'], $details['pincode'], $details['date_of_birth'])) {
            return;
        }

        $details = $this->resolveGoogleRegistrationCoordinates($details);

        $fill = [
            'whatsapp_number' => $details['whatsapp_number'],
            'address' => $details['address'],
            'city' => $details['city'],
            'pincode' => $details['pincode'],
            'date_of_birth' => $details['date_of_birth'],
        ];

        if (isset($details['latitude'], $details['longitude'])) {
            $fill['latitude'] = $details['latitude'];
            $fill['longitude'] = $details['longitude'];
        }

        if (in_array($role, ['user', 'vendor', 'builder', 'developer', 'consultant', 'service_provider', 'teacher'], true)) {
            $fill['role'] = $role;
        }

        $user->forceFill($fill)->save();
    }

    private function resolveGoogleRegistrationCoordinates(array $details): array
    {
        if (filled($details['latitude'] ?? null) && filled($details['longitude'] ?? null)) {
            return $details;
        }

        $coordinates = GoogleGeocoder::coordinatesForAddress(
            (string) ($details['address'] ?? ''),
            isset($details['city']) ? (string) $details['city'] : null,
            isset($details['pincode']) ? (string) $details['pincode'] : null,
        );

        if ($coordinates['latitude'] !== null && $coordinates['longitude'] !== null) {
            $details['latitude'] = $coordinates['latitude'];
            $details['longitude'] = $coordinates['longitude'];
        }

        return $details;
    }
}

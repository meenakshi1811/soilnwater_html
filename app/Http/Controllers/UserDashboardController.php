<?php

namespace App\Http\Controllers;

use App\Mail\ParentProfileStatusMail;
use App\Services\ConsultantRegistrationService;
use App\Services\ParentRegistrationService;
use App\Services\PortalNotificationService;
use App\Services\ServiceProviderRegistrationService;
use App\Services\VendorRegistrationService;
use App\Support\UserFileUploader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class UserDashboardController extends Controller
{
    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $id = max(1, (int) $user->id);

        // Placeholder metrics until dedicated ad / offer / product tables exist (per-account seed).
        $totalAds = (int) (($id * 3) % 24);
        $totalOffers = (int) (($id * 2) % 18);
        $totalProducts = (int) (($id * 5) % 32);

        return view('backend.user-dashboard', compact(
            'user',
            'totalAds',
            'totalOffers',
            'totalProducts'
        ));
    }

    public function editProfile(Request $request): View
    {
        return view('backend.user-profile', [
            'user' => $request->user()->loadMissing('childProfile'),
        ]);
    }

    public function convertToParent(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();

        if (! $user->canShowAccountGrowthOptions()) {
            $message = 'Only general user accounts can create a parent profile.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return redirect()->route('home')->with('status', $message);
        }

        if ($user->hasPendingOrApprovedParentProfile()) {
            $message = 'You already have a parent profile that is pending or approved.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return redirect()->route('user.profile.edit')->with('status', $message);
        }

        $parentProfile = null;

        DB::transaction(function () use ($user, &$parentProfile): void {
            $user->forceFill(['role' => 'parent'])->save();

            $parentProfile = ParentRegistrationService::createProfileForUser($user->fresh(), [
                'converted_from_user' => true,
            ]);
            $parentProfile->forceFill([
                'status' => 'pending',
                'is_enabled' => false,
                'approved_at' => null,
                'approved_by' => null,
                'rejection_reason' => null,
            ])->save();
        });

        $parentProfile = $parentProfile?->fresh(['user']);
        $displayName = ParentRegistrationService::displayName($user);

        if ($parentProfile) {
            PortalNotificationService::notifyAdminsOfApprovalRequest(
                'Parent profile',
                $displayName,
                route('admin.parent-profiles.index')
            );

            if ($user->email) {
                Mail::to($user->email)->send(ParentProfileStatusMail::forProfile($parentProfile, 'pending'));
            }
        }

        $message = 'Your parent profile has been created and sent to admin for approval.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'redirect' => route('parent.pending'),
            ]);
        }

        return redirect()->route('parent.pending')->with('status', $message);
    }

    public function convertToVendor(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();

        if (! $user->canShowAccountGrowthOptions()) {
            $message = 'Only general user accounts can be converted to vendor accounts.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return redirect()->route('home')->with('status', $message);
        }

        DB::transaction(function () use ($user): void {
            $user->forceFill(['role' => 'vendor'])->save();

            $vendor = VendorRegistrationService::createProfileForUser($user->fresh(), [
                'profile_image_path' => $user->profile_image,
                'converted_from_user' => true,
            ]);
            $vendor->forceFill([
                'status' => 'pending',
                'approved_at' => null,
                'approved_by' => null,
            ])->save();
        });

        $message = 'Your profile has been converted to a vendor account and sent to admin for approval.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'redirect' => route('vendor.pending'),
            ]);
        }

        return redirect()->route('vendor.pending')->with('status', $message);
    }

    public function convertToConsultant(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();

        if (! $user->canShowAccountGrowthOptions()) {
            $message = 'Only general user accounts can be converted to consultant accounts.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return redirect()->route('home')->with('status', $message);
        }

        DB::transaction(function () use ($user): void {
            $user->forceFill(['role' => 'consultant'])->save();

            $consultant = ConsultantRegistrationService::createProfileForUser($user->fresh(), [
                'profile_image_path' => $user->profile_image,
                'converted_from_user' => true,
            ]);
            $consultant->forceFill([
                'status' => 'pending',
                'approved_at' => null,
                'approved_by' => null,
            ])->save();
        });

        $message = 'Your profile has been converted to a consultant account and sent to admin for approval.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'redirect' => route('consultant.pending'),
            ]);
        }

        return redirect()->route('consultant.pending')->with('status', $message);
    }

    public function convertToServiceProvider(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();

        if (! $user->canShowAccountGrowthOptions()) {
            $message = 'Only general user accounts can be converted to service provider accounts.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return redirect()->route('home')->with('status', $message);
        }

        DB::transaction(function () use ($user): void {
            $user->forceFill(['role' => 'service_provider'])->save();

            $serviceProvider = ServiceProviderRegistrationService::createProfileForUser($user->fresh(), [
                'profile_image_path' => $user->profile_image,
                'converted_from_user' => true,
            ]);
            $serviceProvider->forceFill([
                'status' => 'pending',
                'approved_at' => null,
                'approved_by' => null,
            ])->save();
        });

        $message = 'Your profile has been converted to a service provider account and sent to admin for approval.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'redirect' => route('service_provider.pending'),
            ]);
        }

        return redirect()->route('service_provider.pending')->with('status', $message);
    }

    public function updateProfile(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();

        $rules = array_merge([
            'name' => ['required', 'string', 'max:255'],
            'whatsapp_number' => ['required', 'string', 'regex:/^[0-9]{10,15}$/'],
            'address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'pincode' => ['required', 'string', 'regex:/^[0-9]{4,10}$/'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'profile_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ], \App\Support\ProfilePhoneNumbers::validationRules());

        if ($user->isStudent()) {
            $rules['date_of_birth'] = ['nullable', 'date'];
        } else {
            $rules['date_of_birth'] = ['required', 'date', 'before_or_equal:'.now()->subYears(18)->toDateString()];
        }

        // (a student's study details: class, board, school, subjects)
        if ($user->isSelfRegisteredStudent()) {
            $rules += [
                'student_class_grade' => ['nullable', 'string', 'max:100'],
                'student_board' => ['nullable', 'string', 'max:100'],
                'student_school_name' => ['nullable', 'string', 'max:255'],
                'student_subjects' => ['nullable', 'string', 'max:500'],
            ];
        }

        $validated = $request->validate($rules, array_merge([
            'whatsapp_number.regex' => 'WhatsApp number must contain only digits and be between 10 and 15 characters.',
            'pincode.regex' => 'Pincode must contain only digits and be between 4 and 10 characters.',
            'date_of_birth.before_or_equal' => 'You must be at least 18 years old.',
        ], \App\Support\ProfilePhoneNumbers::validationMessages()));

        $phoneNumbers = \App\Support\ProfilePhoneNumbers::normalize($validated['phone_numbers']);
        $phoneChanged = \App\Support\ProfilePhoneNumbers::applyToUser($user, $phoneNumbers);

        $user->name = $validated['name'];
        $user->full_name = $validated['name'];
        $user->whatsapp_number = $validated['whatsapp_number'];
        $user->address = $validated['address'];
        $user->city = $validated['city'];
        $user->state = $validated['state'] ?? null;
        $user->pincode = $validated['pincode'];
        $user->latitude = $validated['latitude'] ?? null;
        $user->longitude = $validated['longitude'] ?? null;

        if (! $user->isStudent()) {
            $user->date_of_birth = $validated['date_of_birth'];
        }

        if ($user->isSelfRegisteredStudent()) {
            $user->student_details = [
                'class_grade' => trim((string) ($validated['student_class_grade'] ?? '')) ?: null,
                'board' => trim((string) ($validated['student_board'] ?? '')) ?: null,
                'school_name' => trim((string) ($validated['student_school_name'] ?? '')) ?: null,
                'subjects' => array_values(array_unique(array_filter(array_map(
                    'trim',
                    explode(',', (string) ($validated['student_subjects'] ?? ''))
                ), fn (string $subject) => $subject !== ''))),
            ];
        }

        if ($phoneChanged) {
            $user->phone_verified_at = null;
        }

        if ($request->hasFile('profile_image')) {
            UserFileUploader::deleteIfExists($user->profile_image);
            $user->profile_image = UserFileUploader::storeImage($request->file('profile_image'), 'profiles');
        }

        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        if ($phoneChanged) {
            $message = 'You need to verify the number before continuing. Please login again to verify your phone number.';

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'redirect' => route('login'),
                ]);
            }

            return redirect()->route('login')->with('status', $message);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Profile updated successfully.',
            ]);
        }

        return redirect()
            ->route('user.profile.edit')
            ->with('status', 'Profile updated successfully.');
    }
}

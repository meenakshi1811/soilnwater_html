<?php

namespace App\Http\Controllers\BookSeller;

use App\Http\Controllers\Controller;
use App\Models\Institute;
use App\Models\User;
use App\Support\InstituteFileUploader;
use App\Support\ManagedInstitute;
use App\Support\ProfilePhoneNumbers;
use App\Support\SchoolInstituteHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * A book seller's shop details (an institutes row, as for schools, but only the fields a shop
 * needs: no board, classes, gallery or public page). Also used by an admin from Book Sellers.
 */
class BookSellerProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $institute = ManagedInstitute::current($request);
        abort_unless($institute, 404);
        $user = ManagedInstitute::owner($request);

        return view('backend.institute.book-seller.profile', [
            'institute' => $institute,
            'user' => $user,
            'sellerTypes' => SchoolInstituteHelper::institutionTypeOptions('book_seller'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var Institute $institute */
        $institute = ManagedInstitute::current($request);
        abort_unless($institute, 404);
        $user = ManagedInstitute::owner($request);
        $byAdmin = ManagedInstitute::fromAdmin($request) !== null;

        $validated = $request->validate([
            'institution_name' => ['required', 'string', 'max:255'],
            'contact_person' => ['required', 'string', 'max:255'],
            'institution_type' => ['required', 'string', Rule::in(array_keys(SchoolInstituteHelper::institutionTypeOptions('book_seller')))],
            'tagline' => ['nullable', 'string', 'max:255'],
            'about' => ['nullable', 'string', 'max:5000'],
            'phone' => ['required', 'string', 'regex:/^[0-9]{10,15}$/'],
            'whatsapp_number' => ['nullable', 'string', 'regex:/^[0-9]{10,15}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'website_url' => ['nullable', 'url', 'max:500'],
            'address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:120'],
            'state' => ['required', 'string', 'max:120'],
            'pincode' => ['required', 'string', 'regex:/^[0-9]{4,10}$/'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'gst_number' => ['nullable', 'string', 'max:20'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ], [
            'institution_name.required' => 'Please enter your shop or seller name.',
            'contact_person.required' => 'Please enter the contact person name.',
            'institution_type.required' => 'Please choose what you sell.',
            'phone.regex' => 'Phone number must contain only digits and be between 10 and 15 characters.',
            'whatsapp_number.regex' => 'WhatsApp number must contain only digits and be between 10 and 15 characters.',
            'pincode.regex' => 'Pincode must contain only digits and be between 4 and 10 characters.',
        ]);

        $logo = $institute->logo;
        if ($request->hasFile('logo')) {
            InstituteFileUploader::deleteIfExists($institute->logo);
            $logo = InstituteFileUploader::storeImage($request->file('logo'), 'logos');
        }

        // The phone edited here is the main one; any other saved numbers stay
        $phones = $institute->phoneNumbersList();
        $phones[0] = $validated['phone'];
        $phones = ProfilePhoneNumbers::normalize($phones);

        // (an admin keeps the address they chose; the seller's follows the name)
        $slug = $byAdmin && filled($institute->slug)
            ? $institute->slug
            : Institute::generateUniqueSlug($validated['institution_name'], $institute->id);

        $institute->update([
            'institution_name' => $validated['institution_name'],
            'display_name' => $validated['institution_name'],
            'contact_person' => $validated['contact_person'],
            'slug' => $slug,
            'institution_type' => $validated['institution_type'],
            'tagline' => $validated['tagline'] ?? null,
            'about' => $validated['about'] ?? null,
            'logo' => $logo,
            'phone' => ProfilePhoneNumbers::primary($phones),
            'phone_numbers' => $phones,
            'whatsapp' => $validated['whatsapp_number'] ?? null,
            // (never an associate account's made-up email)
            'email' => $validated['email'] ?? (User::isPlaceholderEmail($user?->email) ? null : $user?->email),
            'website_url' => $validated['website_url'] ?? null,
            'address' => $validated['address'],
            'city' => $validated['city'],
            'state' => $validated['state'],
            'pincode' => $validated['pincode'],
            'latitude' => $validated['latitude'] ?? $institute->latitude,
            'longitude' => $validated['longitude'] ?? $institute->longitude,
            'gst_number' => $validated['gst_number'] ?? null,
        ]);

        if ($user) {
            // (an associate seller's account never signs in: it takes the shop's phone and email
            // only when no other account has them, else the phone stays on the shop only)
            $phoneChanged = $institute->is_associate ? false : ProfilePhoneNumbers::applyToUser($user, $phones);
            $userUpdate = [
                'name' => $validated['institution_name'],
                'full_name' => $validated['institution_name'],
                'whatsapp_number' => $validated['whatsapp_number'] ?? $user->whatsapp_number,
                'address' => $validated['address'],
                'city' => $validated['city'],
                'pincode' => $validated['pincode'],
            ];
            if ($institute->is_associate) {
                $freePhone = User::freePhoneNumber($validated['phone'], $user->id);
                if ($freePhone !== null) {
                    $userUpdate['phone_number'] = $freePhone;
                }
                if (filled($validated['email'] ?? null)
                    && Str::lower($validated['email']) !== Str::lower((string) $user->email)) {
                    $email = User::associateSellerEmail($validated['email'], $user->id);
                    if (! User::isPlaceholderEmail($email)) {
                        $userUpdate['email'] = $email;
                    }
                }
            }
            if ($phoneChanged && ! $byAdmin) {
                $userUpdate['phone_verified_at'] = null;
            }
            if (filled($validated['password'] ?? null) && ! $institute->is_associate) {
                $userUpdate['password'] = Hash::make($validated['password']);
            }
            if ($request->hasFile('logo')) {
                $userUpdate['profile_image'] = $logo;
            }
            $user->update($userUpdate);
        }

        return redirect()->to($byAdmin
            ? ManagedInstitute::adminRoute($institute, 'profile.edit')
            : $request->user()->portalRoute('profile.edit'))->with('status', 'Shop profile updated successfully.');
    }
}

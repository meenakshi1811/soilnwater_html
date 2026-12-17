<?php

namespace App\Http\Controllers\Admin;

use App\Models\Institute;
use App\Models\User;
use App\Support\AuthActor;
use App\Support\InstituteFileUploader;
use App\Support\SchoolInstituteHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Book sellers: shops and individual sellers who list books, uniforms and
 * stationery in Edu Exchange. They have an institutes row like schools, but
 * no public profile page; their "page" is Edu Exchange filtered to their items.
 *
 * Associate book sellers are added here by the admin: they have no login, and the admin posts
 * their listings (Manage > Books & Uniforms), which show in Edu Exchange straight away.
 */
class BookSellerController extends InstituteController
{
    protected string $ownerRole = 'book_seller';

    protected string $adminRoutePrefix = 'admin.book-sellers';

    protected string $portalRoutePrefix = 'book-seller';

    protected string $publicRouteName = 'edu-exchange.index';

    protected string $entityLabel = 'Book Seller';

    protected string $accountLabel = 'Book Seller account';

    protected string $createAccountRole = 'book_seller';

    /** An associate book seller, added by the admin (approved, without a login) */
    public function storeAssociate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'institution_name' => ['required', 'string', 'max:255'],
            'contact_person' => ['required', 'string', 'max:255'],
            'institution_type' => ['required', 'string', Rule::in(array_keys(SchoolInstituteHelper::institutionTypeOptions('book_seller')))],
            'phone' => ['required', 'string', 'regex:/^[0-9]{10,15}$/'],
            'whatsapp' => ['nullable', 'string', 'regex:/^[0-9]{10,15}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:120'],
            'state' => ['required', 'string', 'max:120'],
            'pincode' => ['required', 'string', 'regex:/^[0-9]{4,10}$/'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'about' => ['nullable', 'string', 'max:5000'],
            'gst_number' => ['nullable', 'string', 'max:20'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'institution_name.required' => 'Please enter the shop or seller name.',
            'contact_person.required' => 'Please enter the contact person name.',
            'phone.regex' => 'Phone number must contain only digits and be between 10 and 15 characters.',
            'whatsapp.regex' => 'WhatsApp number must contain only digits and be between 10 and 15 characters.',
            'pincode.regex' => 'Pincode must contain only digits and be between 4 and 10 characters.',
        ]);

        $logo = $request->hasFile('logo')
            ? InstituteFileUploader::storeImage($request->file('logo'), 'logos')
            : null;

        $institute = DB::transaction(function () use ($validated, $logo): Institute {
            // The account behind it, which never signs in (an unknown random password). It gets the
            // shop's email and phone when no other account has them; otherwise a made-up email (the
            // users table needs one) and no phone. The seller profile always keeps the shop's own.
            $user = User::query()->create([
                'name' => $validated['institution_name'],
                'full_name' => $validated['institution_name'],
                'email' => User::associateSellerEmail($validated['email'] ?? null),
                'phone_number' => User::freePhoneNumber($validated['phone']),
                'password' => Hash::make(Str::random(48)),
                'role' => 'book_seller',
                'whatsapp_number' => $validated['whatsapp'] ?? null,
                'address' => $validated['address'],
                'city' => $validated['city'],
                'pincode' => $validated['pincode'],
                'profile_image' => $logo,
                'email_verified_at' => now(),
                'phone_verified_at' => now(),
            ]);
            $user->forceFill(['is_active' => true, 'is_blocked' => false])->save();

            return Institute::query()->create([
                'user_id' => $user->id,
                'institution_name' => $validated['institution_name'],
                'display_name' => $validated['institution_name'],
                'contact_person' => $validated['contact_person'],
                'slug' => Institute::generateUniqueSlug($validated['institution_name']),
                'institution_type' => $validated['institution_type'],
                'tagline' => $validated['tagline'] ?? null,
                'about' => $validated['about'] ?? null,
                'logo' => $logo,
                'phone' => $validated['phone'],
                'phone_numbers' => [$validated['phone']],
                'whatsapp' => $validated['whatsapp'] ?? null,
                'email' => $validated['email'] ?? null,
                'address' => $validated['address'],
                'city' => $validated['city'],
                'state' => $validated['state'],
                'pincode' => $validated['pincode'],
                'gst_number' => $validated['gst_number'] ?? null,
                'status' => 'approved',
                'is_verified' => true,
                'is_associate' => true,
                'approved_at' => now(),
                'approved_by' => AuthActor::usersTableId(),
            ]);
        });

        return response()->json([
            'message' => 'Associate seller added. Now add their books, uniforms and other items.',
            // On to their Books & Uniforms page, to post the first listing
            'redirect' => route($this->adminRoutePrefix.'.manage.materials.index', $institute),
        ], 201);
    }

    /** The list: all sellers, or only the self-registered or the associate ones (?kind=) */
    protected function scopedQuery(): Builder
    {
        return parent::scopedQuery()
            ->when(request('kind') === 'associate', fn (Builder $query) => $query->where('is_associate', true))
            ->when(request('kind') === 'registered', fn (Builder $query) => $query->where('is_associate', false));
    }
}

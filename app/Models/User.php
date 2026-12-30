<?php

namespace App\Models;

use App\Models\Concerns\HasProfilePhoneNumbers;
use App\Support\ActiveChildSession;
use App\Support\ModulePermissions;
use App\Support\UserDashboard;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasProfilePhoneNumbers, HasRoles, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'author_slug',
        'author_image',
        'full_name',
        'email',
        'phone_number',
        'phone_numbers',
        'whatsapp_number',
        'address',
        'city',
        'state',
        'pincode',
        'latitude',
        'longitude',
        'role',
        'date_of_birth',
        'profile_image',
        'is_active',
        'is_blocked',
        'is_chat_blocked',
        'created_by',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_numbers' => 'array',
            'phone_verified_at' => 'datetime',
            'date_of_birth' => 'date',
            'is_active' => 'boolean',
            'is_blocked' => 'boolean',
            'is_chat_blocked' => 'boolean',
            'student_details' => 'array',
            'password' => 'hashed',
        ];
    }

    /**
     * A self-registered student's study details (their dashboard and the "complete your profile"
     * popup use them): class / grade, board, school and subjects.
     *
     * @return array{class_grade: ?string, board: ?string, school_name: ?string, subjects: list<string>}
     */
    public function studentDetails(): array
    {
        $details = is_array($this->student_details) ? $this->student_details : [];
        $text = fn (string $key): ?string => filled($details[$key] ?? null) ? trim((string) $details[$key]) : null;

        return [
            'class_grade' => $text('class_grade'),
            'board' => $text('board'),
            'school_name' => $text('school_name'),
            'subjects' => array_values(array_filter(array_map(
                fn ($subject) => trim((string) $subject),
                is_array($details['subjects'] ?? null) ? $details['subjects'] : []
            ), fn (string $subject) => $subject !== '')),
        ];
    }

    public function isBlocked(): bool
    {
        return (bool) $this->is_blocked;
    }

    public function isChatBlocked(): bool
    {
        return (bool) $this->is_chat_blocked;
    }


    public function authorDisplayName(): string
    {
        return $this->name ?? $this->full_name ?? 'Community author';
    }

    public function authorUniqueName(): string
    {
        if (filled($this->author_slug)) {
            return $this->author_slug;
        }

        $base = Str::slug($this->authorDisplayName()) ?: 'author';

        return $base.'-'.$this->id;
    }

    public function authorImageUrl(): ?string
    {
        if (filled($this->author_image)) {
            return asset($this->author_image);
        }

        return filled($this->profile_image) ? asset($this->profile_image) : null;
    }

    public function authorInitials(): string
    {
        return collect(preg_split('/\s+/', trim($this->authorDisplayName())) ?: [])
            ->filter()
            ->take(2)
            ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('') ?: 'CA';
    }

    public function communityPosts(): HasMany
    {
        return $this->hasMany(CommunityPost::class);
    }

    public function isGeneralUser(): bool
    {
        return $this->role === 'user';
    }

    public function canShowAccountGrowthOptions(): bool
    {
        if ($this->isParent() || $this->isStudent() || $this->isTeacher() || $this->isParentManagedChild()) {
            return false;
        }

        return $this->isGeneralUser();
    }

    public function studyMaterialRoutePrefix(): string
    {
        if ($this->isAdmin()) {
            return 'admin.materials';
        }

        if ($this->isStudent()) {
            return 'child.materials';
        }

        if (\App\Support\ActiveChildSession::belongsToParent($this->id)) {
            return 'child.materials';
        }

        if ($this->hasParentProfileEnabled()) {
            return 'parent.materials';
        }

        return 'educator.materials';
    }

    public function canPublishStudyMaterials(): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if ($this->isTeacher() && $this->educator?->isApproved()) {
            return true;
        }

        if ($this->isStudent()) {
            return $this->isSelfRegisteredStudent() || $this->childProfile?->isApproved();
        }

        return $this->hasParentProfileEnabled();
    }

    public function hasVerifiedContact(): bool
    {
        return ! is_null($this->email_verified_at) && ! is_null($this->phone_verified_at);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isEmployee(): bool
    {
        return $this->role === 'employee';
    }

    public function isVendor(): bool
    {
        return $this->role === 'vendor';
    }

    public function isConsultant(): bool
    {
        return $this->role === 'consultant';
    }

    public function vendor(): HasOne
    {
        return $this->hasOne(Vendor::class);
    }

    public function consultant(): HasOne
    {
        return $this->hasOne(Consultant::class);
    }

    public function isServiceProvider(): bool
    {
        return $this->role === 'service_provider';
    }

    public function serviceProvider(): HasOne
    {
        return $this->hasOne(ServiceProvider::class);
    }

    public function isTeacher(): bool
    {
        return $this->role === 'teacher';
    }

    public function isEducator(): bool
    {
        return $this->isTeacher();
    }

    public function educator(): HasOne
    {
        return $this->hasOne(Educator::class);
    }

    public function isSchool(): bool
    {
        return $this->role === 'school';
    }

    public function isInstitute(): bool
    {
        return $this->role === 'institute';
    }

    public function isCollege(): bool
    {
        return $this->role === 'college';
    }

    /** A shop selling or donating books, uniforms and other school items (Edu Exchange) */
    public function isBookSeller(): bool
    {
        return $this->role === 'book_seller';
    }

    /**
     * A school, college, institute or book seller account: they share the institute profile (an
     * institutes row), the admin's approval and the portal. A book seller's portal has only its
     * shop profile, Books & Uniforms and enquiries (isEducationalInstitution() for the others).
     */
    public function isSchoolOrInstitute(): bool
    {
        return $this->isEducationalInstitution() || $this->isBookSeller();
    }

    /** An associate book seller: the admin manages it, and it cannot sign in */
    public function isAssociateBookSeller(): bool
    {
        return $this->isBookSeller() && (bool) $this->institute?->is_associate;
    }

    /** The made-up email an associate seller's account gets when the shop's own email is not free */
    public static function isPlaceholderEmail(?string $email): bool
    {
        return $email !== null && Str::endsWith(Str::lower($email), '@associate.soilnwater.invalid');
    }

    /**
     * The email for an associate seller's account: the shop's email when given and no other account
     * has it, else a made-up one (the users table needs an email, and emails are unique).
     */
    public static function associateSellerEmail(?string $email, ?int $ignoreUserId = null): string
    {
        $email = Str::lower(trim((string) $email));
        if ($email !== '' && ! static::isPlaceholderEmail($email) && ! static::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->when($ignoreUserId, fn ($query) => $query->whereKeyNot($ignoreUserId))
            ->exists()) {
            return $email;
        }

        return 'associate-seller-'.Str::lower(Str::random(16)).'@associate.soilnwater.invalid';
    }

    /** The phone number when no other account has it, else null */
    public static function freePhoneNumber(?string $phone, ?int $ignoreUserId = null): ?string
    {
        $phone = trim((string) $phone);
        if ($phone === '') {
            return null;
        }

        $taken = static::query()
            ->where('phone_number', $phone)
            ->when($ignoreUserId, fn ($query) => $query->whereKeyNot($ignoreUserId))
            ->exists();

        return $taken ? null : $phone;
    }

    /** A school, college or institute (not a book seller) */
    public function isEducationalInstitution(): bool
    {
        return $this->isSchool() || $this->isCollege() || $this->isInstitute();
    }

    public function portalRoutePrefix(): string
    {
        return \App\Support\SchoolInstituteHelper::kind($this->role)['portal'];
    }

    public function portalRoute(string $name, mixed $parameters = [], bool $absolute = true): string
    {
        return \App\Support\SchoolInstituteHelper::portalRoute($this, $name, $parameters, $absolute);
    }

    public function institute(): HasOne
    {
        return $this->hasOne(Institute::class);
    }

    /** The push notification tokens of the user's app devices */
    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class);
    }

    public function isStudent(): bool
    {
        return $this->role === 'student';
    }

    public function isParent(): bool
    {
        return $this->role === 'parent';
    }

    public function canManageOwnOffersAndAds(): bool
    {
        if (ActiveChildSession::belongsToParent($this->id)) {
            return false;
        }

        return $this->isGeneralUser()
            || $this->isParent()
            || $this->isVendor()
            || $this->isConsultant()
            || $this->isServiceProvider()
            // teachers and schools / colleges / institutes post their own too (once approved, see
            // EnsureMarketplacePostingAccountApproved)
            || $this->isEducator()
            || $this->isSchoolOrInstitute();
    }

    public function isParentManagedChild(): bool
    {
        if (! $this->isStudent()) {
            return false;
        }

        if ($this->relationLoaded('childProfile')) {
            return $this->childProfile !== null;
        }

        return $this->childProfile()->exists();
    }

    public function isSelfRegisteredStudent(): bool
    {
        return $this->isStudent() && ! $this->isParentManagedChild();
    }

    public function requiresContactVerification(): bool
    {
        if ($this->isParentManagedChild()) {
            return false;
        }

        return $this->isGeneralUser() || $this->isEducator() || $this->isStudent();
    }

    public function dashboardUrl(): string
    {
        return UserDashboard::url($this);
    }

    public function panelTitle(): string
    {
        if ($this->isAdmin()) {
            return 'Admin Control Panel';
        }

        if ($this->isEmployee()) {
            return 'Employee Portal';
        }

        if ($this->isStudent()) {
            return 'Education Dashboard';
        }

        if ($this->isVendor()) {
            return 'Vendor Dashboard';
        }

        if ($this->isConsultant()) {
            return 'Consultant Dashboard';
        }

        if ($this->isServiceProvider()) {
            return 'Service Dashboard';
        }

        if ($this->isEducator()) {
            return 'Teacher / Tutor Dashboard';
        }

        if ($this->isSchool()) {
            return 'School Dashboard';
        }

        if ($this->isCollege()) {
            return 'College Dashboard';
        }

        if ($this->isInstitute()) {
            return 'Institute Dashboard';
        }

        if ($this->isBookSeller()) {
            return 'Book Seller Dashboard';
        }

        if ($this->isParent()) {
            return 'Parent Dashboard';
        }

        return 'User Dashboard';
    }

    public function isDashboardRouteActive(): bool
    {
        if ($this->isStudent()) {
            return request()->routeIs('child.*');
        }

        if ($this->isGeneralUser()) {
            return request()->routeIs('user.dashboard');
        }

        if ($this->isVendor()) {
            return request()->routeIs('vendor.dashboard');
        }

        if ($this->isConsultant()) {
            return request()->routeIs('consultant.dashboard');
        }

        if ($this->isServiceProvider()) {
            return request()->routeIs('service_provider.dashboard');
        }

        if ($this->isEducator()) {
            return request()->routeIs('educator.dashboard');
        }

        if ($this->isSchool()) {
            return request()->routeIs('school.dashboard');
        }

        if ($this->isCollege()) {
            return request()->routeIs('college.dashboard');
        }

        if ($this->isInstitute()) {
            return request()->routeIs('institute.dashboard');
        }

        if ($this->isBookSeller()) {
            return request()->routeIs('book-seller.dashboard');
        }

        if ($this->isParent() || $this->hasParentProfileEnabled()) {
            return request()->routeIs('parent.dashboard');
        }

        if ($this->isEmployee()) {
            return request()->routeIs('employee.dashboard') || request()->routeIs('modules.show');
        }

        if ($this->isAdmin()) {
            return request()->routeIs('admin.dashboard');
        }

        return false;
    }

    public function parentProfile(): HasOne
    {
        return $this->hasOne(ParentProfile::class);
    }

    public function childProfiles(): HasMany
    {
        return $this->hasMany(ChildProfile::class, 'parent_user_id');
    }

    public function childProfile(): HasOne
    {
        return $this->hasOne(ChildProfile::class, 'child_user_id');
    }

    public function hasParentProfileEnabled(): bool
    {
        $profile = $this->parentProfile;

        return $profile !== null
            && $profile->isApproved()
            && $profile->is_enabled;
    }

    public function hasPendingOrApprovedParentProfile(): bool
    {
        $profile = $this->parentProfile;

        return $profile !== null
            && in_array($profile->status, ['pending', 'approved'], true);
    }

    public function canWriteEducatorReview(?Educator $educator = null): bool
    {
        if (ActiveChildSession::belongsToParent($this->id)) {
            return false;
        }

        if ($this->isParentManagedChild()) {
            return false;
        }

        if (! $this->isSelfRegisteredStudent() && ! $this->hasParentProfileEnabled()) {
            return false;
        }

        if ($educator !== null && (int) $educator->user_id === (int) $this->id) {
            return false;
        }

        return true;
    }

    public function isStaff(): bool
    {
        return $this->isAdmin() || $this->isEmployee();
    }

    /**
     * Check Spatie permission for a module action (e.g. products.read). Admin has full access.
     */
    public function canModule(string $moduleSlug, string $action): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if (! $this->isEmployee() || ! $this->is_active) {
            return false;
        }

        return $this->can($moduleSlug.'.'.$action);
    }

    public function firstReadableModuleSlug(): ?string
    {
        if ($this->isAdmin()) {
            return array_key_first(ModulePermissions::modules());
        }

        foreach (array_keys(ModulePermissions::modules()) as $slug) {
            if ($this->canModule($slug, 'read')) {
                return $slug;
            }
        }

        return null;
    }
}

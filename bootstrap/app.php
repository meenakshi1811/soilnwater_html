<?php

use App\Http\Middleware\EnsureConsultantIsApproved;
use App\Http\Middleware\EnsureEducatorAccount;
use App\Http\Middleware\EnsureInstituteAccount;
use App\Http\Middleware\EnsureUserIsInstitute;
use App\Http\Middleware\EnsureMarketplacePostingAccountApproved;
use App\Http\Middleware\EnsureServiceProviderIsApproved;
use App\Http\Middleware\EnsureChatNotBlocked;
use App\Http\Middleware\EnsureCommunityActor;
use App\Http\Middleware\EnsureAdminOrModuleAccess;
use App\Http\Middleware\EnsureEmployeeIsActive;
use App\Http\Middleware\EnsureEmployeeOrAdmin;
use App\Http\Middleware\EnsureWebVerifiedOrEmployee;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\EnsureUserIsConsultant;
use App\Http\Middleware\EnsureUserIsEducator;
use App\Http\Middleware\EnsureUserIsGeneralUser;
use App\Http\Middleware\EnsureStudyMaterialPublisher;
use App\Http\Middleware\EnsureUserOrStudentProfileAccess;
use App\Http\Middleware\EnsureStudentAccount;
use App\Http\Middleware\EnsureUserIsServiceProvider;
use App\Http\Middleware\EnsureUserIsVendor;
use App\Http\Middleware\EnsureVendorIsApproved;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Every AJAX response carries the current CSRF token (it changes on login), see csrf-refresh.js
        $middleware->web(prepend: \App\Http\Middleware\ShareFreshCsrfToken::class);

        // nosniff, framing, referrer and HSTS headers on every response
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        $middleware->redirectGuestsTo(function ($request) {
            if ($request->is('employee') || $request->is('employee/*')) {
                return route('employee.login');
            }

            return route('login');
        });

        $middleware->redirectUsersTo(function () {
            if (auth('employee')->check()) {
                $employee = auth('employee')->user();
                $slug = $employee?->firstReadableModuleSlug();

                return $slug ? route('modules.show', $slug) : route('employee.dashboard');
            }

            return '/home';
        });

        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'admin.or.module' => EnsureAdminOrModuleAccess::class,
            'auth.web_or_employee' => EnsureWebVerifiedOrEmployee::class,
            'community.actor' => EnsureCommunityActor::class,
            'employee.active' => EnsureEmployeeIsActive::class,
            'employee.or.admin' => EnsureEmployeeOrAdmin::class,
            'chat.not_blocked' => EnsureChatNotBlocked::class,
            'user' => EnsureUserIsGeneralUser::class,
            'user.profile' => EnsureUserOrStudentProfileAccess::class,
            'study_material.publisher' => EnsureStudyMaterialPublisher::class,
            'vendor' => EnsureUserIsVendor::class,
            'consultant' => EnsureUserIsConsultant::class,
            'service_provider' => EnsureUserIsServiceProvider::class,
            'educator' => EnsureUserIsEducator::class,
            'vendor.account' => EnsureVendorIsApproved::class,
            'consultant.account' => EnsureConsultantIsApproved::class,
            'service_provider.account' => EnsureServiceProviderIsApproved::class,
            'educator.account' => EnsureEducatorAccount::class,
            'school.account' => \App\Http\Middleware\EnsureSchoolAccount::class,
            'school' => \App\Http\Middleware\EnsureUserIsSchool::class,
            'college.account' => \App\Http\Middleware\EnsureCollegeAccount::class,
            'college' => \App\Http\Middleware\EnsureUserIsCollege::class,
            'institute.account' => EnsureInstituteAccount::class,
            'institute' => EnsureUserIsInstitute::class,
            'book_seller.account' => \App\Http\Middleware\EnsureBookSellerAccount::class,
            'book_seller' => \App\Http\Middleware\EnsureUserIsBookSeller::class,
            'student.account' => EnsureStudentAccount::class,
            'child.portal' => \App\Http\Middleware\EnsureChildPortalAccess::class,
            'marketplace.approved' => EnsureMarketplacePostingAccountApproved::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

<?php

namespace App\Support;

use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Permission-aware sidebar sections for admin module workspaces.
 */
final class ModuleSidebar
{
    /**
     * @return array<string, array{label: string, icon: string, active_routes: list<string>, items: list<array{label: string, route: string, icon: string, module: string, action: string, active: string}>}>
     */
    public static function sections(): array
    {
        return [
            'users' => [
                'label' => 'Users',
                'icon' => 'fa-solid fa-users',
                'active_routes' => ['admin.users.*'],
                'items' => [
                    ['label' => 'All Users', 'route' => 'admin.users.index', 'icon' => 'fa-solid fa-list', 'module' => 'users', 'action' => 'read', 'active' => 'admin.users.*'],
                ],
            ],
            'offers_and_ads' => [
                'label' => 'Offers & Ads',
                'icon' => 'fa-solid fa-bullhorn',
                'active_routes' => ['offers.*', 'admin.offers.*', 'admin.offer-prices.*', 'ads.*', 'admin.ads.*'],
                'groups' => [
                    'offers' => [
                        'label' => 'Offers',
                        'icon' => 'fa-solid fa-tags',
                        'active_routes' => ['offers.*', 'admin.offers.*', 'admin.offer-prices.*'],
                        'items' => [
                            ['label' => 'All Offers', 'route' => 'offers.index', 'icon' => 'fa-solid fa-list', 'module' => 'offers', 'action' => 'read', 'active' => 'offers.*'],
                            ['label' => 'Report Offers', 'route' => 'admin.offers.reports.index', 'icon' => 'fa-regular fa-flag', 'module' => 'offers', 'action' => 'read', 'active' => 'admin.offers.reports.*'],
                            ['label' => 'Offer Prices', 'route' => 'admin.offer-prices.index', 'icon' => 'fa-solid fa-indian-rupee-sign', 'module' => 'offers', 'action' => 'write', 'active' => 'admin.offer-prices.*'],
                        ],
                    ],
                    'ads' => [
                        'label' => 'Ads',
                        'icon' => 'fa-solid fa-rectangle-ad',
                        'active_routes' => ['ads.*', 'admin.ads.*'],
                        'items' => [
                            ['label' => 'All Ads', 'route' => 'ads.index', 'icon' => 'fa-solid fa-rectangle-list', 'module' => 'ads', 'action' => 'read', 'active' => 'ads.*'],
                            ['label' => 'Ad Sizes', 'route' => 'admin.ads.sizes.index', 'icon' => 'fa-solid fa-ruler-combined', 'module' => 'ads', 'action' => 'write', 'active' => 'admin.ads.sizes.*'],
                            ['label' => 'Ad Submissions', 'route' => 'admin.ads.submissions.index', 'icon' => 'fa-solid fa-inbox', 'module' => 'ads', 'action' => 'approve', 'active' => 'admin.ads.submissions.*'],
                            ['label' => 'Report Ads', 'route' => 'admin.ads.reports.index', 'icon' => 'fa-regular fa-flag', 'module' => 'ads', 'action' => 'read', 'active' => 'admin.ads.reports.*'],
                            ['label' => 'Contact Support', 'route' => 'admin.ads.contact-support.index', 'icon' => 'fa-regular fa-envelope', 'module' => 'ads', 'action' => 'read', 'active' => 'admin.ads.contact-support.*'],
                        ],
                    ],
                ],
            ],
            'business' => [
                'label' => 'Business',
                'icon' => 'fa-solid fa-briefcase',
                'active_routes' => [
                    'admin.vendors.*',
                    'admin.vendor-products.*',
                    'admin.consultants.*',
                    'admin.consultant-services.*',
                    'admin.service_providers.*',
                    'admin.service-provider-services.*',
                ],
                'groups' => [
                    'vendors' => [
                        'label' => 'Vendor',
                        'icon' => 'fa-solid fa-store',
                        'active_routes' => ['admin.vendors.*', 'admin.vendor-products.*'],
                        'items' => [
                            ['label' => 'All Vendors', 'route' => 'admin.vendors.index', 'icon' => 'fa-solid fa-list', 'module' => 'vendors', 'action' => 'read', 'active' => 'admin.vendors.*'],
                            ['label' => 'Create Product', 'route' => 'admin.vendor-products.create', 'icon' => 'fa-solid fa-plus', 'module' => 'products', 'action' => 'add', 'active' => 'admin.vendor-products.create'],
                            ['label' => 'Products Approval', 'route' => 'admin.vendor-products.index', 'icon' => 'fa-solid fa-boxes-stacked', 'module' => 'products', 'action' => 'approve', 'active' => 'admin.vendor-products.*', 'active_except' => ['admin.vendor-products.all.*', 'admin.vendor-products.create']],
                            ['label' => 'All Products', 'route' => 'admin.vendor-products.all.index', 'icon' => 'fa-solid fa-rectangle-list', 'module' => 'products', 'action' => 'read', 'active' => 'admin.vendor-products.all.*'],
                        ],
                    ],
                    'consultants' => [
                        'label' => 'Consultants',
                        'icon' => 'fa-solid fa-user-tie',
                        'active_routes' => ['admin.consultants.*', 'admin.consultant-services.*'],
                        'items' => [
                            ['label' => 'All Consultants', 'route' => 'admin.consultants.index', 'icon' => 'fa-solid fa-list', 'module' => 'consultants', 'action' => 'read', 'active' => 'admin.consultants.*', 'active_except' => ['admin.consultants.reports.*']],
                            ['label' => 'Create Service', 'route' => 'admin.consultant-services.create', 'icon' => 'fa-solid fa-plus', 'module' => 'consultants', 'action' => 'add', 'active' => 'admin.consultant-services.create'],
                            ['label' => 'Services Approval', 'route' => 'admin.consultant-services.index', 'icon' => 'fa-solid fa-clipboard-check', 'module' => 'consultants', 'action' => 'approve', 'active' => 'admin.consultant-services.*', 'active_except' => ['admin.consultant-services.all.*', 'admin.consultant-services.create']],
                            ['label' => 'All Services', 'route' => 'admin.consultant-services.all.index', 'icon' => 'fa-solid fa-rectangle-list', 'module' => 'consultants', 'action' => 'read', 'active' => 'admin.consultant-services.all.*'],
                            ['label' => 'Report Consultants', 'route' => 'admin.consultants.reports.index', 'icon' => 'fa-regular fa-flag', 'module' => 'consultants', 'action' => 'read', 'active' => 'admin.consultants.reports.*'],
                        ],
                    ],
                    'service_providers' => [
                        'label' => 'Services',
                        'icon' => 'fa-solid fa-screwdriver-wrench',
                        'active_routes' => ['admin.service_providers.*', 'admin.service-provider-services.*'],
                        'items' => [
                            ['label' => 'All Service Providers', 'route' => 'admin.service_providers.index', 'icon' => 'fa-solid fa-list', 'module' => 'service_providers', 'action' => 'read', 'active' => 'admin.service_providers.*', 'active_except' => ['admin.service_providers.reports.*']],
                            ['label' => 'Create Service', 'route' => 'admin.service-provider-services.create', 'icon' => 'fa-solid fa-plus', 'module' => 'service_providers', 'action' => 'add', 'active' => 'admin.service-provider-services.create'],
                            ['label' => 'Services Approval', 'route' => 'admin.service-provider-services.index', 'icon' => 'fa-solid fa-clipboard-check', 'module' => 'service_providers', 'action' => 'approve', 'active' => 'admin.service-provider-services.*', 'active_except' => ['admin.service-provider-services.all.*', 'admin.service-provider-services.create']],
                            ['label' => 'All Services', 'route' => 'admin.service-provider-services.all.index', 'icon' => 'fa-solid fa-rectangle-list', 'module' => 'service_providers', 'action' => 'read', 'active' => 'admin.service-provider-services.all.*'],
                            ['label' => 'Report Services', 'route' => 'admin.service_providers.reports.index', 'icon' => 'fa-regular fa-flag', 'module' => 'service_providers', 'action' => 'read', 'active' => 'admin.service_providers.reports.*'],
                        ],
                    ],
                ],
            ],
            'education' => [
                'label' => 'Education',
                'icon' => 'fa-solid fa-graduation-cap',
                'active_routes' => [
                    'admin.educators.*',
                    'admin.study-materials.*',
                    'admin.schools.*',
                    'admin.colleges.*',
                    'admin.institutes.*',
                    'admin.book-sellers.*',
                    'admin.edu-donations.*',
                    'admin.edu-exchange-reports.*',
                    'admin.edu-exchange-fee.*',
                    'admin.edu-campaigns.*',
                    'admin.parent-profiles.*',
                    'admin.child-profiles.*',
                ],
                'groups' => [
                    'parent_child_profiles' => [
                        'label' => 'Parent & Child',
                        'icon' => 'fa-solid fa-people-roof',
                        'active_routes' => ['admin.parent-profiles.*', 'admin.child-profiles.*'],
                        'items' => [
                            ['label' => 'Parent Profiles', 'route' => 'admin.parent-profiles.index', 'icon' => 'fa-solid fa-people-roof', 'module' => 'users', 'action' => 'read', 'active' => 'admin.parent-profiles.*'],
                            ['label' => 'Child Profiles', 'route' => 'admin.child-profiles.index', 'icon' => 'fa-solid fa-child', 'module' => 'users', 'action' => 'read', 'active' => 'admin.child-profiles.*'],
                        ],
                    ],
                    'educators' => [
                        'label' => 'Teachers & Tutors',
                        'icon' => 'fa-solid fa-chalkboard-user',
                        'active_routes' => ['admin.educators.*'],
                        'items' => [
                            ['label' => 'All Educators', 'route' => 'admin.educators.index', 'icon' => 'fa-solid fa-list', 'module' => 'educators', 'action' => 'read', 'active' => 'admin.educators.*'],
                        ],
                    ],
                    // Everything on /study-materials (notes, papers, worksheets…), from every uploader
                    'study_materials' => [
                        'label' => 'Study Materials',
                        'icon' => 'fa-solid fa-book-open',
                        'active_routes' => ['admin.study-materials.*'],
                        'items' => [
                            ['label' => 'All Study Materials', 'route' => 'admin.study-materials.index', 'icon' => 'fa-solid fa-list', 'module' => 'study_materials', 'action' => 'read', 'active' => 'admin.study-materials.*'],
                            // Employees upload from here (admins have their own "Upload Study Material" link)
                            ['label' => 'Upload Study Material', 'route' => 'admin.materials.index', 'icon' => 'fa-solid fa-cloud-arrow-up', 'module' => 'study_materials', 'action' => 'add', 'active' => 'admin.materials.*', 'hidden_for_admin' => true],
                        ],
                    ],
                    'schools' => [
                        'label' => 'Schools',
                        'icon' => 'fa-solid fa-school',
                        'active_routes' => ['admin.schools.*'],
                        'items' => [
                            ['label' => 'All Schools', 'route' => 'admin.schools.index', 'icon' => 'fa-solid fa-list', 'module' => 'schools', 'action' => 'read', 'active' => 'admin.schools.*'],
                        ],
                    ],
                    'colleges' => [
                        'label' => 'Colleges',
                        'icon' => 'fa-solid fa-graduation-cap',
                        'active_routes' => ['admin.colleges.*'],
                        'items' => [
                            ['label' => 'All Colleges', 'route' => 'admin.colleges.index', 'icon' => 'fa-solid fa-list', 'module' => 'colleges', 'action' => 'read', 'active' => 'admin.colleges.*'],
                        ],
                    ],
                    'institutes' => [
                        'label' => 'Institutes',
                        'icon' => 'fa-solid fa-building-columns',
                        'active_routes' => ['admin.institutes.*'],
                        'items' => [
                            ['label' => 'All Institutes', 'route' => 'admin.institutes.index', 'icon' => 'fa-solid fa-list', 'module' => 'institutes', 'action' => 'read', 'active' => 'admin.institutes.*'],
                        ],
                    ],
                    // Shops and sellers of books, uniforms and stationery (their listings are in Edu Exchange)
                    'book_sellers' => [
                        'label' => 'Book Sellers',
                        'icon' => 'fa-solid fa-store',
                        'active_routes' => ['admin.book-sellers.*'],
                        'items' => [
                            ['label' => 'All Book Sellers', 'route' => 'admin.book-sellers.index', 'icon' => 'fa-solid fa-list', 'module' => 'book_sellers', 'action' => 'read', 'active' => 'admin.book-sellers.*'],
                        ],
                    ],
                    // Members' Edu Exchange listings (Post a Listing, and the Donate / Request form) and reports
                    'edu_donations' => [
                        'label' => 'Edu Exchange',
                        'icon' => 'fa-solid fa-hand-holding-heart',
                        'active_routes' => ['admin.edu-donations.*', 'admin.edu-exchange-reports.*', 'admin.edu-exchange-fee.*', 'admin.edu-campaigns.*'],
                        'items' => [
                            ['label' => 'Member Listings', 'route' => 'admin.edu-donations.index', 'icon' => 'fa-solid fa-list', 'module' => 'edu_donations', 'action' => 'read', 'active' => 'admin.edu-donations.*'],
                            ['label' => 'Reported Listings', 'route' => 'admin.edu-exchange-reports.index', 'icon' => 'fa-solid fa-flag', 'module' => 'edu_donations', 'action' => 'read', 'active' => 'admin.edu-exchange-reports.*'],
                            ['label' => 'Donation Campaigns', 'route' => 'admin.edu-campaigns.index', 'icon' => 'fa-solid fa-bullhorn', 'module' => 'edu_donations', 'action' => 'read', 'active' => 'admin.edu-campaigns.*'],
                            ['label' => 'Selling Fee', 'route' => 'admin.edu-exchange-fee.index', 'icon' => 'fa-solid fa-indian-rupee-sign', 'module' => 'edu_donations', 'action' => 'write', 'active' => 'admin.edu-exchange-fee.*'],
                        ],
                    ],
                ],
            ],
            // Admins keep their own Community / Community Chat menus, so this one is for employees
            'community' => [
                'label' => 'Community',
                'icon' => 'fa-solid fa-pen-nib',
                'hidden_for_admin' => true,
                'active_routes' => ['admin.community-posts.*', 'admin.community-chats.*', 'admin.foul-words.*', 'community.posts.*', 'community.saved.*', 'community.subscriptions.*', 'community.author-questions.*'],
                'items' => [
                    // Posting as the admin team (see EnsureCommunityActor)
                    ['label' => 'My Posts', 'route' => 'community.posts.index', 'icon' => 'fa-solid fa-user-pen', 'module' => 'community', 'action' => 'read', 'active' => 'community.posts.*'],
                    ['label' => 'Saved Posts', 'route' => 'community.saved.index', 'icon' => 'fa-solid fa-bookmark', 'module' => 'community', 'action' => 'read', 'active' => 'community.saved.*'],
                    ['label' => 'Subscriptions', 'route' => 'community.subscriptions.index', 'icon' => 'fa-solid fa-bell', 'module' => 'community', 'action' => 'read', 'active' => 'community.subscriptions.*'],
                    ['label' => 'Reader Questions', 'route' => 'community.author-questions.index', 'icon' => 'fa-solid fa-circle-question', 'module' => 'community', 'action' => 'read', 'active' => 'community.author-questions.*'],
                    ['label' => 'Post Approvals', 'route' => 'admin.community-posts.index', 'icon' => 'fa-solid fa-clipboard-check', 'module' => 'community', 'action' => 'read', 'active' => 'admin.community-posts.*', 'active_except' => ['admin.community-posts.all.*', 'admin.community-posts.reports.*']],
                    ['label' => 'All Posts', 'route' => 'admin.community-posts.all.index', 'icon' => 'fa-solid fa-rectangle-list', 'module' => 'community', 'action' => 'read', 'active' => 'admin.community-posts.all.*'],
                    ['label' => 'Reported Posts', 'route' => 'admin.community-posts.reports.index', 'icon' => 'fa-regular fa-flag', 'module' => 'community', 'action' => 'read', 'active' => 'admin.community-posts.reports.*'],
                    ['label' => 'Chat Topics', 'route' => 'admin.community-chats.index', 'icon' => 'fa-solid fa-comments', 'module' => 'community', 'action' => 'read', 'active' => 'admin.community-chats.*', 'active_except' => ['admin.community-chats.users*']],
                    ['label' => 'Chat Users', 'route' => 'admin.community-chats.users', 'icon' => 'fa-solid fa-user-slash', 'module' => 'community', 'action' => 'read', 'active' => 'admin.community-chats.users*'],
                    ['label' => 'Foul Words', 'route' => 'admin.foul-words.index', 'icon' => 'fa-solid fa-filter', 'module' => 'community', 'action' => 'read', 'active' => 'admin.foul-words.*'],
                ],
            ],
        ];
    }

    /**
     * @return list<array{key: string, label: string, icon: string, active: bool, items: list<array{label: string, route: string, icon: string, active: bool}>}>
     */
    public static function visibleSections(?Authenticatable $user, bool $isAdmin): array
    {
        $sections = [];

        foreach (self::sections() as $key => $section) {
            if ($isAdmin && ! empty($section['hidden_for_admin'])) {
                continue;
            }

            if (isset($section['groups'])) {
                $groups = [];

                foreach ($section['groups'] as $groupKey => $group) {
                    $groupItems = [];

                    foreach ($group['items'] as $item) {
                        if ($isAdmin && ! empty($item['hidden_for_admin'])) {
                            continue;
                        }

                        if (! self::canSeeItem($user, $isAdmin, $item['module'], $item['action'])) {
                            continue;
                        }

                        if (! \Route::has($item['route'])) {
                            continue;
                        }

                        $groupItems[] = [
                            'label' => $item['label'],
                            'route' => $item['route'],
                            'icon' => $item['icon'],
                            'active' => self::itemIsActive($item),
                        ];
                    }

                    if ($groupItems === []) {
                        continue;
                    }

                    $groupActive = self::sectionIsActive($group);

                    if (! $groupActive) {
                        foreach ($groupItems as $groupItem) {
                            if ($groupItem['active']) {
                                $groupActive = true;
                                break;
                            }
                        }
                    }

                    $groups[] = [
                        'key' => $groupKey,
                        'label' => $group['label'],
                        'icon' => $group['icon'],
                        'active' => $groupActive,
                        'items' => $groupItems,
                    ];
                }

                if ($groups === []) {
                    continue;
                }

                $sectionActive = self::sectionIsActive($section);

                if (! $sectionActive) {
                    foreach ($groups as $group) {
                        if ($group['active']) {
                            $sectionActive = true;
                            break;
                        }
                    }
                }

                $sections[] = [
                    'key' => $key,
                    'label' => $section['label'],
                    'icon' => $section['icon'],
                    'active' => $sectionActive,
                    'groups' => $groups,
                ];

                continue;
            }

            $items = [];

            foreach ($section['items'] as $item) {
                if ($isAdmin && ! empty($item['hidden_for_admin'])) {
                    continue;
                }

                if (! self::canSeeItem($user, $isAdmin, $item['module'], $item['action'])) {
                    continue;
                }

                if (! \Route::has($item['route'])) {
                    continue;
                }

                $items[] = [
                    'label' => $item['label'],
                    'route' => $item['route'],
                    'icon' => $item['icon'],
                    'active' => self::itemIsActive($item),
                ];
            }

            if ($items === []) {
                continue;
            }

            $sections[] = [
                'key' => $key,
                'label' => $section['label'],
                'icon' => $section['icon'],
                'active' => self::sectionIsActive($section),
                'items' => $items,
            ];
        }

        return $sections;
    }

    public static function canSeeItem(?Authenticatable $user, bool $isAdmin, string $module, string $action): bool
    {
        if ($isAdmin) {
            return true;
        }

        if (! $user || ! method_exists($user, 'canModule')) {
            return false;
        }

        return $user->canModule($module, $action);
    }

    /**
     * @param  array{active_routes: list<string>}  $section
     */
    public static function sectionIsActive(array $section): bool
    {
        foreach ($section['active_routes'] as $pattern) {
            if (request()->routeIs($pattern)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array{active: string, active_except?: list<string>}  $item
     */
    public static function itemIsActive(array $item): bool
    {
        if (! request()->routeIs($item['active'])) {
            return false;
        }

        foreach ($item['active_except'] ?? [] as $except) {
            if (request()->routeIs($except)) {
                return false;
            }
        }

        return true;
    }
}

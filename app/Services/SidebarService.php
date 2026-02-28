<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;

class SidebarService
{
    /**
     * Get the menu items for the admin sidebar.
     *
     * @return array
     */
    public function getAdminSidebarMenu()
    {
        // Get the current user (you may also consider using policies or permissions)
        $user = Auth::user();

        // If user not logged in (login / logout / guest)
        if (!$user) {
            return [];
        }

        // Sample logic to dynamically generate menu items based on user role or permissions
        $menu = [
            /* ================= Dashboard ================= */
            [
                'route' => auth()->user()->type === 'sub-admin'
                            && !auth()->user()->can('admin.dashboard.view')
                    ? route('admin.sub-dashboard')
                    : route('admin.dashboard'),
                'name' => __('Dashboard'),
                'icon' => 'bx bx-home-circle',
                'child' => [],
                'all_routes' => [],
            ],

            /* ================= Users ================= */
            [
                'route' => route('admin.users.index'),
                'name' => __('User Management'),
                'icon' => 'bx bx-user-circle',
                'child' => [],
                'all_routes' => ['admin.users.index'],
            ],

            /* ================= Referrals ================= */
            [
                'route' => route('admin.referrals.index'),
                'name' => __('Referrals'),
                'icon' => 'bx bx-share-alt',
                'child' => [],
                'all_routes' => ['admin.referrals.index'],
            ],

            /* ================= Sub Admin ================= */
            [
                'route' => route('admin.sub-admin.index'),
                'name' => __('Sub Admin'),
                'icon' => 'bx bx-group',
                'child' => [],
                'all_routes' => ['admin.sub-admin.index'],
            ],

            /* ================= Banners ================= */
            [
                'route' => route('admin.banners.index'),
                'name' => __('Banners'),
                'icon' => 'bx bx-purchase-tag',
                'child' => [],
                'all_routes' => ['admin.banners.index'],
            ],

            /* ================= Lost And Found ================= */
            [
                'route' => route('admin.lost-and-found.index'),
                'name' => __('Lost And Found'),
                'icon' => 'bx bx-map',
                'child' => [],
                'all_routes' => [
                    'admin.lost-and-found.index',
                    'admin.lost-and-found.show',
                    'admin.lost-and-found.destroy',
                ],
            ],

            /* ================= Products ================= */
            [
                'route' => 'javascript:;',
                'name'  => __('Products'),
                'icon'  => 'bx bxs-badge-check',
                'child' => [
                    [
                        'route' => route('admin.product.auction-products'),
                        'name'  => __('Auction'),
                        'icon'  => '',
                        'all_routes' => ['admin.products.auction'],
                    ],
                    [
                        'route' => route('admin.product.selling-products'),
                        'name'  => __('Selling'),
                        'icon'  => '',
                        'all_routes' => ['admin.products.selling'],
                    ],
                ],
                'all_routes' => [
                    'admin.products.auction',
                    'admin.products.selling',
                ],
            ],

            /* ================= Categories ================= */
            [
                'route' => route('admin.category.index'),
                'name' => __('Categories'),
                'icon' => 'bx bx-grid-alt',
                'child' => [],
                'all_routes' => ['admin.category.index'],
            ],

            /* ================= Sub Categories ================= */
            [
                'route' => route('admin.subcategory.index'),
                'name' => __('SubCategories'),
                'icon' => 'bx bx-list-ul',
                'child' => [],
                'all_routes' => ['admin.subcategory.index'],
            ],

            /* ================= Interests ================= */
            [
                'route' => route('admin.interests.index'),
                'name' => __('Interests'),
                'icon' => 'bx bx-star',
                'child' => [],
                'all_routes' => ['admin.interests.index'],
            ],

            /* ================= Permissions ================= */
            [
                'route' => route('admin.permission.index'),
                'name' => __('Permissions'),
                'icon' => 'bx bx-shield',
                'child' => [],
                'all_routes' => ['admin.permission.index'],
            ],

            // /* ================= Subscriptions ================= */
            // [
            //     'route' => route('admin.subscription.index'),
            //     'name' => __('Subscriptions'),
            //     'icon' => 'bx bx-credit-card',
            //     'child' => [],
            //     'all_routes' => ['admin.subscription.index'],
            // ],

            /* ================= Withdraws ================= */
            [
                'route' => route('admin.withdraws.index'),
                'name' => __('Withdraws'),
                'icon' => 'bx bx-wallet',
                'child' => [],
                'all_routes' => ['admin.withdraws.index'],
            ],

            /* ================= Seller Achievements ================= */
            [
                'route' => route('admin.seller-achievements.index'),
                'name' => __('Seller Achievements'),
                'icon' => 'bx bx-award',
                'child' => [],
                'all_routes' => ['admin.seller-achievements.index'],
            ],

            /* ================= Contents ================= */
            [
                'route' => route('admin.contents.index'),
                'name' => __('Contents'),
                'icon' => 'bx bx-detail',
                'child' => [],
                'all_routes' => ['admin.contents.index'],
            ],

            /* ================= Order Cancel Reason ================= */
            [
                'route' => route('admin.order-cancel-reason.index'),
                'name' => __('Order Cancel Reason'),
                'icon' => 'bx bx-x-circle',
                'child' => [],
                'all_routes' => ['admin.order-cancel-reason.index'],
            ],
        ];

        /* ================= Bidding Rules ================= */
        $menu[] = [
            'route' => 'javascript:;',
            'name'  => __('Bidding Rules'),
            'icon'  => 'bx bxs-badge-check',
            'child' => [
                [
                    'route' => route('admin.minimum-wallet-balance'),
                    'name'  => __('Minimum Wallet Balance'),
                    'all_routes' => ['admin.minimum-wallet-balance'],
                ],
                [
                    'route' => route('admin.bidding-terms-conditions'),
                    'name'  => __('Terms & Conditions'),
                    'all_routes' => ['admin.bidding-terms-conditions'],
                ],
                [
                    'route' => route('admin.penalty-unpaid-invoice'),
                    'name'  => __('Penalty Unpaid Invoice'),
                    'all_routes' => ['admin.penalty-unpaid-invoice'],
                ],
                [
                    'route' => route('admin.auction-product-withdraw-charge'),
                    'name'  => __('Auction Withdraw Charge'),
                    'all_routes' => ['admin.auction-product-withdraw-charge'],
                ],
            ],
            'all_routes' => [
                'admin.minimum-wallet-balance',
                'admin.bidding-terms-conditions',
                'admin.penalty-unpaid-invoice',
                'admin.auction-product-withdraw-charge',
            ],
        ];

        /* ================= General Settings ================= */
        $menu[] = [
            'route' => 'javascript:;',
            'name' => __('General Settings'),
            'icon' => 'bx bx-cog',
            'child' => [
                [
                    'route' => route('admin.site-settings'),
                    'name'  => __('Site Settings'),
                    'all_routes' => ['admin.site-settings'],
                ],
                [
                    'route' => route('admin.version-settings'),
                    'name'  => __('Version Settings'),
                    'all_routes' => ['admin.version-settings'],
                ],
                [
                    'route' => route('admin.info-settings.index'),
                    'name'  => __('Info Settings'),
                    'all_routes' => ['admin.info-settings.index'],
                ],
                 [
                    'route' => route('admin.contents.edit',2),
                    'name'  => __('Terms & Conditions'),
                    'all_routes' => ['admin.contents.edit', 'admin.contents.update'],
                ],
            ],
            'all_routes' => [
                'admin.site-settings',
                'admin.version-settings',
                'admin.info-settings.index',
            ],
        ];

        /* ================= Personal Settings (ALL USERS) ================= */
        $menu[] = [
            'route' => 'javascript:;',
            'name' => __('Personal Settings'),
            'icon' => 'bx bx-user',
            'child' => [
                [
                    'route' => route('admin.profile'),
                    'name'  => __('Profile'),
                    'all_routes' => ['admin.profile'],
                ],
                [
                    'route' => route('admin.change-password'),
                    'name'  => __('Change Password'),
                    'all_routes' => ['admin.change-password'],
                ],
            ],
            'all_routes' => ['admin.profile', 'admin.change-password'],
        ];

        /* ================= Logout ================= */
        $menu[] = [
            'route' => route('admin.logout'),
            'name' => __('Logout'),
            'icon' => 'bx bx-power-off',
            'child' => [],
            'all_routes' => [],
        ];

        // ADMIN BYPASS
        if ($user->type === 'admin') {
            return $menu;
        }

        // Sub-admin → permission based menu
        return $this->filterMenuByPermission($menu, $user);
    }

    /**
     * Filter menu recursively by permissions
     */
    private function filterMenuByPermission(array $menu, $user): array
    {
        return array_values(array_filter($menu, function ($item) use ($user) {

            // Always show Personal Settings
            if (($item['name'] ?? '') === __('Personal Settings')) {
                return true;
            }

            // Filter children
            if (!empty($item['child'])) {
                $item['child'] = array_values(array_filter($item['child'], function ($child) use ($user) {
                    return empty($child['all_routes']) || $user->canAny($child['all_routes']);
                }));
            }

            // Show menu if:
            // - Has visible children
            // - OR user has permission for it
            return
                !empty($item['child']) ||
                empty($item['all_routes']) ||
                $user->canAny($item['all_routes']);
        }));
    }
}

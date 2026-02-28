<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

class IsAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user) {
            return redirect()->route('admin.login');
        }

        // Only admin & sub-admin allowed
        if (!in_array($user->type, ['admin', 'sub-admin'])) {
            abort(403);
        }

        // Admin has full access
        if ($user->type === 'admin') {
            return $next($request);
        }

        // ---------------- SUB-ADMIN LOGIC ----------------

        $routeName = Route::currentRouteName();

        // Log::info('Route Permission Debug', [
        //     'route' => Route::currentRouteName(),
        //     'mapped_permission' => $routePermissionMap[Route::currentRouteName()] ?? null,
        //     'user_permissions' => auth()->user()->getPermissionNames()->toArray(),
        // ]);

        $routeName = Route::currentRouteName();

        // Always allowed
        $alwaysAllowed = [
            'admin.sub-dashboard',
            'admin.logout',
            'admin.profile',
            'admin.profile.update',
            'admin.change-password',
            'admin.change-password.update',
        ];

        if (in_array($routeName, $alwaysAllowed)) {
            return $next($request);
        }

        // Dashboard
        if ($routeName === 'admin.dashboard') {
            abort_if(! $user->can('admin.dashboard.view'), 403, 'No dashboard permission.');
            return $next($request);
        }

        /**
         * Exact route → permission map
         */
        $routePermissionMap = [
            // Users
            'admin.users.index'    => 'admin.users.index',
            'admin.users.create'   => 'admin.users.create',
            'admin.users.store'    => 'admin.users.create',
            'admin.users.edit'     => 'admin.users.edit',
            'admin.users.update'   => 'admin.users.edit',
            'admin.users.destroy'  => 'admin.users.destroy',
            'admin.users.show'     => 'admin.users.show',

            // User tabs (AJAX)
            'admin.users.subscriptions' => 'admin.users.show',
            'admin.users.wallet'        => 'admin.users.show',
            'admin.users.orders'        => 'admin.users.show',
            'admin.users.ratings'       => 'admin.users.show',

            // Sub Admin
            'admin.sub-admin.index'   => 'admin.sub-admin.index',
            'admin.sub-admin.create'  => 'admin.sub-admin.create',
            'admin.sub-admin.store'   => 'admin.sub-admin.create',
            'admin.sub-admin.edit'    => 'admin.sub-admin.edit',
            'admin.sub-admin.update'  => 'admin.sub-admin.edit',
            'admin.sub-admin.destroy' => 'admin.sub-admin.delete',

            // Banners
            'admin.banners.index'   => 'admin.banners.index',
            'admin.banners.create'  => 'admin.banners.create',
            'admin.banners.store'   => 'admin.banners.create',
            'admin.banners.edit'    => 'admin.banners.edit',
            'admin.banners.update'  => 'admin.banners.edit',
            'admin.banners.destroy' => 'admin.banners.delete',

            // Categories
            'admin.category.index'   => 'admin.category.index',
            'admin.category.create'  => 'admin.category.create',
            'admin.category.store'   => 'admin.category.create',
            'admin.category.edit'    => 'admin.category.edit',
            'admin.category.update'  => 'admin.category.edit',
            'admin.category.destroy' => 'admin.category.delete',

            // Subcategories
            'admin.subcategory.index'   => 'admin.subcategory.index',
            'admin.subcategory.create'  => 'admin.subcategory.create',
            'admin.subcategory.store'   => 'admin.subcategory.create',
            'admin.subcategory.edit'    => 'admin.subcategory.edit',
            'admin.subcategory.update'  => 'admin.subcategory.edit',
            'admin.subcategory.destroy' => 'admin.subcategory.delete',

            // Interests
            'admin.interests.index'   => 'admin.interests.index',
            'admin.interests.create'  => 'admin.interests.create',
            'admin.interests.store'   => 'admin.interests.create',
            'admin.interests.edit'    => 'admin.interests.edit',
            'admin.interests.update'  => 'admin.interests.edit',
            'admin.interests.destroy' => 'admin.interests.delete',

            // Contents
            'admin.contents.index'   => 'admin.contents.index',
            'admin.contents.create'  => 'admin.contents.create',
            'admin.contents.store'   => 'admin.contents.create',
            'admin.contents.edit'    => 'admin.contents.edit',
            'admin.contents.update'  => 'admin.contents.edit',
            'admin.contents.destroy' => 'admin.contents.delete',
            'admin.contents.show'    => 'admin.contents.show',

            // Withdraws
            'admin.withdraws.index'         => 'admin.withdraws.index',
            'admin.withdraws.update-status' => 'admin.withdraws.edit',

            // Products
            'admin.product.auction-products' => 'admin.products.auction',
            'admin.product.selling-products' => 'admin.products.selling',
            'admin.product.product-details'  => 'admin.product.product-details',

            // Permissions
            'admin.permission.index' => 'admin.permission.index',

            // // Subscriptions
            // 'admin.subscription.index'   => 'admin.subscription.index',
            // 'admin.subscription.create'  => 'admin.subscription.create',
            // 'admin.subscription.store'   => 'admin.subscription.create',
            // 'admin.subscription.edit'    => 'admin.subscription.edit',
            // 'admin.subscription.update'  => 'admin.subscription.edit',
            // 'admin.subscription.destroy' => 'admin.subscription.destroy',

            // Order cancel reason
            'admin.order-cancel-reason.index'   => 'admin.order-cancel-reason.index',
            'admin.order-cancel-reason.create'  => 'admin.order-cancel-reason.create',
            'admin.order-cancel-reason.store'   => 'admin.order-cancel-reason.create',
            'admin.order-cancel-reason.edit'    => 'admin.order-cancel-reason.edit',
            'admin.order-cancel-reason.update'  => 'admin.order-cancel-reason.edit',
            'admin.order-cancel-reason.destroy' => 'admin.order-cancel-reason.destroy',

            // Settings
            'admin.minimum-wallet-balance'          => 'admin.minimum-wallet-balance',
            'admin.minimum-wallet-balance.update'   => 'admin.minimum-wallet-balance',
            'admin.bidding-terms-conditions'        => 'admin.bidding-terms-conditions',
            'admin.bidding-terms-conditions.update' => 'admin.bidding-terms-conditions',
            'admin.penalty-unpaid-invoice'          => 'admin.penalty-unpaid-invoice',
            'admin.penalty-unpaid-invoice.update'   => 'admin.penalty-unpaid-invoice',
            'admin.auction-product-withdraw-charge' => 'admin.auction-product-withdraw-charge',
            'admin.auction-product-withdraw-charge.update' => 'admin.auction-product-withdraw-charge',
            'admin.site-settings'                   => 'admin.site-settings',
            'admin.site-settings.update'            => 'admin.site-settings',

            // Version Settings
            'admin.version-settings'        => 'admin.version-settings.index',
            'admin.version.index'           => 'admin.version-index',

            // Info Settings
            'admin.info-settings.index'        => 'admin.info-settings.index',
            'admin.info-settings.create'       => 'admin.info-settings.create',
            'admin.info-settings.store'        => 'admin.info-settings.store',
            'admin.info-settings.edit'         => 'admin.info-settings.edit',
            'admin.info-settings.update'       => 'admin.info-settings.update',
            'admin.info-settings.destroy'      => 'admin.info-settings.destroy',
            'admin.info-settings.update-status'=> 'admin.info-settings.update-status',

            // Availability
            'admin.user-availability-checker' => 'admin.user-availability-checker',
            'admin.availability-checker'      => 'admin.availability-checker',
        ];

        // Exact match
        if (isset($routePermissionMap[$routeName])) {
            abort_if(! $user->can($routePermissionMap[$routeName]), 403, 'No module permissions assigned.');
            return $next($request);
        }

        /**
         * Prefix-based fallback (for AJAX / future routes)
         */
        $prefixPermissions = [
            'admin.order-cancel-reason.' => 'admin.order-cancel-reason.index',
            'admin.subscription.'        => 'admin.subscription.index',
            'admin.permission.'          => 'admin.permission.index',
            'admin.withdraws.'           => 'admin.withdraws.index',
        ];

        foreach ($prefixPermissions as $prefix => $permission) {
            if (str_starts_with($routeName, $prefix) && $user->can($permission)) {
                return $next($request);
            }
        }

        // Default deny
        abort(403, 'No module permissions assigned.');
    }
}

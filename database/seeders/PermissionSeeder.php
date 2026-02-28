<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Clear permission cache
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Delete all permissions & role-permission relations
        Permission::query()->delete();

        $permissions = [

            // Dashboard
            'admin.dashboard.view',

            // Users
            'admin.users.index',
            'admin.users.show',
            'admin.users.destroy',

            // Sub Admin
            'admin.sub-admin.index',
            'admin.sub-admin.create',
            'admin.sub-admin.edit',
            'admin.sub-admin.delete',

            // Banners
            'admin.banners.index',
            'admin.banners.create',
            'admin.banners.edit',
            'admin.banners.delete',

            // Products
            'admin.products.auction',
            'admin.products.selling',
            'admin.product.product-details',

            // Categories
            'admin.category.index',
            'admin.category.create',
            'admin.category.edit',
            'admin.category.delete',

            // SubCategories
            'admin.subcategory.index',
            'admin.subcategory.create',
            'admin.subcategory.edit',
            'admin.subcategory.delete',

            // Interests
            'admin.interests.index',
            'admin.interests.create',
            'admin.interests.edit',
            'admin.interests.delete',

            // Permissions
            'admin.permission.index',

            // // Subscriptions
            // 'admin.subscription.index',
            // 'admin.subscription.create',
            // 'admin.subscription.edit',
            // 'admin.subscription.destroy',

            // Withdraws
            'admin.withdraws.index',
            'admin.withdraws.update-status',

            // Contents
            'admin.contents.index',
            'admin.contents.show',
            'admin.contents.edit',

            // Order Cancel Reason
            'admin.order-cancel-reason.index',
            'admin.order-cancel-reason.create',
            'admin.order-cancel-reason.edit',
            'admin.order-cancel-reason.store',
            'admin.order-cancel-reason.show',
            'admin.order-cancel-reason.update',
            'admin.order-cancel-reason.destroy',

            // Wallet & Bidding Rules
            'admin.minimum-wallet-balance',
            'admin.bidding-terms-conditions',
            'admin.penalty-unpaid-invoice',
            'admin.auction-product-withdraw-charge',

            // Settings
            'admin.site-settings',
            'admin.version-settings.index',
            'admin.version-index',
            'admin.version-settings.update',

            // Info Settings
            'admin.info-settings.index',
            'admin.info-settings.create',
            'admin.info-settings.store',
            'admin.info-settings.edit',
            'admin.info-settings.update',
            'admin.info-settings.destroy',
            'admin.info-settings.update-status',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }
    }
}

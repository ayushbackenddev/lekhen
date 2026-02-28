<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SubscriptionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Define the subscriptions data
        $subscriptions = [
            [
                'name' => 'Free Plan',
                'price' => '0',
                'period_of_time' => '0',
                'details' => '<ul><li>500 items max</li><li>Max item price:<ul><li>1,000,000 FCFA ($1,600)</li>
                    </ul></li><li>No auctions/bids</li><li>No verification needed</li></ul>',
                'plan_type' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Community Plan',
                'price' => '2.4',
                'period_of_time' => '3',
                'details' => '<ul><li>Unlimited items</li><li>No item price limit</li><li>Auctions/bids allowed</li>
                    <li>Verification available</li><li>Bronze/Silver/Gold awards</li></ul>',
                'plan_type' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Community Plan',
                'price' => '4',
                'period_of_time' => '6',
                'details' => '<ul><li>Unlimited items</li><li>No item price limit</li><li>Auctions/bids allowed</li>
                    <li>Verification available</li><li>Bronze/Silver/Gold awards</li></ul>',
                'plan_type' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Community Plan',
                'price' => '8',
                'period_of_time' => '12',
                'details' => '<ul><li>Unlimited items</li><li>No item price limit</li><li>Auctions/bids allowed</li>
                    <li>Verification available</li><li>Bronze/Silver/Gold awards</li></ul>',
                'plan_type' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Business Plan',
                'price' => '4',
                'period_of_time' => '3',
                'details' => '<ul><li>Unlimited items</li><li>No item price limit</li><li>Auctions/bids allowed</li>
                    <li>Automatically verified</li><li>Bronze/Silver/Gold awards</li><li>Payment through the app</li>
                    <li>Return/refund possible</li></ul>',
                'plan_type' => 3,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Business Plan',
                'price' => '8',
                'period_of_time' => '6',
                'details' => '<ul><li>Unlimited items</li><li>No item price limit</li><li>Auctions/bids allowed</li>
                    <li>Automatically verified</li><li>Bronze/Silver/Gold awards</li><li>Payment through the app</li>
                    <li>Return/refund possible</li></ul>',
                'plan_type' => 3,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Business Plan',
                'price' => '12',
                'period_of_time' => '12',
                'details' => '<ul><li>Unlimited items</li><li>No item price limit</li><li>Auctions/bids allowed</li>
                    <li>Automatically verified</li><li>Bronze/Silver/Gold awards</li><li>Payment through the app</li>
                    <li>Return/refund possible</li></ul>',
                'plan_type' => 3,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        // Clear the table before seeding
        DB::table('subscriptions')->truncate();

        // Insert subscriptions into the database
        foreach ($subscriptions as $subscription) {
            DB::table('subscriptions')->insert($subscription);
        }
    }
}

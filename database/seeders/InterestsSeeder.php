<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class InterestsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $interests = [
            [
                'name' => 'Gaming',
                'image' => '',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Dancing & Singing',
                'image' => '',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Language',
                'image' => '',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Movie',
                'image' => '',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Art',
                'image' => '',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Book & Novel',
                'image' => '',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Architecture',
                'image' => '',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Photography',
                'image' => '',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Fashion',
                'image' => '',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Writing',
                'image' => '',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Nature & Plant',
                'image' => '',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Painting',
                'image' => '',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Football',
                'image' => '',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Animals',
                'image' => '',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'People & Society',
                'image' => '',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Gym & Fitness',
                'image' => '',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Food & Drink',
                'image' => '',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Travel & Places',
                'image' => '',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        DB::table('interests')->insert($interests);
    }
}

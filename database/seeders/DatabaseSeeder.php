<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Seeds the database with every piece of content currently hardcoded in the
 * React frontend, so the site renders identically the moment it goes dynamic.
 *
 * Order matters: categories before tests, sections before section items.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            SettingSeeder::class,
            MenuAndSocialSeeder::class,
            WorkingHourSeeder::class,
            TestCategorySeeder::class,
            LabTestSeeder::class,
            SectionSeeder::class,
            SpecialtySeeder::class,
            GallerySeeder::class,
            PartnerSeeder::class,
            FaqSeeder::class,
            CouponSeeder::class,
        ]);
    }
}

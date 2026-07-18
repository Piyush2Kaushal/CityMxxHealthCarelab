<?php

namespace Database\Seeders;

use App\Models\TestCategory;
use Illuminate\Database\Seeder;

class TestCategorySeeder extends Seeder
{
    /** Display order matches the CATEGORIES array in src/lib/labTests.ts exactly. */
    public function run(): void
    {
        $categories = [
            'Stool Test',
            'Blood Test',
            'Plasma Test',
            'Swab Test',
            'Urine Test',
            'Laboratory Testing Services',
            'Sputum Test',
        ];

        foreach ($categories as $i => $name) {
            TestCategory::updateOrCreate(
                ['slug' => \Illuminate\Support\Str::slug($name)],
                ['name' => $name, 'is_active' => true, 'sort_order' => $i + 1]
            );
        }
    }
}

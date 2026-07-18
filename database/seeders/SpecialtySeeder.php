<?php

namespace Database\Seeders;

use App\Models\Specialty;
use Illuminate\Database\Seeder;

class SpecialtySeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['Advanced Pathology Lab',     'https://www.multipathlab.com/img/Advanced-Pathology-Lab.png'],
            ['Fully Automated Machines',   'https://www.multipathlab.com/img/Fully-Automated-Machines.png'],
            ['Home Sample Collection',     'https://www.multipathlab.com/img/Home-Sample-Collection.png'],
            ['Fast Report Delivery',       'https://www.multipathlab.com/img/Fast-Report-Delivery.png'],
            ['Online Reports',             'https://www.multipathlab.com/img/Online-Reports.png'],
            ['NABL Certified Labs',        'https://www.multipathlab.com/img/about.jpg'],
        ];

        foreach ($items as $i => [$title, $image]) {
            Specialty::updateOrCreate(
                ['title' => $title],
                ['image_url' => $image, 'is_active' => true, 'sort_order' => $i + 1]
            );
        }
    }
}

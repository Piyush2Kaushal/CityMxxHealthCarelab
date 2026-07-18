<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    public function run(): void
    {
        $faqs = [
            [
                'Which is the nearest landmark to CityMaxx Healthcare Lab?',
                'CityMaxx Healthcare Lab is located opposite Ankur Nursing Home, Sector 17, Kurukshetra, Haryana — a well-known and easily accessible location via various modes of transport.',
            ],
            [
                'What are the hours of operation?',
                "We're open Monday to Saturday from 7:00 AM to 7:00/7:30 PM (timing varies slightly by day), and on Sunday from 7:00 AM to 2:00 PM.",
            ],
            [
                'What services does CityMaxx Healthcare Lab offer?',
                'We offer diagnostic centre services, pathology lab testing, blood testing services, general laboratory testing services, and laboratory testing services for water.',
            ],
            [
                'Is the lab wheelchair accessible?',
                'Yes, CityMaxx Healthcare Lab has wheelchair accessible car parking as well as a wheelchair accessible entrance and exit.',
            ],
        ];

        foreach ($faqs as $i => [$q, $a]) {
            Faq::updateOrCreate(
                ['question' => $q],
                ['page' => 'about', 'answer' => $a, 'is_active' => true, 'sort_order' => $i + 1]
            );
        }
    }
}

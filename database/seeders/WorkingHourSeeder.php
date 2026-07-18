<?php

namespace Database\Seeders;

use App\Models\WorkingHour;
use Illuminate\Database\Seeder;

class WorkingHourSeeder extends Seeder
{
    public function run(): void
    {
        $days = [
            [0, 'Monday',    '7:00 AM – 7:30 PM'],
            [1, 'Tuesday',   '7:00 AM – 7:00 PM'],
            [2, 'Wednesday', '7:00 AM – 7:30 PM'],
            [3, 'Thursday',  '7:00 AM – 7:00 PM'],
            [4, 'Friday',    '7:00 AM – 7:30 PM'],
            [5, 'Saturday',  '7:00 AM – 7:30 PM'],
            [6, 'Sunday',    '7:00 AM – 2:00 PM'],
        ];

        foreach ($days as [$index, $day, $hours]) {
            WorkingHour::updateOrCreate(
                ['day_index' => $index],
                ['day' => $day, 'hours' => $hours, 'is_closed' => false, 'is_active' => true]
            );
        }
    }
}

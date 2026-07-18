<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use App\Models\SocialLink;
use Illuminate\Database\Seeder;

class MenuAndSocialSeeder extends Seeder
{
    public function run(): void
    {
        $header = [
            ['Home', '/'],
            ['About', '/about'],
            ['Service', '/service'],
            ['Contact', '/contact'],
        ];

        foreach ($header as $i => [$label, $url]) {
            MenuItem::updateOrCreate(
                ['location' => 'header', 'label' => $label],
                ['url' => $url, 'is_active' => true, 'sort_order' => $i + 1]
            );
        }

        $footer = [
            ['Home', '/'],
            ['About', '/about'],
            ['Services', '/service'],
            ['Contact', '/contact'],
        ];

        foreach ($footer as $i => [$label, $url]) {
            MenuItem::updateOrCreate(
                ['location' => 'footer', 'label' => $label],
                ['url' => $url, 'is_active' => true, 'sort_order' => $i + 1]
            );
        }

        $socials = [
            ['facebook', 'Facebook', 'https://www.facebook.com/citymaxxkkr/'],
            ['instagram', 'Instagram', '#'],
        ];

        foreach ($socials as $i => [$platform, $icon, $url]) {
            SocialLink::updateOrCreate(
                ['platform' => $platform],
                ['icon' => $icon, 'url' => $url, 'is_active' => true, 'sort_order' => $i + 1]
            );
        }
    }
}

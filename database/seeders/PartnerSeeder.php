<?php

namespace Database\Seeders;

use App\Models\Partner;
use Illuminate\Database\Seeder;

/**
 * One row serves three places: the Brands strip on Home (short_name + logo),
 * the detailed cards on About (points), and the Search Test modal
 * (reference_price). Previously all three had separate hardcoded arrays.
 */
class PartnerSeeder extends Seeder
{
    public function run(): void
    {
        $partners = [
            [
                'name'       => 'Max Lab by Max Hospitals',
                'short_name' => 'Max Lab',
                'logo'       => '/partner1.jpg',
                'price'      => 3445,
                'points'     => [
                    'Backed by Max Healthcare, ensuring hospital-grade diagnostic standards.',
                    'Offers home sample collection with real-time tracking through their app.',
                    'Uses automated lab technology to minimize manual errors and improve precision.',
                    'Provides integrated reports that combine pathology insights with physician recommendations.',
                ],
            ],
            [
                'name'       => 'Apollo Diagnostics',
                'short_name' => 'Apollo Diagnostics',
                'logo'       => '/partner2.jpg',
                'price'      => 3445,
                'points'     => [
                    'Part of Apollo Hospitals, giving access to a wide referral network of specialists.',
                    'Strong presence across India with a large number of collection centers.',
                    'Implements stringent quality checks through NABL-accredited labs.',
                    'Offers preventive health packages tailored to different age groups and lifestyles.',
                ],
            ],
            [
                'name'       => 'Metropolis — The Pathology Specialist',
                'short_name' => 'Metropolis',
                'logo'       => '/partner3.jpg',
                'price'      => 3445,
                'points'     => [
                    'Known for specialized tests, including molecular diagnostics and genetic panels.',
                    "Operates one of India's largest reference laboratories with high-end automated systems.",
                    'Runs proficiency testing programs to maintain consistent accuracy across centers.',
                    'Provides detailed, clinician-friendly reports with interpretive comments.',
                ],
            ],
            [
                'name'       => 'Accuprobe Path Lab',
                'short_name' => 'Accuprobe',
                'logo'       => '/partner4.jpg',
                'price'      => 3445,
                'points'     => [
                    'Focuses on affordable diagnostics while maintaining standardized testing protocols.',
                    'Offers fast turnaround times for most routine investigations.',
                    'Utilizes barcoding and sample-tracking systems for secure handling.',
                    'Provides customized corporate and community screening programs.',
                ],
            ],
        ];

        foreach ($partners as $i => $p) {
            Partner::updateOrCreate(
                ['name' => $p['name']],
                [
                    'short_name'      => $p['short_name'],
                    'logo_url'        => $p['logo'],
                    'points'          => $p['points'],
                    'reference_price' => $p['price'],
                    'show_on_home'    => true,
                    'show_on_about'   => true,
                    'is_active'       => true,
                    'sort_order'      => $i + 1,
                ]
            );
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\Coupon;
use Illuminate\Database\Seeder;

class CouponSeeder extends Seeder
{
    public function run(): void
    {
        $coupons = [
            [
                'code'        => 'FIRST20',
                'title'       => 'First Checkup Discount',
                'description' => '20% off on your first booking with us.',
                'badge'       => '20% OFF',
                'type'        => 'percent',
                'value'       => 20,
                'valid_till'  => '2026-08-31',
            ],
            [
                'code'        => 'HEALTH100',
                'title'       => 'Full Body Checkup',
                'description' => 'Flat ₹100 off on Complete Health Checkup.',
                'badge'       => '₹100 OFF',
                'type'        => 'fixed',
                'value'       => 100,
                'valid_till'  => '2026-08-31',
            ],
            [
                'code'        => 'FAMILY15',
                'title'       => 'Family Package',
                'description' => '15% off when you book for 3+ members.',
                'badge'       => '15% OFF',
                'type'        => 'percent',
                'value'       => 15,
                'valid_till'  => '2026-09-30',
            ],
        ];

        foreach ($coupons as $i => $c) {
            Coupon::updateOrCreate(
                ['code' => $c['code']],
                [
                    'title'          => $c['title'],
                    'description'    => $c['description'],
                    'badge'          => $c['badge'],
                    'discount_type'  => $c['type'],
                    'discount_value' => $c['value'],
                    'valid_from'     => now()->toDateString(),
                    'valid_till'     => $c['valid_till'],
                    'is_active'      => true,
                    'sort_order'     => $i + 1,
                ]
            );
        }
    }
}

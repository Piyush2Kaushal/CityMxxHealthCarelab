<?php

namespace Database\Seeders;

use App\Models\GalleryImage;
use Illuminate\Database\Seeder;

class GallerySeeder extends Seeder
{
    public function run(): void
    {
        $images = [
            ['https://images.unsplash.com/photo-1579154204601-01588f351e67?auto=format&fit=crop&w=800&h=1000&q=70', 'Hematology testing at CityMaxx Healthcare Lab'],
            ['https://images.unsplash.com/photo-1581091226825-a6a2a5aee158?auto=format&fit=crop&w=800&h=650&q=70',  'Inside our diagnostic laboratory'],
            ['https://images.unsplash.com/photo-1532187863486-abf9dbad1b69?auto=format&fit=crop&w=800&h=850&q=70',  'Biochemistry analysis equipment'],
            ['https://images.unsplash.com/photo-1554475901-4538ddfbccc2?auto=format&fit=crop&w=800&h=1050&q=70',    'Microbiology testing station'],
            ['https://images.unsplash.com/photo-1576086213369-97a306d36557?auto=format&fit=crop&w=800&h=700&q=70',  'Immunology and serology lab work'],
            ['https://images.unsplash.com/photo-1581093588401-fbb62a02f120?auto=format&fit=crop&w=800&h=950&q=70',  'Hormonal test sample analysis'],
            ['https://images.unsplash.com/photo-1530026405186-ed1f139313f8?auto=format&fit=crop&w=800&h=600&q=70',  'Vitamin and mineral panel testing'],
            ['https://images.unsplash.com/photo-1582719508461-905c673771fd?auto=format&fit=crop&w=800&h=900&q=70',  'Advanced diagnostic equipment in our lab'],
        ];

        foreach ($images as $i => [$src, $alt]) {
            GalleryImage::updateOrCreate(
                ['alt_text' => $alt],
                ['image_url' => $src, 'is_active' => true, 'sort_order' => $i + 1]
            );
        }
    }
}

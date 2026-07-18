<?php

namespace Database\Seeders;

use App\Models\Section;
use App\Models\SectionItem;
use Illuminate\Database\Seeder;

/**
 * Every heading, eyebrow label, paragraph, CTA and bullet list currently
 * hardcoded in the React components, lifted into the database.
 *
 * A section's `key` is the contract with the frontend — the component looks
 * itself up by key. Keys are therefore stable and never user-editable.
 */
class SectionSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->sections() as $i => $s) {
            $section = Section::updateOrCreate(
                ['page' => $s['page'], 'key' => $s['key']],
                [
                    'label'      => $s['label'],
                    'eyebrow'    => $s['eyebrow']    ?? null,
                    'heading'    => $s['heading']    ?? null,
                    'subheading' => $s['subheading'] ?? null,
                    'body'       => $s['body']       ?? null,
                    'cta_label'  => $s['cta_label']  ?? null,
                    'cta_url'    => $s['cta_url']    ?? null,
                    'image_url'  => $s['image_url']  ?? null,
                    'extra'      => $s['extra']      ?? null,
                    'is_active'  => true,
                    'sort_order' => $i + 1,
                ]
            );

            foreach ($s['items'] ?? [] as $j => $item) {
                SectionItem::updateOrCreate(
                    ['section_id' => $section->id, 'title' => $item['title']],
                    [
                        'body'       => $item['body'] ?? null,
                        'icon'       => $item['icon'] ?? null,
                        'is_active'  => true,
                        'sort_order' => $j + 1,
                    ]
                );
            }
        }
    }

    private function sections(): array
    {
        return [
            // ================= HOME =================
            [
                'page'      => 'home',
                'key'       => 'hero',
                'label'     => 'Home — Hero Banner',
                'heading'   => 'Book Test From Trusted Lab And Compare Prices',
                'image_url' => '/Hero1.png',
                'cta_label' => 'Book Now via WhatsApp',
                'cta_url'   => 'whatsapp',   // resolved from the whatsapp_number setting
            ],
            [
                'page'      => 'home',
                'key'       => 'about',
                'label'     => 'Home — About Section',
                'eyebrow'   => 'About Us',
                'heading'   => "The World's Best Path Lab That You Can Trust",
                'body'      => 'Established in February 2009, CityMaxx Healthcare Lab is one of the leading laboratory testing service providers in Kurukshetra, offering diagnostic, pathology, blood and water testing services backed by modern, automated equipment. Conveniently located in Sector 17, opposite Ankur Nursing Home, our dedicated and professional team is committed to delivering accurate, timely results with free home sample collection across Kurukshetra.',
                'image_url' => '/About.png',
                'cta_label' => 'Book Now',
                'cta_url'   => '#contact',
                'items'     => [
                    ['title' => 'Serving Since 2009',    'icon' => 'CheckCircle2'],
                    ['title' => 'Fair Prices',           'icon' => 'CheckCircle2'],
                    ['title' => 'Professional Staff',    'icon' => 'CheckCircle2'],
                    ['title' => 'Wheelchair Accessible', 'icon' => 'CheckCircle2'],
                ],
            ],
            [
                'page'    => 'home',
                'key'     => 'brands',
                'label'   => 'Home — Brand Collaborators',
                'eyebrow' => 'Brand Collaborators',
            ],
            [
                'page'    => 'home',
                'key'     => 'specialties',
                'label'   => 'Home — Our Specialties',
                'eyebrow' => 'Our Specialties',
                'heading' => 'Comprehensive Diagnostic Services',
                'body'    => 'From routine blood work to advanced diagnostics — all delivered with speed, accuracy and care from NABL certified labs.',
            ],
            [
                'page'    => 'home',
                'key'     => 'gallery',
                'label'   => 'Home — Lab Gallery',
                'eyebrow' => 'Our Laboratory',
                'heading' => 'Take A Look Inside Our Lab',
                'body'    => 'A glimpse of the equipment, precision and care behind every report we deliver.',
            ],
            [
                'page'    => 'home',
                'key'     => 'why_choose',
                'label'   => 'Home — Why Choose Us',
                'eyebrow' => 'Why Choose',
                'items'   => [
                    ['title' => 'Quick reporting time',        'icon' => 'CheckCircle2'],
                    ['title' => 'Latest automated analyzers',  'icon' => 'CheckCircle2'],
                    ['title' => 'Trained phlebotomists',       'icon' => 'CheckCircle2'],
                    ['title' => 'Home sample collection',      'icon' => 'CheckCircle2'],
                    ['title' => 'Affordable pricing',          'icon' => 'CheckCircle2'],
                    ['title' => 'Confidential reporting',      'icon' => 'CheckCircle2'],
                    ['title' => 'ISO/NABL',                    'icon' => 'CheckCircle2'],
                ],
            ],
            [
                'page'      => 'home',
                'key'       => 'working_hours',
                'label'     => 'Home — Working Hours',
                'eyebrow'   => 'Working Hours',
                'heading'   => "We're Open All 7 Days",
                'body'      => 'No closed days, no waiting for Mondays. Walk in, book a home collection, or drop by whenever it suits your schedule — our lab is ready for you all week.',
                'subheading'=> 'Open Mon–Sat, 7:00 AM – 7:30 PM',
                'cta_label' => 'Book Now',
                'cta_url'   => '#contact',
            ],
            [
                'page'      => 'home',
                'key'       => 'popular_tests',
                'label'     => 'Home — Popular Tests',
                'eyebrow'   => 'Popular Tests',
                'heading'   => 'Top Tests Recommended by Doctors',
                'body'      => 'Note: The prices are indicative, and actual charges may vary.',
                'cta_label' => 'Book Now',
                'cta_url'   => '#contact',
            ],

            // ================= ABOUT =================
            [
                'page'      => 'about',
                'key'       => 'banner',
                'label'     => 'About — Page Banner',
                'heading'   => 'About Us',
                'image_url' => 'https://images.unsplash.com/photo-1581091226825-a6a2a5aee158?auto=format&fit=crop&w=1600&q=70',
            ],
            [
                'page'      => 'about',
                'key'       => 'intro',
                'label'     => 'About — Main Content',
                'eyebrow'   => 'About Us',
                'heading'   => 'Delivering trusted reports with the highest diagnostic standards',
                'body'      => 'CityMaxx Healthcare Lab, established in February 2009, is one of the leading laboratory testing service providers in Kurukshetra. Known for our reliability and quality, we serve both local residents and customers from other parts of Kurukshetra, and have built a strong reputation in the diagnostics industry by prioritizing customer satisfaction alongside the quality of our services. Our dedicated, professional team is committed to delivering accurate and timely results, backed by NABL-grade quality standards and modern automated equipment. Conveniently located in Sector 17, opposite Ankur Nursing Home, the lab is easily accessible via various modes of transport — walk in, or book a free home sample collection anywhere in Kurukshetra.',
                'image_url' => '/About.png',
                'cta_label' => 'Book Now',
                'cta_url'   => 'whatsapp',
                'items'     => [
                    ['title' => 'Award Winning',         'icon' => 'CheckCircle2'],
                    ['title' => 'Fair Prices',           'icon' => 'CheckCircle2'],
                    ['title' => 'Professional Staff',    'icon' => 'CheckCircle2'],
                    ['title' => 'Serving Since 2009',    'icon' => 'CheckCircle2'],
                    ['title' => 'Wheelchair Accessible', 'icon' => 'CheckCircle2'],
                ],
            ],
            [
                'page'    => 'about',
                'key'     => 'mission',
                'label'   => 'About — Our Mission',
                'eyebrow' => 'Our Mission',
                'items'   => [
                    ['title' => 'Ensure fast and accurate reporting'],
                    ['title' => 'Provide accessible diagnostic services'],
                    ['title' => 'Maintain international quality standards'],
                    ['title' => 'Support preventive and curative healthcare'],
                ],
            ],
            [
                'page'    => 'about',
                'key'     => 'vision',
                'label'   => 'About — Our Vision',
                'eyebrow' => 'Our Vision',
                'body'    => 'To become the most trusted diagnostic lab known for accuracy, technology and patient-centric care.',
            ],
            [
                'page'    => 'about',
                'key'     => 'services_offered',
                'label'   => 'About — Services Offered',
                'eyebrow' => 'Services Offered',
                'items'   => [
                    ['title' => 'Diagnostic Centre Services'],
                    ['title' => 'Pathology Lab Testing'],
                    ['title' => 'Blood Testing Services'],
                    ['title' => 'General Laboratory Testing Services'],
                    ['title' => 'Laboratory Testing Services for Water'],
                ],
            ],
            [
                'page'    => 'about',
                'key'     => 'facilities',
                'label'   => 'About — Facilities',
                'eyebrow' => 'Facilities',
                'items'   => [
                    ['title' => 'Wheelchair Accessible Car Parking'],
                    ['title' => 'Wheelchair Accessible Entrance and Exit'],
                ],
            ],
            [
                'page'      => 'about',
                'key'       => 'search_test',
                'label'     => 'About — Search Test Button',
                'cta_label' => 'Search Test',
            ],
            [
                'page'    => 'about',
                'key'     => 'faq',
                'label'   => 'About — FAQ Heading',
                'eyebrow' => 'FAQs',
                'heading' => 'Frequently Asked Questions',
            ],

            // ================= SERVICE =================
            [
                'page'      => 'service',
                'key'       => 'banner',
                'label'     => 'Services — Page Banner',
                'heading'   => 'Services',
                'image_url' => 'https://images.unsplash.com/photo-1581091226825-a6a2a5aee158?auto=format&fit=crop&w=1600&q=70',
            ],
            [
                'page'    => 'service',
                'key'     => 'intro',
                'label'   => 'Services — Heading',
                'eyebrow' => 'Our Services',
                'heading' => 'We Offer The Best Quality Path Lab Services',
                'body'    => 'Note: The prices are indicative, and actual charges may vary.',
            ],

            // ================= CONTACT =================
            [
                'page'      => 'contact',
                'key'       => 'banner',
                'label'     => 'Contact — Page Banner',
                'heading'   => 'Contact Us',
                'image_url' => 'https://images.unsplash.com/photo-1581091226825-a6a2a5aee158?auto=format&fit=crop&w=1600&q=70',
            ],
            [
                'page'      => 'contact',
                'key'       => 'intro',
                'label'     => 'Contact — Heading',
                'eyebrow'   => 'Contact Us',
                'heading'   => 'Feel Free To Contact Us',
                'cta_label' => 'Submit',
            ],

            // ================= GLOBAL =================
            [
                'page'    => 'global',
                'key'     => 'newsletter',
                'label'   => 'Global — Newsletter Bar',
                'heading' => 'Subscribe to our newsletter',
                'body'    => 'Get updates on health packages and offers.',
                'cta_label' => 'Sign Up',
            ],
            [
                'page'    => 'global',
                'key'     => 'coupons_modal',
                'label'   => 'Global — Coupons Modal',
                'heading' => 'Exclusive Coupons',
                'body'    => 'Apply a code at checkout or share it with our team while booking.',
                'cta_label' => 'View Coupons',
            ],
        ];
    }
}

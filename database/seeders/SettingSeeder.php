<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Every literal string that appears in more than one component — phone,
 * email, address, WhatsApp number, map embed — becomes a setting, so the
 * admin changes it once and it updates everywhere.
 */
class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            // ---- General ----
            ['general', 'site_name', 'CityMaxx Healthcare Lab', 'string', 'Site Name', null, 1],
            ['general', 'site_tagline', 'The World\'s Best Path Lab That You Can Trust', 'string', 'Tagline', null, 2],
            ['general', 'serving_area', 'Serving Kurukshetra, Haryana', 'string', 'Serving Area', 'Shown under the contact forms', 3],
            ['general', 'footer_credit', 'adaptsuite', 'string', 'Footer Credit', null, 4],
            ['general', 'established_year', '2009', 'string', 'Established Year', null, 5],

            // ---- Contact ----
            ['contact', 'contact_phone', '+91 99912 30456', 'string', 'Phone Number', 'Displayed in the top bar and footer', 1],
            ['contact', 'contact_phone_raw', '+919991230456', 'string', 'Phone (tel: link)', 'Digits only, with country code', 2],
            ['contact', 'contact_email', 'citymaxxkkr@gmail.com', 'string', 'Email Address', null, 3],
            ['contact', 'contact_address', 'CityMaxx Healthcare Lab, Opp. Shop No. 3, Near Indra Colony, Kurukshetra, Haryana 136118', 'text', 'Full Address', null, 4],
            ['contact', 'whatsapp_number', '919991230456', 'string', 'WhatsApp Number', 'Country code + number, no + or spaces', 5],
            ['contact', 'whatsapp_default_message', 'Hello, I would like to enquire about test booking and home sample collection.', 'text', 'Default WhatsApp Message', 'Pre-filled when someone taps Book Now', 6],

            // ---- Maps ----
            ['maps', 'map_embed_url', 'https://www.google.com/maps?q=CityMaxx+Healthcare+Lab,+Opp.+Shop+No.+3,+Near+Indra+Colony,+Kurukshetra,+Haryana+136118&output=embed', 'url', 'Map Embed URL', 'Google Maps embed src', 1],
            ['maps', 'map_link_url', 'https://maps.app.goo.gl/zSgDMJMshAKoEANU6', 'url', 'Open in Maps Link', null, 2],

            // ---- Contact popup ----
            ['popup', 'popup_enabled', '1', 'boolean', 'Enable Contact Popup', 'Shows once per session', 1],
            ['popup', 'popup_delay_ms', '5000', 'integer', 'Popup Delay (ms)', 'How long before it appears', 2],
            ['popup', 'popup_title', 'Contact Us', 'string', 'Popup Title', null, 3],

            // ---- Banners ----
            ['general', 'page_banner_image', 'https://images.unsplash.com/photo-1581091226825-a6a2a5aee158?auto=format&fit=crop&w=1600&q=70', 'image', 'Inner Page Banner', 'Background image on About / Services / Contact banners', 6],

            // ---- Notes ----
            ['general', 'price_disclaimer', 'Note: The prices are indicative, and actual charges may vary.', 'text', 'Price Disclaimer', null, 7],

            // ---- SEO ----
            ['seo', 'meta_title', 'CityMaxx Healthcare Lab — Pathology & Diagnostic Lab in Kurukshetra', 'string', 'Meta Title', null, 1],
            ['seo', 'meta_description', 'NABL-grade diagnostic and pathology lab in Kurukshetra. Blood tests, urine tests, health packages and free home sample collection.', 'text', 'Meta Description', 'Keep under 160 characters', 2],
            ['seo', 'meta_keywords', 'pathology lab Kurukshetra, blood test, diagnostic centre, home sample collection', 'text', 'Meta Keywords', null, 3],

            // ---- Newsletter ----
            ['general', 'newsletter_heading', 'Subscribe to our newsletter', 'string', 'Newsletter Heading', null, 8],
            ['general', 'newsletter_subheading', 'Get updates on health packages and offers.', 'string', 'Newsletter Subheading', null, 9],
        ];

        foreach ($settings as [$group, $key, $value, $type, $label, $hint, $order]) {
            Setting::updateOrCreate(
                ['key' => $key],
                [
                    'group'      => $group,
                    'value'      => $value,
                    'type'       => $type,
                    'label'      => $label,
                    'hint'       => $hint,
                    'is_public'  => true,
                    'sort_order' => $order,
                ]
            );
        }
    }
}

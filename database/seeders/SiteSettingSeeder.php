<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

class SiteSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            // General / Branding
            ['general', 'site_name', 'Every Days Tool'],
            ['general', 'site_tagline', 'Every Tool You Need, Every Day.'],
            ['general', 'contact_email', 'support@everydaystool.com'],
            ['general', 'default_theme', 'light'],
            ['general', 'free_first_notice', 'All tools and exports are 100% free. Supported by non-intrusive ads and clearly disclosed affiliate partners.'],

            // Fair-Use Defaults (Free-First, No Paywalls)
            ['fair_use', 'fair_use_enabled', '1'],
            ['fair_use', 'pdf_daily_guest', '5'],
            ['fair_use', 'pdf_daily_user', '15'],
            ['fair_use', 'mock_rows_guest', '500'],
            ['fair_use', 'mock_rows_user', '2000'],
            ['fair_use', 'url_scan_guest', '3'],
            ['fair_use', 'url_scan_user', '10'],
            ['fair_use', 'ai_gen_daily_guest', '5'],
            ['fair_use', 'ai_gen_daily_user', '20'],
            ['fair_use', 'api_rpm_guest', '30'],
            ['fair_use', 'api_rpm_user', '60'],

            // SEO Defaults
            ['seo', 'meta_title_suffix', ' | Every Days Tool'],
            ['seo', 'default_meta_description', 'Discover Every Days Tool, your all-in-one online platform for free calculators, AI tools, PDF utilities, image converters, developer tools and everyday productivity solutions. Fast, easy and accessible online.'],
            ['seo', 'robots_index', '1'],
            ['seo', 'google_site_verification', ''],
            ['seo', 'bing_site_verification', ''],
            ['seo', 'ga4_measurement_id', ''],

            // Ads & Affiliates
            ['monetization', 'ads_enabled', '1'],
            ['monetization', 'ads_hide_on_sensitive_dev_tools', '1'],
            ['monetization', 'affiliate_disclosure', 'Disclosure: Some links on this page are affiliate links. Tools remain 100% free for everyone.'],
        ];

        foreach ($settings as [$group, $key, $value]) {
            SiteSetting::setValue($key, $value, $group);
        }
    }
}

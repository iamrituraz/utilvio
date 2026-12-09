<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Official Brand Identity
    |--------------------------------------------------------------------------
    */
    'name' => env('BRAND_NAME', 'Every Days Tool'),
    'short_name' => env('BRAND_SHORT_NAME', 'EveryDaysTool'),
    'tagline' => env('BRAND_TAGLINE', 'Every Tool You Need, Every Day.'),
    'category' => 'All-in-One Online Tools Platform',
    'url' => rtrim((string) env('BRAND_URL', 'https://everydaystool.com'), '/'),
    'canonical_domain' => rtrim((string) env('BRAND_CANONICAL_URL', 'https://everydaystool.com'), '/'),
    'contact_email' => env('BRAND_CONTACT_EMAIL', 'support@everydaystool.com'),
    'theme_color' => '#155EEF',
    'background_color' => '#FFFFFF',
    'locale' => 'en_US',
    'language' => 'en',

    /*
    |--------------------------------------------------------------------------
    | Global Default SEO Metadata
    |--------------------------------------------------------------------------
    */
    'seo' => [
        'default_title' => 'Every Days Tool – Free Online Calculators, AI Tools & Utilities',
        'homepage_title' => 'Every Days Tool – Free Online Tools, Calculators & AI Utilities',
        'homepage_description' => 'Explore free online tools at Every Days Tool. Use powerful calculators, AI utilities, PDF converters, image tools, developer utilities and productivity tools in one place.',
        'title_suffix' => ' | Every Days Tool',
        'default_description' => 'Discover Every Days Tool, your all-in-one online platform for free calculators, AI tools, PDF utilities, image converters, developer tools and everyday productivity solutions. Fast, easy and accessible online.',
        'default_keywords' => 'online tools, free online tools, online calculators, AI tools, PDF tools, image tools, developer tools, online converters, productivity tools, business tools, free calculators, everyday utilities',
        'og_image' => '/assets/images/every-days-tool-og.png',
        'og_image_width' => 1200,
        'og_image_height' => 630,
        'logo' => '/assets/images/every-days-tool-logo.svg',
    ],

    /*
    |--------------------------------------------------------------------------
    | Search Console & Analytics Configuration Placeholders
    |--------------------------------------------------------------------------
    | Leave empty until verified site tokens / IDs are configured in .env
    | or Admin -> SEO & Redirects. Never invent verification codes.
    */
    'verification' => [
        'google' => env('GOOGLE_SITE_VERIFICATION', ''),
        'bing' => env('BING_SITE_VERIFICATION', ''),
    ],
    'analytics' => [
        'ga4_measurement_id' => env('GA4_MEASUREMENT_ID', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Legacy Brand Names Normalized Automatically
    |--------------------------------------------------------------------------
    */
    'legacy_names' => [
        'ToolForge',
        'ToolNest',
    ],
    'legacy_domains' => [
        'toolforge.local',
        'ToolForge.local',
        'toolnest.local',
        'ToolNest.local',
    ],
];

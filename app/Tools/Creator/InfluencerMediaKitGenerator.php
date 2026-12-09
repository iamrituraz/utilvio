<?php

namespace App\Tools\Creator;

use App\Tools\AbstractTool;

class InfluencerMediaKitGenerator extends AbstractTool
{
    public function getSlug(): string
    {
        return 'influencer-media-kit-generator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Influencer Media Kit Generator',
            'short_description' => 'Generate a clean, exportable creator media kit (PDF/Markdown/HTML) with audience metrics, demographics, and rate card.',
            'category' => 'creator-tools',
            'tool_type' => 'creator',
            'icon' => 'file-badge',
            'methodology' => 'Builds a standardized brand-ready creator media kit summary suitable for direct PDF download or HTML/Markdown embedding.',
            'example_input' => [
                'creator_name' => 'Maya Lin',
                'handle' => '@mayabuilds',
                'niche' => 'Developer & AI Productivity',
                'followers' => 85000,
                'avg_views' => 42000,
                'engagement_rate' => 4.8,
                'top_geos' => 'US (48%), UK (16%), India (14%)',
                'rate_card' => "Dedicated Video: $2,200\n60s Integration: $1,250\nShort/Reel: $750",
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'creator_name', 'label' => 'Creator / Brand Name', 'type' => 'text', 'default' => 'Alex Creator', 'col' => 4, 'required' => true],
            ['name' => 'handle', 'label' => 'Primary Handle', 'type' => 'text', 'default' => '@alexcreator', 'col' => 4, 'required' => true],
            ['name' => 'niche', 'label' => 'Niche / Topic', 'type' => 'text', 'default' => 'Tech & Software', 'col' => 4, 'required' => true],
            ['name' => 'followers', 'label' => 'Total Followers / Subscribers', 'type' => 'number', 'default' => 50000, 'min' => 0, 'col' => 4, 'required' => true],
            ['name' => 'avg_views', 'label' => 'Avg Views per Post', 'type' => 'number', 'default' => 20000, 'min' => 0, 'col' => 4, 'required' => true],
            ['name' => 'engagement_rate', 'label' => 'Engagement Rate (%)', 'type' => 'number', 'default' => 4.2, 'min' => 0, 'max' => 100, 'step' => '0.1', 'col' => 4],
            ['name' => 'top_geos', 'label' => 'Top Audience Regions', 'type' => 'text', 'default' => 'USA (50%), Europe (25%), India (15%)', 'col' => 12],
            ['name' => 'rate_card', 'label' => 'Deliverables & Rate Card', 'type' => 'textarea', 'rows' => 4, 'default' => "Dedicated Video: $1,500\nSponsored Integration: $900", 'col' => 12],
        ];
    }

    protected function rules(): array
    {
        return [
            'creator_name' => ['required', 'string', 'max:120'],
            'handle' => ['required', 'string', 'max:80'],
            'niche' => ['required', 'string', 'max:120'],
            'followers' => ['required', 'integer', 'min:0'],
            'avg_views' => ['required', 'integer', 'min:0'],
            'engagement_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'top_geos' => ['nullable', 'string', 'max:250'],
            'rate_card' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function execute(array $input): array
    {
        $markdown = "# {$input['creator_name']} ({$input['handle']}) — Creator Media Kit\n"
            ."**Niche:** {$input['niche']}\n\n"
            ."## Audience Snapshot\n"
            .'- **Followers:** '.number_format((int) $input['followers'])."\n"
            .'- **Avg Views / Post:** '.number_format((int) $input['avg_views'])."\n"
            .'- **Engagement Rate:** '.number_format((float) ($input['engagement_rate'] ?? 0), 1)."%\n"
            .'- **Top Geographies:** '.($input['top_geos'] ?: 'Global')."\n\n"
            ."## Sponsorship Rate Card\n"
            .($input['rate_card'] ?: 'Available upon inquiry');

        return [
            'creator_name' => $input['creator_name'],
            'handle' => $input['handle'],
            'followers' => (int) $input['followers'],
            'avg_views' => (int) $input['avg_views'],
            'engagement_rate' => (float) ($input['engagement_rate'] ?? 0),
            'markdown' => $markdown,
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Creator', 'value' => $result['creator_name'].' ('.$result['handle'].')', 'accent' => 'primary'],
                ['label' => 'Audience', 'value' => number_format($result['followers']), 'accent' => 'body'],
                ['label' => 'Avg Views', 'value' => number_format($result['avg_views']), 'accent' => 'success'],
                ['label' => 'Engagement', 'value' => $result['engagement_rate'].'%', 'accent' => 'body'],
            ],
            'code_output' => [
                'label' => 'Exportable Media Kit (Markdown — click PDF above for branded PDF download)',
                'language' => 'markdown',
                'content' => $result['markdown'],
            ],
        ];
    }
}

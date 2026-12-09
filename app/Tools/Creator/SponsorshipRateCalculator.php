<?php

namespace App\Tools\Creator;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class SponsorshipRateCalculator extends AbstractTool
{
    public function getSlug(): string
    {
        return 'sponsorship-rate-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'YouTube / TikTok / Podcast Sponsorship Rate Calculator',
            'short_description' => 'Estimate fair brand sponsorship pricing ranges using average views/downloads, platform CPM benchmarks, niche value, and integration format.',
            'category' => 'creator-tools',
            'tool_type' => 'creator',
            'icon' => 'megaphone',
            'is_featured' => true,
            'is_popular' => true,
            'methodology' => 'Base Rate = (Avg Views / 1,000) × Platform CPM × Niche Multiplier × Deliverable Multiplier. Outputs conservative, target, and premium negotiation tiers.',
            'example_input' => ['platform' => 'youtube', 'avg_views' => 50000, 'niche' => 'tech_b2b', 'deliverable' => 'dedicated', 'engagement_rate_pct' => 4.5],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'platform', 'label' => 'Platform', 'type' => 'select', 'options' => ['youtube' => 'YouTube Long-Form ($25 CPM base)', 'tiktok' => 'TikTok / Reels ($12 CPM base)', 'podcast' => 'Podcast ($22 CPM base)', 'newsletter' => 'Newsletter ($30 CPM base)'], 'default' => 'youtube', 'col' => 6],
            ['name' => 'avg_views', 'label' => 'Average Views / Downloads per Post', 'type' => 'number', 'default' => 25000, 'min' => 0, 'step' => 100, 'col' => 6, 'required' => true],
            ['name' => 'niche', 'label' => 'Content Niche', 'type' => 'select', 'options' => ['general' => 'General / Lifestyle (1.0x)', 'tech_b2b' => 'Tech / SaaS / B2B (1.6x)', 'finance' => 'Finance / Investing (1.8x)', 'gaming' => 'Gaming / Entertainment (0.85x)'], 'default' => 'tech_b2b', 'col' => 4],
            ['name' => 'deliverable', 'label' => 'Integration Type', 'type' => 'select', 'options' => ['mention' => '60s Mid-Roll / Mention (1.0x)', 'dedicated' => 'Dedicated Feature / Video (1.8x)', 'bundle' => 'Multi-Platform Bundle (2.2x)'], 'default' => 'mention', 'col' => 4],
            ['name' => 'engagement_rate_pct', 'label' => 'Engagement Rate (%)', 'type' => 'number', 'default' => 3.5, 'min' => 0, 'max' => 100, 'step' => '0.1', 'col' => 4],
        ];
    }

    protected function rules(): array
    {
        return [
            'platform' => ['required', 'in:youtube,tiktok,podcast,newsletter'],
            'avg_views' => ['required', 'numeric', 'min:0'],
            'niche' => ['required', 'in:general,tech_b2b,finance,gaming'],
            'deliverable' => ['required', 'in:mention,dedicated,bundle'],
            'engagement_rate_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    public function execute(array $input): array
    {
        $baseCpm = match ($input['platform']) {
            'tiktok' => 12,
            'podcast' => 22,
            'newsletter' => 30,
            default => 25,
        };
        $nicheMult = match ($input['niche']) {
            'tech_b2b' => 1.6,
            'finance' => 1.8,
            'gaming' => 0.85,
            default => 1.0,
        };
        $delivMult = match ($input['deliverable']) {
            'dedicated' => 1.8,
            'bundle' => 2.2,
            default => 1.0,
        };
        $erBonus = 1 + min(0.5, max(0, ((float) ($input['engagement_rate_pct'] ?? 3) - 3) * 0.05));

        $target = ((float) $input['avg_views'] / 1000) * $baseCpm * $nicheMult * $delivMult * $erBonus;

        return [
            'effective_cpm' => round($baseCpm * $nicheMult * $delivMult * $erBonus, 2),
            'low_rate' => round($target * 0.8, 2),
            'target_rate' => round($target, 2),
            'premium_rate' => round($target * 1.3, 2),
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Recommended Target Rate', 'value' => DecimalMath::formatCurrency($result['target_rate'], 'USD'), 'accent' => 'primary'],
                ['label' => 'Floor Rate (-20%)', 'value' => DecimalMath::formatCurrency($result['low_rate'], 'USD'), 'accent' => 'body'],
                ['label' => 'Anchor / Premium (+30%)', 'value' => DecimalMath::formatCurrency($result['premium_rate'], 'USD'), 'accent' => 'success'],
                ['label' => 'Effective CPM', 'value' => '$'.number_format($result['effective_cpm'], 2), 'accent' => 'body'],
            ],
        ];
    }
}

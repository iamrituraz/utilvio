<?php

namespace App\Tools\Creator;

use App\Tools\AbstractTool;

class EngagementRateCalculator extends AbstractTool
{
    public function getSlug(): string
    {
        return 'engagement-rate-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Influencer Engagement Rate Calculator',
            'short_description' => 'Measure engagement rate by followers and by reach/impressions with benchmark ratings across social platforms.',
            'category' => 'creator-tools',
            'tool_type' => 'creator',
            'icon' => 'heart-handshake',
            'methodology' => "ER by Followers = ((Likes + Comments + Shares + Saves) / Followers) × 100.\nER by Reach = (Total Engagements / Reach) × 100.",
            'example_input' => ['followers' => 45000, 'reach' => 28000, 'likes' => 1450, 'comments' => 110, 'shares_saves' => 240],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'followers', 'label' => 'Followers / Subscribers', 'type' => 'number', 'default' => 20000, 'min' => 1, 'col' => 6, 'required' => true],
            ['name' => 'reach', 'label' => 'Post Reach / Views (Optional)', 'type' => 'number', 'default' => 12000, 'min' => 0, 'col' => 6],
            ['name' => 'likes', 'label' => 'Avg Likes / Reactions', 'type' => 'number', 'default' => 700, 'min' => 0, 'col' => 4, 'required' => true],
            ['name' => 'comments', 'label' => 'Avg Comments', 'type' => 'number', 'default' => 55, 'min' => 0, 'col' => 4, 'required' => true],
            ['name' => 'shares_saves', 'label' => 'Avg Shares + Saves', 'type' => 'number', 'default' => 95, 'min' => 0, 'col' => 4],
        ];
    }

    protected function rules(): array
    {
        return [
            'followers' => ['required', 'integer', 'min:1'],
            'reach' => ['nullable', 'integer', 'min:0'],
            'likes' => ['required', 'numeric', 'min:0'],
            'comments' => ['required', 'numeric', 'min:0'],
            'shares_saves' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function execute(array $input): array
    {
        $engagements = (float) $input['likes'] + (float) $input['comments'] + (float) ($input['shares_saves'] ?? 0);
        $erFollowers = ($engagements / (int) $input['followers']) * 100;
        $reach = (int) ($input['reach'] ?? 0);
        $erReach = $reach > 0 ? ($engagements / $reach) * 100 : null;

        $tier = match (true) {
            $erFollowers >= 6.0 => 'Exceptional (Top 5%)',
            $erFollowers >= 3.0 => 'High Engagement',
            $erFollowers >= 1.5 => 'Healthy Average',
            default => 'Below Average',
        };

        return [
            'total_engagements' => (int) round($engagements),
            'er_by_followers_pct' => round($erFollowers, 2),
            'er_by_reach_pct' => $erReach !== null ? round($erReach, 2) : null,
            'benchmark_rating' => $tier,
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'ER by Followers', 'value' => $result['er_by_followers_pct'].'%', 'accent' => 'primary'],
                ['label' => 'ER by Reach', 'value' => $result['er_by_reach_pct'] !== null ? $result['er_by_reach_pct'].'%' : 'N/A', 'accent' => 'success'],
                ['label' => 'Total Engagements / Post', 'value' => number_format($result['total_engagements']), 'accent' => 'body'],
                ['label' => 'Benchmark Rating', 'value' => $result['benchmark_rating'], 'accent' => 'primary'],
            ],
        ];
    }
}

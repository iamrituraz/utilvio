<?php

namespace App\Tools\SEO;

use App\Tools\AbstractTool;
use App\Tools\Developer\SitemapRobotsTesterTool;

class AiCrawlerAccessCheckerTool extends AbstractTool
{
    private const AI_BOTS = ['GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'PerplexityBot', 'Google-Extended', 'CCBot'];

    public function getSlug(): string
    {
        return 'ai-crawler-access-checker';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'AI Crawler Access Checker',
            'short_description' => 'Check robots.txt access across major AI crawlers (GPTBot, OAI-SearchBot, ClaudeBot, PerplexityBot, Google-Extended, CCBot).',
            'category' => 'seo-tools',
            'tool_type' => 'seo',
            'icon' => 'radar',
            'methodology' => 'Evaluates robots.txt directives per AI user-agent against the target path using standard longest-match robots.txt precedence.',
            'example_input' => [
                'robots_txt' => "User-agent: GPTBot\nDisallow: /private\nAllow: /\n\nUser-agent: CCBot\nDisallow: /\n\nUser-agent: *\nAllow: /",
                'path' => '/tools',
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'path', 'label' => 'URL Path to Check', 'type' => 'text', 'default' => '/', 'col' => 12, 'required' => true],
            ['name' => 'robots_txt', 'label' => 'robots.txt Content', 'type' => 'textarea', 'rows' => 7, 'default' => "User-agent: *\nAllow: /\n\nUser-agent: CCBot\nDisallow: /", 'col' => 12, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return [
            'path' => ['required', 'string', 'max:500'],
            'robots_txt' => ['required', 'string', 'max:100000'],
        ];
    }

    public function execute(array $input): array
    {
        $tester = new SitemapRobotsTesterTool;
        $results = [];
        $allowedCount = 0;

        foreach (self::AI_BOTS as $bot) {
            $res = $tester->execute([
                'user_agent' => $bot,
                'test_path' => $input['path'],
                'robots_txt' => $input['robots_txt'],
            ]);
            if ($res['allowed']) {
                $allowedCount++;
            }
            $results[] = [$bot, $res['allowed'] ? 'Allowed' : 'Blocked', $res['matched_rule']];
        }

        return [
            'allowed_count' => $allowedCount,
            'blocked_count' => count(self::AI_BOTS) - $allowedCount,
            'rows' => $results,
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'AI Bots Allowed', 'value' => $result['allowed_count'].' / '.($result['allowed_count'] + $result['blocked_count']), 'accent' => 'success'],
                ['label' => 'AI Bots Blocked', 'value' => (string) $result['blocked_count'], 'accent' => 'warning'],
            ],
            'table' => [
                'title' => 'AI Crawler Matrix',
                'headers' => ['Crawler User-Agent', 'Access', 'Matched Rule'],
                'rows' => $result['rows'],
            ],
        ];
    }
}

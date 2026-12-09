<?php

namespace App\Tools\AI;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class AiMediaCostCalculator extends AbstractTool
{
    public function getSlug(): string
    {
        return 'ai-media-cost-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'AI Image, Audio & Video API Cost Calculator',
            'short_description' => 'Estimate monthly API spend for image generation, speech-to-text transcription, text-to-speech, and video generation.',
            'category' => 'ai-tools',
            'tool_type' => 'ai_tool',
            'icon' => 'image',
            'methodology' => 'Computes multimodal API spend across configurable unit rates: per generated image, per audio minute (STT), per 1M characters (TTS), and per video second.',
            'example_input' => [
                'images_per_month' => 2000,
                'image_unit_cost' => 0.04,
                'stt_minutes_month' => 1500,
                'stt_cost_per_min' => 0.006,
                'tts_chars_month' => 500000,
                'tts_cost_per_1m_chars' => 15.0,
                'video_seconds_month' => 300,
                'video_cost_per_sec' => 0.10,
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'images_per_month', 'label' => 'Images Generated / Month', 'type' => 'number', 'default' => 1000, 'min' => 0, 'col' => 6],
            ['name' => 'image_unit_cost', 'label' => 'Cost / Image ($)', 'type' => 'number', 'default' => 0.04, 'min' => 0, 'step' => '0.001', 'col' => 6],
            ['name' => 'stt_minutes_month', 'label' => 'Audio Transcription Minutes / Month', 'type' => 'number', 'default' => 500, 'min' => 0, 'col' => 6],
            ['name' => 'stt_cost_per_min', 'label' => 'STT Cost / Min ($)', 'type' => 'number', 'default' => 0.006, 'min' => 0, 'step' => '0.001', 'col' => 6],
            ['name' => 'tts_chars_month', 'label' => 'TTS Characters / Month', 'type' => 'number', 'default' => 250000, 'min' => 0, 'col' => 6],
            ['name' => 'tts_cost_per_1m_chars', 'label' => 'TTS Cost / 1M Chars ($)', 'type' => 'number', 'default' => 15, 'min' => 0, 'step' => '0.1', 'col' => 6],
            ['name' => 'video_seconds_month', 'label' => 'AI Video Seconds / Month', 'type' => 'number', 'default' => 120, 'min' => 0, 'col' => 6],
            ['name' => 'video_cost_per_sec', 'label' => 'Video Cost / Second ($)', 'type' => 'number', 'default' => 0.10, 'min' => 0, 'step' => '0.01', 'col' => 6],
        ];
    }

    protected function rules(): array
    {
        return [
            'images_per_month' => ['required', 'numeric', 'min:0'],
            'image_unit_cost' => ['required', 'numeric', 'min:0'],
            'stt_minutes_month' => ['required', 'numeric', 'min:0'],
            'stt_cost_per_min' => ['required', 'numeric', 'min:0'],
            'tts_chars_month' => ['required', 'numeric', 'min:0'],
            'tts_cost_per_1m_chars' => ['required', 'numeric', 'min:0'],
            'video_seconds_month' => ['required', 'numeric', 'min:0'],
            'video_cost_per_sec' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function execute(array $input): array
    {
        $imgCost = (float) $input['images_per_month'] * (float) $input['image_unit_cost'];
        $sttCost = (float) $input['stt_minutes_month'] * (float) $input['stt_cost_per_min'];
        $ttsCost = ((float) $input['tts_chars_month'] / 1_000_000) * (float) $input['tts_cost_per_1m_chars'];
        $vidCost = (float) $input['video_seconds_month'] * (float) $input['video_cost_per_sec'];
        $total = $imgCost + $sttCost + $ttsCost + $vidCost;

        return [
            'image_cost' => round($imgCost, 2),
            'stt_cost' => round($sttCost, 2),
            'tts_cost' => round($ttsCost, 2),
            'video_cost' => round($vidCost, 2),
            'monthly_total' => round($total, 2),
            'annual_total' => round($total * 12, 2),
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Monthly Multimodal Spend', 'value' => DecimalMath::formatCurrency($result['monthly_total'], 'USD'), 'accent' => 'primary'],
                ['label' => 'Annual Projection', 'value' => DecimalMath::formatCurrency($result['annual_total'], 'USD'), 'accent' => 'success'],
            ],
            'table' => [
                'title' => 'Modality Cost Breakdown',
                'headers' => ['Modality', 'Monthly Cost'],
                'rows' => [
                    ['Image Generation', DecimalMath::formatCurrency($result['image_cost'], 'USD')],
                    ['Speech-to-Text (Audio)', DecimalMath::formatCurrency($result['stt_cost'], 'USD')],
                    ['Text-to-Speech', DecimalMath::formatCurrency($result['tts_cost'], 'USD')],
                    ['Video Generation', DecimalMath::formatCurrency($result['video_cost'], 'USD')],
                ],
            ],
            'chart' => [
                'type' => 'doughnut',
                'labels' => ['Image', 'STT Audio', 'TTS', 'Video'],
                'datasets' => [[
                    'data' => [$result['image_cost'], $result['stt_cost'], $result['tts_cost'], $result['video_cost']],
                    'backgroundColor' => ['#4f46e5', '#2563eb', '#16a34a', '#f59e0b'],
                ]],
            ],
        ];
    }
}

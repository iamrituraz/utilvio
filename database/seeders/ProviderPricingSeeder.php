<?php

namespace Database\Seeders;

use App\Models\PricingSource;
use App\Models\ProviderPricing;
use Illuminate\Database\Seeder;

class ProviderPricingSeeder extends Seeder
{
    public function run(): void
    {
        $sources = [
            'openai' => [
                'name' => 'OpenAI API Pricing',
                'category' => 'ai_llm',
                'source_url' => 'https://openai.com/api/pricing/',
                'effective_date' => '2026-01-15',
                'notes' => 'Standard API text & embedding rates per 1M tokens (USD).',
            ],
            'anthropic' => [
                'name' => 'Anthropic Claude API Pricing',
                'category' => 'ai_llm',
                'source_url' => 'https://www.anthropic.com/pricing',
                'effective_date' => '2026-01-15',
                'notes' => 'Messages API standard token rates per 1M tokens (USD).',
            ],
            'google' => [
                'name' => 'Google Gemini API Pricing',
                'category' => 'ai_llm',
                'source_url' => 'https://ai.google.dev/gemini-api/docs/pricing',
                'effective_date' => '2026-01-15',
                'notes' => 'Paid tier Gemini API token rates per 1M tokens (USD).',
            ],
            'groq' => [
                'name' => 'Groq Cloud Pricing',
                'category' => 'ai_llm',
                'source_url' => 'https://groq.com/pricing/',
                'effective_date' => '2026-01-15',
                'notes' => 'On-demand LPU inference rates per 1M tokens (USD).',
            ],
            'vectordb' => [
                'name' => 'Managed Vector DB Reference Pricing',
                'category' => 'vector_db',
                'source_url' => 'https://www.pinecone.io/pricing/',
                'effective_date' => '2026-01-15',
                'notes' => 'Reference serverless storage & read/write unit rates.',
            ],
        ];

        $sourceModels = [];
        foreach ($sources as $key => $src) {
            $sourceModels[$key] = PricingSource::query()->updateOrCreate(
                ['source_url' => $src['source_url']],
                array_merge($src, ['verified_at' => now(), 'status' => 'active'])
            );
        }

        // Standard rates per 1M tokens (USD)
        $models = [
            ['openai', 'OpenAI', 'llm', 'gpt-4o', '1M tokens', 2.500000, 10.000000, ['context_window' => 128000, 'cached_input' => 1.25]],
            ['openai', 'OpenAI', 'llm', 'gpt-4o-mini', '1M tokens', 0.150000, 0.600000, ['context_window' => 128000, 'cached_input' => 0.075]],
            ['openai', 'OpenAI', 'llm', 'o3-mini', '1M tokens', 1.100000, 4.400000, ['context_window' => 200000, 'cached_input' => 0.55]],
            ['openai', 'OpenAI', 'embedding', 'text-embedding-3-small', '1M tokens', 0.020000, 0.000000, ['dimensions' => 1536]],
            ['openai', 'OpenAI', 'embedding', 'text-embedding-3-large', '1M tokens', 0.130000, 0.000000, ['dimensions' => 3072]],
            ['anthropic', 'Anthropic', 'llm', 'claude-3-5-sonnet', '1M tokens', 3.000000, 15.000000, ['context_window' => 200000, 'cached_input' => 0.30]],
            ['anthropic', 'Anthropic', 'llm', 'claude-3-5-haiku', '1M tokens', 0.800000, 4.000000, ['context_window' => 200000, 'cached_input' => 0.08]],
            ['google', 'Google Gemini', 'llm', 'gemini-2.5-pro', '1M tokens', 1.250000, 10.000000, ['context_window' => 1000000]],
            ['google', 'Google Gemini', 'llm', 'gemini-2.5-flash', '1M tokens', 0.150000, 0.600000, ['context_window' => 1000000]],
            ['google', 'Google Gemini', 'embedding', 'text-embedding-004', '1M tokens', 0.010000, 0.000000, ['dimensions' => 768]],
            ['groq', 'Groq', 'llm', 'llama-3.3-70b-versatile', '1M tokens', 0.590000, 0.790000, ['context_window' => 128000]],
            ['groq', 'Groq', 'llm', 'llama-3.1-8b-instant', '1M tokens', 0.050000, 0.080000, ['context_window' => 128000]],
        ];

        foreach ($models as [$srcKey, $provider, $serviceType, $model, $unit, $inCost, $outCost, $meta]) {
            ProviderPricing::query()->updateOrCreate(
                ['provider' => $provider, 'model_or_tier' => $model, 'is_current' => true],
                [
                    'pricing_source_id' => $sourceModels[$srcKey]->id,
                    'service_type' => $serviceType,
                    'unit' => $unit,
                    'input_cost_per_unit' => $inCost,
                    'output_cost_per_unit' => $outCost,
                    'currency' => 'USD',
                    'effective_date' => '2026-01-15',
                    'verified_at' => now(),
                    'metadata' => $meta,
                    'is_current' => true,
                ]
            );
        }
    }
}

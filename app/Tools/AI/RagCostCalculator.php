<?php

namespace App\Tools\AI;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class RagCostCalculator extends AbstractTool
{
    public function getSlug(): string
    {
        return 'rag-cost-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'RAG Chunking & Vector Database Cost Calculator',
            'short_description' => 'Calculate total chunks, embedding token costs, float32 vector storage RAM/disk, and vector DB hosting estimates.',
            'category' => 'ai-tools',
            'tool_type' => 'ai_tool',
            'icon' => 'database',
            'is_new' => true,
            'methodology' => "Total Chunks = ceil(Total Tokens / (Chunk Size - Overlap)).\nRaw Vector Size = Total Chunks × Dimensions × 4 bytes (float32) + Metadata Overhead.",
            'example_input' => [
                'total_documents' => 25000,
                'avg_words_per_doc' => 1200,
                'chunk_tokens' => 500,
                'overlap_tokens' => 50,
                'embedding_dimensions' => 1536,
                'embedding_cost_per_1m' => 0.02,
                'monthly_queries' => 150000,
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'total_documents', 'label' => 'Total Documents', 'type' => 'number', 'default' => 10000, 'min' => 1, 'step' => 1, 'col' => 4, 'required' => true],
            ['name' => 'avg_words_per_doc', 'label' => 'Avg Words / Document', 'type' => 'number', 'default' => 1000, 'min' => 10, 'step' => 1, 'col' => 4, 'required' => true],
            ['name' => 'chunk_tokens', 'label' => 'Chunk Size (tokens)', 'type' => 'number', 'default' => 512, 'min' => 64, 'max' => 8192, 'step' => 1, 'col' => 4, 'required' => true],
            ['name' => 'overlap_tokens', 'label' => 'Chunk Overlap (tokens)', 'type' => 'number', 'default' => 50, 'min' => 0, 'max' => 4096, 'step' => 1, 'col' => 4],
            ['name' => 'embedding_dimensions', 'label' => 'Vector Dimensions', 'type' => 'select', 'options' => ['768' => '768 (MiniLM / Gemini)', '1024' => '1024 (Cohere / BGE)', '1536' => '1536 (OpenAI small)', '3072' => '3072 (OpenAI large)'], 'default' => '1536', 'col' => 4],
            ['name' => 'embedding_cost_per_1m', 'label' => 'Embedding Cost ($ / 1M tokens)', 'type' => 'number', 'default' => 0.02, 'min' => 0, 'step' => '0.001', 'col' => 4],
            ['name' => 'monthly_queries', 'label' => 'Monthly Search Queries', 'type' => 'number', 'default' => 100000, 'min' => 0, 'step' => 1, 'col' => 12],
        ];
    }

    protected function rules(): array
    {
        return [
            'total_documents' => ['required', 'integer', 'min:1', 'max:100000000'],
            'avg_words_per_doc' => ['required', 'numeric', 'min:1'],
            'chunk_tokens' => ['required', 'integer', 'min:32', 'max:16384'],
            'overlap_tokens' => ['nullable', 'integer', 'min:0', 'lt:chunk_tokens'],
            'embedding_dimensions' => ['required', 'integer', 'min:64', 'max:8192'],
            'embedding_cost_per_1m' => ['required', 'numeric', 'min:0'],
            'monthly_queries' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function execute(array $input): array
    {
        $docs = (int) $input['total_documents'];
        $words = (float) $input['avg_words_per_doc'];
        // ~1.33 tokens per English word
        $totalTokens = $docs * $words * 1.3333;

        $chunkSize = (int) $input['chunk_tokens'];
        $overlap = (int) ($input['overlap_tokens'] ?? 0);
        $stride = max(1, $chunkSize - $overlap);
        $totalChunks = (int) ceil($totalTokens / $stride);

        $dims = (int) $input['embedding_dimensions'];
        // 4 bytes per float32 + ~512 bytes metadata/HNSW graph overhead (~1.5x vector size)
        $rawVectorBytes = $totalChunks * $dims * 4;
        $indexedBytes = $rawVectorBytes * 1.5;
        $storageGb = $indexedBytes / (1024 ** 3);

        $embedRate = (float) $input['embedding_cost_per_1m'];
        $initialEmbedCost = (($totalChunks * $chunkSize) / 1_000_000) * $embedRate;

        $queries = (float) ($input['monthly_queries'] ?? 0);
        $queryEmbedCost = (($queries * 50) / 1_000_000) * $embedRate;

        // Reference serverless vector storage ~$0.33/GB/month + query units
        $estVectorDbMonthly = ($storageGb * 0.33) + (($queries / 1_000_000) * 8.25);

        return [
            'total_tokens' => (int) round($totalTokens),
            'total_chunks' => $totalChunks,
            'raw_vector_gb' => round($rawVectorBytes / (1024 ** 3), 4),
            'indexed_storage_gb' => round($storageGb, 4),
            'initial_embedding_cost' => round($initialEmbedCost, 4),
            'monthly_query_embed_cost' => round($queryEmbedCost, 4),
            'est_vector_db_monthly' => round($estVectorDbMonthly, 2),
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Total Chunks', 'value' => number_format($result['total_chunks']), 'accent' => 'primary'],
                ['label' => 'Indexed Storage (incl. HNSW)', 'value' => number_format($result['indexed_storage_gb'], 3).' GB', 'accent' => 'body'],
                ['label' => 'One-Time Indexing Cost', 'value' => DecimalMath::formatCurrency($result['initial_embedding_cost'], 'USD', 2), 'accent' => 'success'],
                ['label' => 'Monthly Query Embed Cost', 'value' => DecimalMath::formatCurrency($result['monthly_query_embed_cost'], 'USD', 2), 'accent' => 'body'],
                ['label' => 'Est. Vector DB / Month', 'value' => DecimalMath::formatCurrency($result['est_vector_db_monthly'], 'USD', 2), 'accent' => 'primary'],
            ],
            'table' => [
                'title' => 'RAG Storage & Token Summary',
                'headers' => ['Metric', 'Estimate'],
                'rows' => [
                    ['Estimated Corpus Tokens', number_format($result['total_tokens'])],
                    ['Total Chunks', number_format($result['total_chunks'])],
                    ['Raw Float32 Vectors', number_format($result['raw_vector_gb'], 4).' GB'],
                    ['Indexed RAM/Storage (~1.5x HNSW)', number_format($result['indexed_storage_gb'], 4).' GB'],
                    ['One-Time Embedding Cost', '$'.number_format($result['initial_embedding_cost'], 4)],
                ],
            ],
            'notes' => [
                'Token estimate uses 1.333 tokens per word. Actual HNSW index RAM usage varies by M/efConstruction parameters and quantization (scalar/binary quantization can reduce RAM by 4x–32x).',
            ],
        ];
    }
}

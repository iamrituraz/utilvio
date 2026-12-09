<?php

namespace Tests\Tools;

use App\Tools\AI\AiAgentCostCalculator;
use App\Tools\AI\AiApiCostCalculator;
use App\Tools\AI\RagCostCalculator;
use App\Tools\Ecommerce\GstCalculator;
use App\Tools\Ecommerce\MarketplaceFeeCalculator;
use App\Tools\Ecommerce\ProductMarginCalculator;
use App\Tools\India\LoanEmiCalculatorTool;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Phase2AiAndBusinessToolsTest extends TestCase
{
    public function test_ai_api_cost_calculator_math_and_zero_requests(): void
    {
        $tool = new AiApiCostCalculator;
        $res = $tool->safeRun([
            'model_key' => 'OpenAI::gpt-4o-mini',
            'input_tokens_per_request' => 1000,
            'output_tokens_per_request' => 1000,
            'requests_per_day' => 1000,
            'cached_input_pct' => 0,
            'days_per_month' => 30,
        ]);

        $this->assertTrue($res['success']);
        // 1000 * 1000 * 30 = 30M input ($0.15 * 30 = $4.50) + 30M output ($0.60 * 30 = $18.00) = $22.50
        $this->assertEqualsWithDelta(22.50, $res['data']['selected']['monthly_cost'], 0.01);

        $zero = $tool->safeRun([
            'model_key' => 'OpenAI::gpt-4o-mini',
            'input_tokens_per_request' => 0,
            'output_tokens_per_request' => 0,
            'requests_per_day' => 0,
            'days_per_month' => 30,
        ]);
        $this->assertSame(0.0, $zero['data']['selected']['monthly_cost']);
    }

    public function test_ai_agent_and_rag_calculators(): void
    {
        $agent = new AiAgentCostCalculator;
        $agentRes = $agent->safeRun([
            'steps_per_run' => 4,
            'avg_input_tokens_step' => 1000,
            'avg_output_tokens_step' => 500,
            'input_rate_per_1m' => 1.0,
            'output_rate_per_1m' => 2.0,
            'retry_overhead_pct' => 0,
            'runs_per_month' => 1000,
            'minutes_saved_per_run' => 5,
            'hourly_labor_cost' => 60,
        ]);
        $this->assertTrue($agentRes['success']);
        $this->assertEqualsWithDelta(8.0, $agentRes['data']['monthly_cost'], 0.01);
        $this->assertGreaterThan(0, $agentRes['data']['net_savings_monthly']);

        $rag = new RagCostCalculator;
        $ragRes = $rag->safeRun([
            'total_documents' => 100,
            'avg_words_per_doc' => 300,
            'chunk_tokens' => 500,
            'overlap_tokens' => 50,
            'embedding_dimensions' => 1536,
            'embedding_cost_per_1m' => 0.02,
            'monthly_queries' => 10000,
        ]);
        $this->assertTrue($ragRes['success']);
        $this->assertGreaterThan(0, $ragRes['data']['total_chunks']);

        $this->expectException(ValidationException::class);
        $rag->safeRun([
            'total_documents' => 10,
            'avg_words_per_doc' => 100,
            'chunk_tokens' => 100,
            'overlap_tokens' => 100,
            'embedding_dimensions' => 1536,
            'embedding_cost_per_1m' => 0.02,
        ]);
    }

    public function test_marketplace_fee_and_product_margin_calculators(): void
    {
        $market = new MarketplaceFeeCalculator;
        foreach (['etsy', 'amazon', 'shopify', 'ebay', 'gumroad', 'custom'] as $platform) {
            $res = $market->safeRun([
                'marketplace' => $platform,
                'currency' => 'USD',
                'selling_price' => 50,
                'shipping_charged' => 5,
                'cogs' => 15,
                'shipping_cost' => 5,
                'ad_spend_per_order' => 2,
                'return_rate_pct' => 0,
                'custom_fee_pct' => 10,
            ]);
            $this->assertTrue($res['success']);
            $this->assertGreaterThan(0, $res['data']['total_platform_fees']);
        }

        $margin = new ProductMarginCalculator;
        $fromMargin = $margin->safeRun([
            'mode' => 'from_margin',
            'currency' => 'USD',
            'unit_cost' => 30,
            'target_margin_pct' => 40,
            'discount_pct' => 10,
        ]);
        // 30 / (1 - 0.40) = 50.00
        $this->assertEqualsWithDelta(50.00, $fromMargin['data']['selling_price'], 0.01);
        $this->assertEqualsWithDelta(40.00, $fromMargin['data']['gross_margin_pct'], 0.01);
    }

    public function test_gst_calculator_exclusive_and_inclusive(): void
    {
        $gst = new GstCalculator;

        $excl = $gst->safeRun([
            'amount' => 1000,
            'tax_rate' => 18,
            'calculation_type' => 'exclusive',
            'currency' => 'INR',
            'supply_type' => 'intra_state',
        ]);
        $this->assertEqualsWithDelta(180.0, $excl['data']['tax_amount'], 0.01);
        $this->assertEqualsWithDelta(90.0, $excl['data']['cgst_amount'], 0.01);
        $this->assertEqualsWithDelta(1180.0, $excl['data']['gross_amount'], 0.01);

        $incl = $gst->safeRun([
            'amount' => 1180,
            'tax_rate' => 18,
            'calculation_type' => 'inclusive',
            'currency' => 'INR',
            'supply_type' => 'inter_state',
        ]);
        $this->assertEqualsWithDelta(1000.0, $incl['data']['net_amount'], 0.01);
        $this->assertEqualsWithDelta(180.0, $incl['data']['igst_amount'], 0.01);
    }

    public function test_loan_emi_calculator_and_zero_interest_boundary(): void
    {
        $emi = new LoanEmiCalculatorTool;

        $res = $emi->safeRun([
            'currency' => 'INR',
            'principal' => 100000,
            'annual_rate_pct' => 12,
            'tenure_years' => 1,
        ]);
        // 100,000 at 1%/month for 12 months => EMI ~8884.88
        $this->assertEqualsWithDelta(8884.88, $res['data']['monthly_emi'], 0.05);
        $this->assertSame(0.0, $res['data']['schedule'][0]['ending_balance']);

        $zeroInterest = $emi->safeRun([
            'currency' => 'USD',
            'principal' => 12000,
            'annual_rate_pct' => 0,
            'tenure_years' => 1,
        ]);
        $this->assertEqualsWithDelta(1000.0, $zeroInterest['data']['monthly_emi'], 0.01);
        $this->assertSame(0.0, $zeroInterest['data']['total_interest']);
    }
}

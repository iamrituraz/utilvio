<?php

use App\Tools\AI\AiAgentCostCalculator;
use App\Tools\AI\AiApiCostCalculator;
use App\Tools\AI\AiMediaCostCalculator;
use App\Tools\AI\AiModelBenchmarkComparison;
use App\Tools\AI\LlmTraceAnalyzer;
use App\Tools\AI\McpConfigValidator;
use App\Tools\AI\PromptTestingComparison;
use App\Tools\AI\RagCostCalculator;
use App\Tools\Cloud\BackupStorageCostCalculatorTool;
use App\Tools\Cloud\CdnBandwidthCalculatorTool;
use App\Tools\Cloud\CloudEgressCalculatorTool;
use App\Tools\Cloud\DatabaseHostingCostCalculatorTool;
use App\Tools\Cloud\GpuCloudCostCalculatorTool;
use App\Tools\Cloud\KubernetesResourceCalculatorTool;
use App\Tools\Cloud\ObjectStorageComparatorTool;
use App\Tools\Cloud\SaasSubscriptionSpendAnalyzerTool;
use App\Tools\Cloud\ServerCapacityCalculatorTool;
use App\Tools\Creator\AffiliateCommissionCalculator;
use App\Tools\Creator\CreatorUsageRightsCalculator;
use App\Tools\Creator\EngagementRateCalculator;
use App\Tools\Creator\InfluencerMediaKitGenerator;
use App\Tools\Creator\SponsorshipRateCalculator;
use App\Tools\Creator\UgcPricingCalculator;
use App\Tools\Developer\ApiRateLimitCalculatorTool;
use App\Tools\Developer\CronTesterTool;
use App\Tools\Developer\CsvGeneratorTool;
use App\Tools\Developer\DatabaseSchemaVisualizerTool;
use App\Tools\Developer\DnsPropagationCheckerTool;
use App\Tools\Developer\DockerComposeValidatorTool;
use App\Tools\Developer\EnvLinterTool;
use App\Tools\Developer\GitCommandGeneratorTool;
use App\Tools\Developer\HtmlEmailPreviewerTool;
use App\Tools\Developer\HttpSecurityHeaderAnalyzerTool;
use App\Tools\Developer\JsonFormatterTool;
use App\Tools\Developer\JwtDebuggerTool;
use App\Tools\Developer\MockDataGeneratorTool;
use App\Tools\Developer\NpmDependencyAnalyzerTool;
use App\Tools\Developer\OpenApiValidatorTool;
use App\Tools\Developer\OpenGraphPreviewerTool;
use App\Tools\Developer\PlaywrightTestGeneratorTool;
use App\Tools\Developer\RegexTesterTool;
use App\Tools\Developer\RestApiBuilderTool;
use App\Tools\Developer\SitemapRobotsTesterTool;
use App\Tools\Developer\SqlFormatterTool;
use App\Tools\Developer\SslCertificateCheckerTool;
use App\Tools\Developer\WebhookInspectorTool;
use App\Tools\Developer\WebPerformanceBudgetCalculatorTool;
use App\Tools\Developer\YamlValidatorTool;
use App\Tools\Ecommerce\AmazonFbaCalculator;
use App\Tools\Ecommerce\BusinessBreakEvenCalculator;
use App\Tools\Ecommerce\DimensionalWeightCalculator;
use App\Tools\Ecommerce\DropshippingProfitCalculator;
use App\Tools\Ecommerce\GstCalculator;
use App\Tools\Ecommerce\InventoryReorderCalculator;
use App\Tools\Ecommerce\LandedCostCalculator;
use App\Tools\Ecommerce\MarketplaceFeeCalculator;
use App\Tools\Ecommerce\ProductMarginCalculator;
use App\Tools\Ecommerce\ReturnRefundLossCalculator;
use App\Tools\Ecommerce\SaasRevenueForecastCalculator;
use App\Tools\Ecommerce\ShopifyBreakEvenCalculator;
use App\Tools\Ecommerce\SubscriptionPricingCalculator;
use App\Tools\India\CarLoanEmiCalculatorTool;
use App\Tools\India\ElectricityBillCalculatorTool;
use App\Tools\India\EvChargingCostCalculatorTool;
use App\Tools\India\FdRdCalculatorTool;
use App\Tools\India\FreelancerIncomeTaxIndiaTool;
use App\Tools\India\GstInvoiceCalculatorTool;
use App\Tools\India\HomeBatteryBackupCalculatorTool;
use App\Tools\India\HomeLoanEmiCalculatorTool;
use App\Tools\India\IndianSalaryInHandCalculatorTool;
use App\Tools\India\LoanEmiCalculatorTool;
use App\Tools\India\PersonalLoanCalculatorTool;
use App\Tools\India\SipMutualFundCalculatorTool;
use App\Tools\India\SolarEvBatteryPaybackCalculatorTool;
use App\Tools\India\SolarRooftopPaybackIndiaTool;
use App\Tools\India\TdsCalculatorTool;
use App\Tools\India\UsdToInrFreelancerCalculatorTool;
use App\Tools\SEO\AiCrawlerAccessCheckerTool;
use App\Tools\SEO\AiSearchVisibilityCheckerTool;
use App\Tools\SEO\CanonicalUrlCheckerTool;
use App\Tools\SEO\CoreWebVitalsAnalyzerTool;
use App\Tools\SEO\InternalLinkAnalyzerTool;
use App\Tools\SEO\MetaTitleDescriptionPreviewerTool;
use App\Tools\SEO\OpenGraphImageGeneratorTool;
use App\Tools\SEO\SchemaMarkupGeneratorTool;
use App\Tools\SEO\SchemaValidatorTool;
use App\Tools\SEO\SerpPixelWidthCheckerTool;
use App\Tools\Utilities\Base64EncoderDecoderTool;
use App\Tools\Utilities\ColorPaletteGeneratorTool;
use App\Tools\Utilities\ImageWebpConverterTool;
use App\Tools\Utilities\MarkdownEditorPreviewerTool;
use App\Tools\Utilities\NumberUnitConverterTool;
use App\Tools\Utilities\PasswordEntropyEstimatorTool;
use App\Tools\Utilities\PdfMergerSplitterTool;
use App\Tools\Utilities\PdfToImageTool;
use App\Tools\Utilities\QrCodeGeneratorTool;
use App\Tools\Utilities\RemoteContractorDayRateCalculatorTool;
use App\Tools\Utilities\TextJsonDiffTool;
use App\Tools\Utilities\TimeZoneMeetingPlannerTool;
use App\Tools\Utilities\UnixTimestampConverterTool;
use App\Tools\Utilities\UuidUlidGeneratorTool;
use App\Tools\Utilities\WcagContrastCheckerTool;
use App\Tools\Utilities\WordCharacterCounterTool;

return [
    /*
    |--------------------------------------------------------------------------
    | Centralized Tool Registry Map (102 Functional Tools)
    |--------------------------------------------------------------------------
    |
    | Maps each tool slug to its ToolInterface implementation class.
    | Never store or execute arbitrary PHP/JS code from the database.
    |
    */
    'registry' => [
        // CATEGORY A: AI & LLM TOOLS (8)
        'ai-api-cost-calculator' => AiApiCostCalculator::class,
        'ai-agent-cost-calculator' => AiAgentCostCalculator::class,
        'rag-cost-calculator' => RagCostCalculator::class,
        'ai-model-benchmark-comparison' => AiModelBenchmarkComparison::class,
        'prompt-testing-comparison' => PromptTestingComparison::class,
        'mcp-config-validator' => McpConfigValidator::class,
        'llm-trace-analyzer' => LlmTraceAnalyzer::class,
        'ai-media-cost-calculator' => AiMediaCostCalculator::class,

        // CATEGORY B: DEVELOPER UTILITIES (25)
        'json-formatter' => JsonFormatterTool::class,
        'csv-generator' => CsvGeneratorTool::class,
        'mock-data-generator' => MockDataGeneratorTool::class,
        'webhook-inspector' => WebhookInspectorTool::class,
        'env-linter' => EnvLinterTool::class,
        'cron-tester' => CronTesterTool::class,
        'opengraph-previewer' => OpenGraphPreviewerTool::class,
        'jwt-debugger' => JwtDebuggerTool::class,
        'regex-tester' => RegexTesterTool::class,
        'rest-api-builder' => RestApiBuilderTool::class,
        'openapi-validator' => OpenApiValidatorTool::class,
        'sql-formatter' => SqlFormatterTool::class,
        'database-schema-visualizer' => DatabaseSchemaVisualizerTool::class,
        'docker-compose-validator' => DockerComposeValidatorTool::class,
        'yaml-validator' => YamlValidatorTool::class,
        'git-command-generator' => GitCommandGeneratorTool::class,
        'npm-dependency-analyzer' => NpmDependencyAnalyzerTool::class,
        'ssl-certificate-checker' => SslCertificateCheckerTool::class,
        'dns-propagation-checker' => DnsPropagationCheckerTool::class,
        'http-security-header-analyzer' => HttpSecurityHeaderAnalyzerTool::class,
        'api-rate-limit-calculator' => ApiRateLimitCalculatorTool::class,
        'sitemap-robots-tester' => SitemapRobotsTesterTool::class,
        'web-performance-budget-calculator' => WebPerformanceBudgetCalculatorTool::class,
        'html-email-previewer' => HtmlEmailPreviewerTool::class,
        'playwright-test-generator' => PlaywrightTestGeneratorTool::class,

        // CATEGORY C: E-COMMERCE & BUSINESS CALCULATORS (13)
        'marketplace-fee-calculator' => MarketplaceFeeCalculator::class,
        'product-margin-calculator' => ProductMarginCalculator::class,
        'amazon-fba-calculator' => AmazonFbaCalculator::class,
        'shopify-break-even-calculator' => ShopifyBreakEvenCalculator::class,
        'return-refund-loss-calculator' => ReturnRefundLossCalculator::class,
        'inventory-reorder-calculator' => InventoryReorderCalculator::class,
        'dropshipping-profit-calculator' => DropshippingProfitCalculator::class,
        'landed-cost-calculator' => LandedCostCalculator::class,
        'dimensional-weight-calculator' => DimensionalWeightCalculator::class,
        'gst-calculator' => GstCalculator::class,
        'subscription-pricing-calculator' => SubscriptionPricingCalculator::class,
        'saas-revenue-forecast-calculator' => SaasRevenueForecastCalculator::class,
        'business-break-even-calculator' => BusinessBreakEvenCalculator::class,

        // CATEGORY D: CREATOR ECONOMY (6)
        'sponsorship-rate-calculator' => SponsorshipRateCalculator::class,
        'influencer-media-kit-generator' => InfluencerMediaKitGenerator::class,
        'ugc-pricing-calculator' => UgcPricingCalculator::class,
        'engagement-rate-calculator' => EngagementRateCalculator::class,
        'creator-usage-rights-calculator' => CreatorUsageRightsCalculator::class,
        'affiliate-commission-calculator' => AffiliateCommissionCalculator::class,

        // CATEGORY E: SEO & WEBSITE TOOLS (10)
        'ai-search-visibility-checker' => AiSearchVisibilityCheckerTool::class,
        'schema-markup-generator' => SchemaMarkupGeneratorTool::class,
        'schema-validator' => SchemaValidatorTool::class,
        'ai-crawler-access-checker' => AiCrawlerAccessCheckerTool::class,
        'meta-title-description-previewer' => MetaTitleDescriptionPreviewerTool::class,
        'serp-pixel-width-checker' => SerpPixelWidthCheckerTool::class,
        'canonical-url-checker' => CanonicalUrlCheckerTool::class,
        'internal-link-analyzer' => InternalLinkAnalyzerTool::class,
        'core-web-vitals-analyzer' => CoreWebVitalsAnalyzerTool::class,
        'opengraph-image-generator' => OpenGraphImageGeneratorTool::class,

        // CATEGORY F: CLOUD & FINOPS (9)
        'cloud-egress-calculator' => CloudEgressCalculatorTool::class,
        'gpu-cloud-cost-calculator' => GpuCloudCostCalculatorTool::class,
        'object-storage-comparator' => ObjectStorageComparatorTool::class,
        'kubernetes-resource-calculator' => KubernetesResourceCalculatorTool::class,
        'server-capacity-calculator' => ServerCapacityCalculatorTool::class,
        'cdn-bandwidth-calculator' => CdnBandwidthCalculatorTool::class,
        'saas-subscription-spend-analyzer' => SaasSubscriptionSpendAnalyzerTool::class,
        'database-hosting-cost-calculator' => DatabaseHostingCostCalculatorTool::class,
        'backup-storage-cost-calculator' => BackupStorageCostCalculatorTool::class,

        // CATEGORY G: INDIA-SPECIFIC CALCULATORS (14)
        'indian-salary-in-hand-calculator' => IndianSalaryInHandCalculatorTool::class,
        'freelancer-income-tax-india' => FreelancerIncomeTaxIndiaTool::class,
        'gst-invoice-calculator' => GstInvoiceCalculatorTool::class,
        'tds-calculator' => TdsCalculatorTool::class,
        'home-loan-emi-calculator' => HomeLoanEmiCalculatorTool::class,
        'car-loan-emi-calculator' => CarLoanEmiCalculatorTool::class,
        'personal-loan-calculator' => PersonalLoanCalculatorTool::class,
        'loan-emi-calculator' => LoanEmiCalculatorTool::class,
        'sip-mutual-fund-calculator' => SipMutualFundCalculatorTool::class,
        'fd-rd-calculator' => FdRdCalculatorTool::class,
        'solar-rooftop-payback-india' => SolarRooftopPaybackIndiaTool::class,
        'ev-charging-cost-calculator' => EvChargingCostCalculatorTool::class,
        'home-battery-backup-calculator' => HomeBatteryBackupCalculatorTool::class,
        'electricity-bill-calculator' => ElectricityBillCalculatorTool::class,
        'usd-to-inr-freelancer-calculator' => UsdToInrFreelancerCalculatorTool::class,

        // CATEGORY H: SOLAR & ENERGY (1)
        'solar-ev-battery-payback-calculator' => SolarEvBatteryPaybackCalculatorTool::class,

        // CATEGORY I: GENERAL PRODUCTIVITY & UTILITIES (16)
        'image-compression-webp-converter' => ImageWebpConverterTool::class,
        'qr-code-generator' => QrCodeGeneratorTool::class,
        'pdf-merger-splitter' => PdfMergerSplitterTool::class,
        'pdf-to-image-converter' => PdfToImageTool::class,
        'word-character-counter' => WordCharacterCounterTool::class,
        'markdown-editor-previewer' => MarkdownEditorPreviewerTool::class,
        'color-palette-generator' => ColorPaletteGeneratorTool::class,
        'wcag-contrast-checker' => WcagContrastCheckerTool::class,
        'uuid-ulid-generator' => UuidUlidGeneratorTool::class,
        'base64-encoder-decoder' => Base64EncoderDecoderTool::class,
        'unix-timestamp-converter' => UnixTimestampConverterTool::class,
        'time-zone-meeting-planner' => TimeZoneMeetingPlannerTool::class,
        'number-unit-converter' => NumberUnitConverterTool::class,
        'password-entropy-estimator' => PasswordEntropyEstimatorTool::class,
        'text-json-diff-tool' => TextJsonDiffTool::class,
        'remote-contractor-day-rate-calculator' => RemoteContractorDayRateCalculatorTool::class,
    ],
];

<?php

namespace Tests\Tools;

use App\Models\Category;
use App\Services\ToolRegistry\ToolRegistry;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProviderPricingSeeder;
use Database\Seeders\SiteSettingSeeder;
use Database\Seeders\ToolRegistrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use setasign\Fpdi\Fpdi;
use Tests\TestCase;

class Phase6AllToolsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            CategorySeeder::class,
            SiteSettingSeeder::class,
            ProviderPricingSeeder::class,
            ToolRegistrySeeder::class,
        ]);
    }

    public function test_every_registered_tool_has_valid_metadata_category_and_executes_cleanly(): void
    {
        $registry = app(ToolRegistry::class);
        $all = $registry->all();
        $categorySlugs = Category::query()->pluck('slug')->all();

        $this->assertGreaterThanOrEqual(100, $all->count());

        foreach ($all as $slug => $tool) {
            $this->assertSame($slug, $tool->getSlug());
            $meta = $tool->getMetadata();
            $this->assertNotEmpty($meta['name'] ?? null, "Missing name for {$slug}");
            $this->assertNotEmpty($meta['short_description'] ?? null, "Missing short_description for {$slug}");
            $this->assertContains($meta['category'] ?? null, $categorySlugs, "Invalid category for {$slug}");
            $this->assertIsArray($tool->getInputSchema());

            // Skip live network / file-upload-only tools in offline unit loop
            if (in_array($slug, ['ssl-certificate-checker', 'dns-propagation-checker', 'pdf-merger-splitter', 'pdf-to-image-converter'], true)) {
                continue;
            }

            $input = array_merge($tool->getSchemaDefaults(), $meta['example_input'] ?? []);
            $result = $tool->safeRun($input);
            $this->assertTrue($result['success'] ?? false, "Tool {$slug} failed safeRun: ".json_encode($result));
            $this->assertNotEmpty($result['formatted']['summary'] ?? null, "Missing summary output for {$slug}");
        }
    }

    public function test_key_phase_6_calculators_and_utilities_accuracy(): void
    {
        $registry = app(ToolRegistry::class);

        // WCAG 2.1 exact 21:1 black on white
        $wcag = $registry->resolve('wcag-contrast-checker')->safeRun(['foreground' => '#000000', 'background' => '#ffffff']);
        $this->assertSame(21.0, $wcag['data']['ratio']);
        $this->assertTrue($wcag['data']['aaa_normal']);

        // QR Code SVG output via endroid/qr-code
        $qr = $registry->resolve('qr-code-generator')->safeRun(['content' => 'https://toolforge.local', 'size' => 240, 'ecc' => 'M']);
        $this->assertStringContainsString('<svg', $qr['data']['svg']);

        // Image WebP compression via GD
        $webp = $registry->resolve('image-compression-webp-converter')->safeRun(['quality' => 80, 'max_width' => 640, 'sample_generate' => true]);
        $this->assertTrue($webp['data']['valid']);
        $this->assertNotEmpty($webp['data']['webp_base64']);

        // PDF Merger & Splitter via FPDI on real generated PDFs
        $tmpPdf1 = tempnam(sys_get_temp_dir(), 'tfpdf1_');
        $tmpPdf2 = tempnam(sys_get_temp_dir(), 'tfpdf2_');
        $fpdf = new Fpdi;
        $fpdf->AddPage();
        $fpdf->SetFont('Helvetica', '', 12);
        $fpdf->Cell(40, 10, 'Page 1');
        file_put_contents($tmpPdf1, $fpdf->Output('S'));
        file_put_contents($tmpPdf2, $fpdf->Output('S'));

        $pdfRes = $registry->resolve('pdf-merger-splitter')->safeRun([
            'pdf_files' => [$tmpPdf1, $tmpPdf2],
            'operation' => 'merge',
        ]);
        $this->assertTrue($pdfRes['data']['valid']);
        $this->assertSame(2, $pdfRes['data']['pages_output']);

        $pdfImgRes = $registry->resolve('pdf-to-image-converter')->safeRun(['pdf_file' => $tmpPdf1]);
        $this->assertTrue($pdfImgRes['data']['valid']);
        $this->assertSame(1, $pdfImgRes['data']['page_count']);

        @unlink($tmpPdf1);
        @unlink($tmpPdf2);

        // Indian Salary New Regime (12L CTC -> taxable under 12L -> 0 tax due to 87A rebate)
        $sal = $registry->resolve('indian-salary-in-hand-calculator')->safeRun([
            'annual_ctc' => 1200000,
            'basic_pct' => 40,
            'employer_pf_in_ctc' => true,
            'regime' => 'new',
        ]);
        $this->assertSame(0.0, $sal['data']['total_tax']);

        // Solar Rooftop India subsidy cap at 78,000 for >=3kW
        $solar = $registry->resolve('solar-rooftop-payback-india')->safeRun([
            'capacity_kw' => 5,
            'gross_cost_per_kw' => 55000,
            'tariff_inr' => 7.5,
            'apply_subsidy' => true,
        ]);
        $this->assertSame(78000.0, $solar['data']['subsidy']);

        // Object storage comparator: R2 has $0 egress
        $storage = $registry->resolve('object-storage-comparator')->safeRun([
            'storage_gb' => 1000,
            'egress_gb' => 10000,
            'class_a_millions' => 1,
            'class_b_millions' => 10,
        ]);
        $r2 = collect($storage['data']['providers'])->firstWhere('provider', 'Cloudflare R2');
        $this->assertSame(0.0, $r2['egress']);

        // Base64 encode/decode roundtrip
        $b64 = $registry->resolve('base64-encoder-decoder');
        $enc = $b64->safeRun(['action' => 'encode', 'variant' => 'url_safe', 'text' => 'ToolForge+Free/2026']);
        $dec = $b64->safeRun(['action' => 'decode', 'variant' => 'url_safe', 'text' => $enc['data']['output']]);
        $this->assertSame('ToolForge+Free/2026', $dec['data']['output']);

        // Text / JSON Diff
        $diff = $registry->resolve('text-json-diff-tool')->safeRun([
            'mode' => 'json',
            'left' => '{"a":1,"b":2}',
            'right' => '{"a":1,"b":3,"c":4}',
        ]);
        $this->assertSame(2, $diff['data']['changes']);

        // OpenAPI validator
        $openapi = $registry->resolve('openapi-validator')->safeRun([
            'spec_json' => '{"openapi":"3.1.0","info":{"title":"Test","version":"1.0"},"paths":{"/ping":{"get":{"responses":{"200":{"description":"OK"}}}}}}',
        ]);
        $this->assertTrue($openapi['data']['valid']);
        $this->assertSame(1, count($openapi['data']['endpoints']));
    }
}

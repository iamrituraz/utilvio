<?php

namespace App\Tools\SEO;

use App\Tools\AbstractTool;

class SchemaMarkupGeneratorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'schema-markup-generator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Schema.org JSON-LD Markup Generator',
            'short_description' => 'Generate valid Schema.org JSON-LD structured data for SoftwareApplication, Article, Organization, and FAQPage.',
            'category' => 'seo-tools',
            'tool_type' => 'seo',
            'icon' => 'code',
            'is_popular' => true,
            'methodology' => 'Builds compliant Schema.org JSON-LD blocks wrapped in <script type="application/ld+json"> without generating fake ratings or review counts.',
            'example_input' => [
                'schema_type' => 'SoftwareApplication',
                'name' => 'Free GST & VAT Calculator',
                'url' => 'https://everydaystool.com/tools/gst-calculator',
                'description' => 'Free online GST and VAT tax calculator with CGST, SGST, and IGST breakdown.',
                'publisher_name' => 'Every Days Tool',
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'schema_type', 'label' => 'Schema Type', 'type' => 'select', 'options' => ['SoftwareApplication' => 'SoftwareApplication (Web Tool)', 'Article' => 'Article / Guide', 'Organization' => 'Organization', 'WebSite' => 'WebSite'], 'default' => 'SoftwareApplication', 'col' => 4],
            ['name' => 'name', 'label' => 'Name / Headline', 'type' => 'text', 'default' => 'Free Online Calculator', 'col' => 4, 'required' => true],
            ['name' => 'url', 'label' => 'Canonical URL', 'type' => 'url', 'default' => 'https://example.com/tool', 'col' => 4, 'required' => true],
            ['name' => 'publisher_name', 'label' => 'Organization / Author Name', 'type' => 'text', 'default' => 'Every Days Tool', 'col' => 4],
            ['name' => 'description', 'label' => 'Description', 'type' => 'text', 'default' => 'Calculate values accurately online for free.', 'col' => 8, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return [
            'schema_type' => ['required', 'in:SoftwareApplication,Article,Organization,WebSite'],
            'name' => ['required', 'string', 'max:200'],
            'url' => ['required', 'url', 'max:300'],
            'publisher_name' => ['nullable', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:400'],
        ];
    }

    public function execute(array $input): array
    {
        $schema = match ($input['schema_type']) {
            'SoftwareApplication' => [
                '@context' => 'https://schema.org',
                '@type' => 'SoftwareApplication',
                'name' => $input['name'],
                'url' => $input['url'],
                'description' => $input['description'],
                'applicationCategory' => 'UtilitiesApplication',
                'operatingSystem' => 'Any',
                'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'USD'],
            ],
            'Article' => [
                '@context' => 'https://schema.org',
                '@type' => 'Article',
                'headline' => $input['name'],
                'mainEntityOfPage' => $input['url'],
                'description' => $input['description'],
                'publisher' => ['@type' => 'Organization', 'name' => $input['publisher_name'] ?: 'Publisher'],
            ],
            'Organization' => [
                '@context' => 'https://schema.org',
                '@type' => 'Organization',
                'name' => $input['name'],
                'url' => $input['url'],
                'description' => $input['description'],
            ],
            default => [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => $input['name'],
                'url' => $input['url'],
                'description' => $input['description'],
            ],
        };

        $json = json_encode($schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return [
            'type' => $input['schema_type'],
            'json_ld' => $json,
            'script_tag' => "<script type=\"application/ld+json\">\n{$json}\n</script>",
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Schema Type', 'value' => $result['type'], 'accent' => 'primary'],
                ['label' => 'Format', 'value' => 'JSON-LD (Schema.org)', 'accent' => 'success'],
            ],
            'code_output' => [
                'label' => 'Ready-to-Embed HTML Script Tag',
                'language' => 'html',
                'content' => $result['script_tag'],
            ],
        ];
    }
}

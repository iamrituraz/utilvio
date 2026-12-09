<?php

namespace App\Tools\Developer;

use App\Tools\AbstractTool;

class HtmlEmailPreviewerTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'html-email-previewer';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'HTML Email Previewer & Client Linter',
            'short_description' => 'Audit HTML email templates for unsupported tags (<script>, <form>, <iframe>), missing image alt text, and byte size (Gmail 102KB clipping).',
            'category' => 'developer-tools',
            'tool_type' => 'developer_utility',
            'icon' => 'mail',
            'methodology' => 'Checks raw HTML email size against Gmail 102KB clipping limit, scans for unsupported email client tags, and verifies <img> alt attributes.',
            'example_input' => [
                'email_html' => '<table width="600" cellpadding="0" cellspacing="0"><tr><td style="font-family:Arial,sans-serif;padding:24px;"><h2>Welcome to Every Days Tool</h2><p>All tools are free forever.</p><img src="logo.png" alt="Logo"></td></tr></table>',
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'email_html', 'label' => 'HTML Email Markup', 'type' => 'textarea', 'rows' => 8, 'default' => '<table width="600"><tr><td><h1>Hello!</h1></td></tr></table>', 'col' => 12, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return ['email_html' => ['required', 'string', 'max:300000']];
    }

    public function execute(array $input): array
    {
        $html = $input['email_html'];
        $kb = round(strlen($html) / 1024, 2);
        $warnings = [];

        if ($kb > 102) {
            $warnings[] = "Email HTML is {$kb} KB — Gmail clips messages larger than 102 KB.";
        }
        foreach (['script', 'iframe', 'form', 'video', 'audio'] as $tag) {
            if (preg_match("/<{$tag}\b/i", $html)) {
                $warnings[] = "Unsupported tag <{$tag}> detected; major email clients strip or block it.";
            }
        }
        if (preg_match('/<img\b(?![^>]*\balt=)[^>]*>/i', $html)) {
            $warnings[] = 'One or more <img> tags are missing an alt attribute.';
        }

        // Sanitize for safe preview: strip disallowed tags, event handlers, and unsafe URLs/styles
        $safeHtml = $this->sanitizePreviewHtml($html);

        return [
            'size_kb' => $kb,
            'gmail_safe' => $kb <= 102,
            'warnings' => $warnings,
            'safe_preview' => $safeHtml,
        ];
    }

    private function sanitizePreviewHtml(string $html): string
    {
        $allowedTags = '<table><thead><tbody><tr><th><td><h1><h2><h3><h4><p><a><strong><em><br><ul><ol><li><span><div><img><hr>';
        $stripped = strip_tags($html, $allowedTags);
        if (trim($stripped) === '') {
            return '';
        }

        $dom = new \DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?><div id="__tn_email_root">'.$stripped.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $root = $dom->getElementById('__tn_email_root');
        if (! $root) {
            return e($stripped);
        }

        $allowedAttrs = ['width', 'height', 'cellpadding', 'cellspacing', 'border', 'align', 'valign', 'colspan', 'rowspan', 'href', 'src', 'alt', 'title', 'style', 'class'];
        $nodes = $dom->getElementsByTagName('*');
        for ($i = $nodes->length - 1; $i >= 0; $i--) {
            $node = $nodes->item($i);
            if (! $node instanceof \DOMElement) {
                continue;
            }
            if ($node->hasAttributes()) {
                $toRemove = [];
                foreach ($node->attributes as $attr) {
                    $name = strtolower($attr->nodeName);
                    $val = trim($attr->nodeValue);
                    if (str_starts_with($name, 'on') || ! in_array($name, $allowedAttrs, true)) {
                        $toRemove[] = $attr->nodeName;
                        continue;
                    }
                    if (in_array($name, ['href', 'src'], true)) {
                        $normalized = strtolower(preg_replace('/[\x00-\x20]+/', '', $val) ?? '');
                        if (preg_match('/^(javascript|vbscript|data):/i', $normalized)) {
                            $toRemove[] = $attr->nodeName;
                        }
                    }
                    if ($name === 'style' && preg_match('/expression\s*\(|javascript:|vbscript:|behavior\s*:|@import/i', $val)) {
                        $toRemove[] = $attr->nodeName;
                    }
                }
                foreach ($toRemove as $attrName) {
                    $node->removeAttribute($attrName);
                }
            }
        }

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }

        return $out;
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'HTML Size', 'value' => $result['size_kb'].' KB', 'accent' => $result['gmail_safe'] ? 'success' : 'danger'],
                ['label' => 'Gmail 102KB Clipping', 'value' => $result['gmail_safe'] ? 'Safe' : 'Will Clip', 'accent' => $result['gmail_safe'] ? 'success' : 'warning'],
                ['label' => 'Client Warnings', 'value' => (string) count($result['warnings']), 'accent' => count($result['warnings']) > 0 ? 'warning' : 'success'],
            ],
            'warnings' => $result['warnings'],
            'preview_html' => '<div class="bg-white text-dark p-3 rounded border overflow-auto" style="max-height:320px;">'.$result['safe_preview'].'</div>',
        ];
    }
}

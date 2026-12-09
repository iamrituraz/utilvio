<?php

namespace App\Tools\Utilities;

use App\Tools\AbstractTool;
use League\CommonMark\CommonMarkConverter;

class MarkdownEditorPreviewerTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'markdown-editor-previewer';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Markdown Editor & HTML Previewer',
            'short_description' => 'Convert Markdown into clean, XSS-safe HTML via League CommonMark with live rendered preview and word stats.',
            'category' => 'productivity-utilities',
            'tool_type' => 'utility',
            'icon' => 'file-edit',
            'methodology' => 'Uses League\\CommonMark\\CommonMarkConverter with raw HTML stripping enabled (html_input => strip, allow_unsafe_links => false) for safe HTML previewing.',
            'example_input' => [
                'markdown' => "# Every Days Tool Documentation\n\nAll **100+ tools** remain *100% free*.\n\n- Zero paywalls\n- Fast PHP execution\n\n```php\necho 'Hello World';\n```",
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'markdown', 'label' => 'Markdown Source', 'type' => 'textarea', 'rows' => 8, 'default' => "# Hello Markdown\n\nWrite **bold**, *italic*, and `code` cleanly.", 'col' => 12, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return ['markdown' => ['required', 'string', 'max:300000']];
    }

    public function execute(array $input): array
    {
        $converter = new CommonMarkConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);

        $html = $converter->convert($input['markdown'])->getContent();

        return [
            'word_count' => str_word_count(strip_tags($html)),
            'html' => $html,
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Rendered Words', 'value' => number_format($result['word_count']), 'accent' => 'primary'],
                ['label' => 'Parser', 'value' => 'CommonMark (XSS-Safe)', 'accent' => 'success'],
            ],
            'preview_html' => '<div class="p-3 bg-body rounded border">'.$result['html'].'</div>',
            'code_output' => [
                'label' => 'Compiled HTML Output',
                'language' => 'html',
                'content' => $result['html'],
            ],
        ];
    }
}

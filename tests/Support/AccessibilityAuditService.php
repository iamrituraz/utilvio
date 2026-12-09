<?php

namespace Tests\Support;

use Laravel\Dusk\Browser;
use RuntimeException;

class AccessibilityAuditService
{
    protected string $axeAssetPath;

    public function __construct(?string $axeAssetPath = null)
    {
        $this->axeAssetPath = $axeAssetPath ?? public_path('assets/vendor/axe-core/axe.min.js');
    }

    /**
     * Inject precompiled axe-core and run accessibility audit on the active Dusk page.
     *
     * @return array{
     *     passed: bool,
     *     violations_count: int,
     *     violations: array<int, array<string, mixed>>
     * }
     */
    public function audit(Browser $browser): array
    {
        if (! is_file($this->axeAssetPath)) {
            throw new RuntimeException("Precompiled axe-core asset missing at: {$this->axeAssetPath}");
        }

        $axeSource = file_get_contents($this->axeAssetPath);

        $browser->script("if (typeof window.axe === 'undefined') { {$axeSource} }");

        $raw = $browser->driver->executeAsyncScript(<<<'JS'
const callback = arguments[arguments.length - 1];
if (typeof window.axe === 'undefined') {
    callback({ error: 'axe-core failed to initialize' });
    return;
}
window.axe.run(document, {
    runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'best-practice'] }
}).then(results => {
    const violations = (results.violations || []).map(v => ({
        id: v.id,
        impact: v.impact || 'moderate',
        description: v.description,
        help: v.help,
        helpUrl: v.helpUrl,
        nodes: (v.nodes || []).slice(0, 5).map(n => ({
            target: n.target,
            failureSummary: n.failureSummary
        }))
    }));
    callback({ violations });
}).catch(err => {
    callback({ error: String(err) });
});
JS);

        $violations = $raw['violations'] ?? [];

        $mapped = array_map(function (array $v): array {
            $severity = match ($v['impact'] ?? 'moderate') {
                'critical', 'serious' => 'P1',
                'moderate' => 'P2',
                default => 'P3',
            };

            return array_merge($v, ['severity' => $severity]);
        }, $violations);

        $criticalViolations = array_filter($mapped, fn (array $v) => $v['severity'] === 'P1');

        return [
            'passed' => empty($criticalViolations),
            'violations_count' => count($mapped),
            'violations' => $mapped,
        ];
    }
}

<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Process\Process;
use Tests\Support\PageDiscoveryService;
use Tests\Support\ViewportConfiguration;

class ToolnestQaCommand extends Command
{
    protected $signature = 'toolnest:qa
        {--routes : Run route discovery and HTTP status verification}
        {--responsive : Run Dusk responsive layout tests across all 8 viewports}
        {--visual : Run PHP GD visual regression comparison tests}
        {--accessibility : Run precompiled axe-core accessibility audits}
        {--functional : Run PHPUnit + Dusk functional & Livewire interaction tests}
        {--full : Run the complete QA suite and generate HTML/JSON reports}';

    protected $description = 'Run Every Days Tool PHP-native automated UI/UX, responsive, accessibility, visual, and functional QA suite';

    public function handle(): int
    {
        $runAll = $this->option('full') || (
            ! $this->option('routes')
            && ! $this->option('responsive')
            && ! $this->option('visual')
            && ! $this->option('accessibility')
            && ! $this->option('functional')
        );

        $startedAt = now()->toIso8601String();
        $discovery = new PageDiscoveryService;
        $discovered = $discovery->discoverAll(true);
        $eligiblePublic = array_values(array_filter($discovered, fn (array $r) => $r['eligible_for_browser'] && $r['auth_required'] === 'none'));
        $skippedRoutes = array_values(array_filter($discovered, fn (array $r) => ! $r['eligible_for_browser']));

        $report = [
            'generated_at' => $startedAt,
            'base_url' => config('app.url', 'http://127.0.0.1:8000'),
            'summary' => [
                'total_discovered_routes' => count($discovered),
                'eligible_public_browser_routes' => count($eligiblePublic),
                'skipped_routes' => count($skippedRoutes),
                'tested_routes' => 0,
                'successful_routes' => 0,
                'failed_routes' => 0,
                'viewports_configured' => count(ViewportConfiguration::all()),
                'total_viewport_combinations' => 0,
                'responsive_failures' => 0,
                'visual_regression_failures' => 0,
                'accessibility_violations' => 0,
                'javascript_errors' => 0,
                'network_failures' => 0,
                'functional_failures' => 0,
                'performance_warnings' => 0,
            ],
            'suites' => [],
            'routes' => [],
            'issues' => [],
        ];

        $hasFailures = false;

        if ($runAll || $this->option('routes')) {
            $this->info('1. Auditing discovered public routes...');
            $baseUrl = rtrim(env('DUSK_BASE_URL', 'http://127.0.0.1:8000'), '/');

            foreach ($eligiblePublic as $route) {
                $url = $baseUrl.$route['url'];
                try {
                    $resp = Http::timeout(10)->get($url);
                    $ok = $resp->successful();
                    $report['summary']['tested_routes']++;
                    if ($ok) {
                        $report['summary']['successful_routes']++;
                    } else {
                        $report['summary']['failed_routes']++;
                        $report['summary']['network_failures']++;
                        $hasFailures = true;
                        $report['issues'][] = [
                            'page_url' => $route['url'],
                            'page_category' => $route['category'],
                            'viewport' => 'HTTP',
                            'component' => 'route',
                            'description' => "Unexpected HTTP {$resp->status()} response.",
                            'severity' => $resp->status() >= 500 ? 'P0' : 'P1',
                            'screenshot' => null,
                            'recommended_correction' => 'Inspect controller, route binding, and Blade template.',
                        ];
                    }
                    $report['routes'][] = [
                        'url' => $route['url'],
                        'category' => $route['category'],
                        'status' => $resp->status(),
                        'passed' => $ok,
                    ];
                } catch (\Throwable $e) {
                    $report['summary']['tested_routes']++;
                    $report['summary']['failed_routes']++;
                    $report['summary']['network_failures']++;
                    $hasFailures = true;
                    $report['issues'][] = [
                        'page_url' => $route['url'],
                        'page_category' => $route['category'],
                        'viewport' => 'HTTP',
                        'component' => 'network',
                        'description' => $e->getMessage(),
                        'severity' => 'P0',
                        'screenshot' => null,
                        'recommended_correction' => 'Ensure local server is reachable at '.$baseUrl,
                    ];
                }
            }
        }

        if ($runAll || $this->option('functional')) {
            $this->info('2. Running PHPUnit Unit, Feature & Tools test suites...');
            $phpunit = $this->runArtisanSubprocess(['test']);
            $report['suites']['phpunit'] = $phpunit;
            if (! $phpunit['passed']) {
                $report['summary']['functional_failures']++;
                $hasFailures = true;
                $report['issues'][] = [
                    'page_url' => 'PHPUnit Suite',
                    'page_category' => 'functional',
                    'viewport' => 'CLI',
                    'component' => 'phpunit',
                    'description' => 'One or more PHPUnit tests failed.',
                    'severity' => 'P1',
                    'screenshot' => null,
                    'recommended_correction' => 'Inspect phpunit output in suites.phpunit.output.',
                ];
            }

            $this->info('3. Running Dusk functional, navigation, Livewire & tool workspace tests...');
            foreach (['HomepageLayoutTest', 'NavigationTest', 'ToolWorkspaceTest', 'LivewireInteractionTest'] as $duskClass) {
                $res = $this->runDuskFilter($duskClass);
                $report['suites'][$duskClass] = $res;
                if (! $res['passed']) {
                    $report['summary']['functional_failures']++;
                    $hasFailures = true;
                    $report['issues'][] = [
                        'page_url' => $duskClass,
                        'page_category' => 'browser_functional',
                        'viewport' => '1440x900',
                        'component' => $duskClass,
                        'description' => "Dusk suite {$duskClass} failed.",
                        'severity' => 'P1',
                        'screenshot' => null,
                        'recommended_correction' => 'Check tests/Browser/screenshots or Dusk failure logs.',
                    ];
                }
            }
        }

        if ($runAll || $this->option('responsive')) {
            $this->info('4. Running Dusk responsive layout suite across all 8 viewports...');
            $res = $this->runDuskFilter('ResponsiveLayoutTest');
            $report['suites']['ResponsiveLayoutTest'] = $res;
            $report['summary']['total_viewport_combinations'] = 5 * count(ViewportConfiguration::all());
            if (! $res['passed']) {
                $report['summary']['responsive_failures']++;
                $hasFailures = true;
                $report['issues'][] = [
                    'page_url' => 'ResponsiveLayoutTest',
                    'page_category' => 'responsive',
                    'viewport' => '320x740 .. 1920x1080',
                    'component' => 'layout',
                    'description' => 'Responsive layout assertion failed.',
                    'severity' => 'P1',
                    'screenshot' => null,
                    'recommended_correction' => 'Inspect overflowing element reported by LayoutAssertionService.',
                ];
            }
        }

        if ($runAll || $this->option('accessibility')) {
            $this->info('5. Running precompiled axe-core accessibility audit...');
            $res = $this->runDuskFilter('AccessibilityTest');
            $report['suites']['AccessibilityTest'] = $res;
            if (! $res['passed']) {
                $report['summary']['accessibility_violations']++;
                $hasFailures = true;
                $report['issues'][] = [
                    'page_url' => 'AccessibilityTest',
                    'page_category' => 'accessibility',
                    'viewport' => '1440x900',
                    'component' => 'axe-core',
                    'description' => 'Critical or serious WCAG accessibility violation detected.',
                    'severity' => 'P1',
                    'screenshot' => null,
                    'recommended_correction' => 'Fix aria/label/contrast violation reported by axe-core.',
                ];
            }
        }

        if ($runAll || $this->option('visual')) {
            $this->info('6. Running PHP GD visual regression comparison...');
            $res = $this->runDuskFilter('VisualRegressionTest');
            $report['suites']['VisualRegressionTest'] = $res;
            if (! $res['passed']) {
                $report['summary']['visual_regression_failures']++;
                $hasFailures = true;
                $report['issues'][] = [
                    'page_url' => 'VisualRegressionTest',
                    'page_category' => 'visual_regression',
                    'viewport' => '1440x900 / 375x812',
                    'component' => 'screenshot-diff',
                    'description' => 'Screenshot diff exceeded configured threshold.',
                    'severity' => 'P2',
                    'screenshot' => 'tests/Browser/Screenshots/diff/',
                    'recommended_correction' => 'Inspect diff PNG in tests/Browser/Screenshots/diff/ before approving baseline.',
                ];
            }
        }

        $this->writeReports($report);
        $this->info('QA reports written to reports/toolnest-qa/toolnest-qa-report.html and .json');

        return $hasFailures ? self::FAILURE : self::SUCCESS;
    }

    protected function runDuskFilter(string $filter): array
    {
        if (PHP_OS_FAMILY === 'Windows') {
            @exec('taskkill /F /IM chromedriver-win.exe 2>NUL');
            usleep(400000);
        } else {
            sleep(1);
        }

        return $this->runArtisanSubprocess(['dusk', '--filter='.$filter]);
    }

    protected function runArtisanSubprocess(array $args): array
    {
        $env = ($args[0] ?? '') === 'test'
            ? [
                'APP_ENV' => 'testing',
                'DB_CONNECTION' => 'sqlite',
                'DB_DATABASE' => ':memory:',
                'CACHE_STORE' => 'array',
                'SESSION_DRIVER' => 'array',
                'QUEUE_CONNECTION' => 'sync',
            ]
            : null;

        $process = new Process(array_merge([PHP_BINARY, base_path('artisan')], $args), base_path(), $env);
        $process->setTimeout(300);
        $process->run();

        return [
            'command' => implode(' ', $args),
            'passed' => $process->isSuccessful(),
            'exit_code' => $process->getExitCode(),
            'output' => mb_substr($process->getOutput().$process->getErrorOutput(), 0, 8000),
        ];
    }

    protected function writeReports(array $report): void
    {
        $dir = base_path('reports/toolnest-qa');
        if (! is_dir($dir)) {
            File::makeDirectory($dir, 0775, true);
        }

        File::put(
            $dir.DIRECTORY_SEPARATOR.'toolnest-qa-report.json',
            json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );

        $s = $report['summary'];
        $issueRows = '';
        foreach ($report['issues'] as $issue) {
            $issueRows .= sprintf(
                '<tr><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>',
                e($issue['severity']),
                e($issue['page_url']),
                e($issue['page_category']),
                e($issue['viewport']),
                e($issue['component']),
                e($issue['description']),
                e($issue['recommended_correction'])
            );
        }
        if ($issueRows === '') {
            $issueRows = '<tr><td colspan="7">No issues detected in this QA run.</td></tr>';
        }

        $suiteRows = '';
        foreach ($report['suites'] as $name => $suite) {
            $badge = $suite['passed'] ? '<span class="pass">PASS</span>' : '<span class="fail">FAIL</span>';
            $suiteRows .= sprintf('<tr><td>%s</td><td>%s</td><td>%d</td></tr>', e($name), $badge, (int) $suite['exit_code']);
        }

        $html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Every Days Tool Automated QA Report</title>
<style>
body{font-family:Inter,system-ui,sans-serif;background:#F8FAFC;color:#101828;margin:0;padding:32px}
.wrap{max-width:1180px;margin:0 auto}
.card{background:#fff;border:1px solid #E2E8F0;border-radius:14px;padding:20px;margin-bottom:20px}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px}
.kpi{background:#F8FAFC;border:1px solid #E2E8F0;border-radius:10px;padding:14px}
.kpi .val{font-size:22px;font-weight:700;color:#155EEF}
table{width:100%;border-collapse:collapse;font-size:13px}
th,td{border-bottom:1px solid #E2E8F0;padding:10px 8px;text-align:left}
th{background:#F8FAFC;color:#475467;font-weight:600}
.pass{color:#16A34A;font-weight:700}.fail{color:#DC2626;font-weight:700}
</style>
</head>
<body>
<div class="wrap">
<div class="card">
<h1>Every Days Tool Automated QA Report</h1>
<p>Generated at: {$report['generated_at']} | Base URL: {$report['base_url']}</p>
<div class="grid">
<div class="kpi"><div>Discovered Routes</div><div class="val">{$s['total_discovered_routes']}</div></div>
<div class="kpi"><div>Tested Routes</div><div class="val">{$s['tested_routes']}</div></div>
<div class="kpi"><div>Successful Routes</div><div class="val">{$s['successful_routes']}</div></div>
<div class="kpi"><div>Failed Routes</div><div class="val">{$s['failed_routes']}</div></div>
<div class="kpi"><div>Skipped Routes</div><div class="val">{$s['skipped_routes']}</div></div>
<div class="kpi"><div>Viewport Combinations</div><div class="val">{$s['total_viewport_combinations']}</div></div>
<div class="kpi"><div>Responsive Failures</div><div class="val">{$s['responsive_failures']}</div></div>
<div class="kpi"><div>Visual Failures</div><div class="val">{$s['visual_regression_failures']}</div></div>
<div class="kpi"><div>A11y Violations</div><div class="val">{$s['accessibility_violations']}</div></div>
<div class="kpi"><div>Functional Failures</div><div class="val">{$s['functional_failures']}</div></div>
</div>
</div>
<div class="card">
<h2>Test Suites</h2>
<table><thead><tr><th>Suite</th><th>Status</th><th>Exit Code</th></tr></thead><tbody>{$suiteRows}</tbody></table>
</div>
<div class="card">
<h2>Issues</h2>
<table><thead><tr><th>Severity</th><th>Page URL</th><th>Category</th><th>Viewport</th><th>Component</th><th>Description</th><th>Recommended Fix</th></tr></thead><tbody>{$issueRows}</tbody></table>
</div>
</div>
</body>
</html>
HTML;

        File::put($dir.DIRECTORY_SEPARATOR.'toolnest-qa-report.html', $html);
    }
}

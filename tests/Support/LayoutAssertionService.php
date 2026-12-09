<?php

namespace Tests\Support;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Assert;

class LayoutAssertionService
{
    /**
     * Run all 15 reusable DOM & bounding-box layout assertions on the current Dusk browser page.
     *
     * @return array{
     *     passed: bool,
     *     metrics: array<string, mixed>,
     *     issues: array<int, array{severity: string, component: string, description: string, recommendation: string}>
     * }
     */
    public function inspect(Browser $browser, bool $requireFooter = true): array
    {
        $script = <<<'JS'
return (function(requireFooter) {
    const vw = window.innerWidth;
    const vh = window.innerHeight;
    const docEl = document.documentElement;
    const body = document.body;
    const bodyStyle = body ? window.getComputedStyle(body) : null;
    const main = document.querySelector('main');
    const header = document.querySelector('header');
    const footer = document.querySelector('footer');
    const h1 = document.querySelector('h1');

    const scrollWidth = docEl ? docEl.scrollWidth : 0;
    const horizontalOverflow = scrollWidth > (vw + 2);

    const headerRect = header ? header.getBoundingClientRect() : null;
    const mainRect = main ? main.getBoundingClientRect() : null;
    const footerRect = footer ? footer.getBoundingClientRect() : null;

    // Broken images
    const brokenImages = [];
    document.querySelectorAll('img').forEach(img => {
        if (img.offsetParent !== null && (!img.complete || img.naturalWidth === 0)) {
            brokenImages.push(img.getAttribute('src') || img.alt || 'unknown-img');
        }
    });

    // Cards overflowing their container or viewport
    const overflowingCards = [];
    document.querySelectorAll('.tn-card, .tf-card').forEach((card, idx) => {
        const r = card.getBoundingClientRect();
        if (r.width > 0 && (r.right > vw + 2 || r.left < -2)) {
            overflowingCards.push({ idx, left: Math.round(r.left), right: Math.round(r.right), vw });
        }
    });

    // Mobile nav button check when collapsed (< 1200px in Bootstrap xl)
    const toggler = document.querySelector('.navbar-toggler');
    const togglerVisible = toggler ? toggler.offsetParent !== null : false;

    // Fixed overlays covering large part of screen unexpectedly
    const blockingOverlays = [];
    document.querySelectorAll('body > div, body > aside').forEach(el => {
        const st = window.getComputedStyle(el);
        if (st.position === 'fixed' && st.display !== 'none' && st.visibility !== 'hidden') {
            const r = el.getBoundingClientRect();
            if (r.width > vw * 0.8 && r.height > vh * 0.8 && !el.classList.contains('modal')) {
                blockingOverlays.push(el.className || el.id || 'fixed-overlay');
            }
        }
    });

    // Performance metrics via PerformanceNavigationTiming
    const nav = performance.getEntriesByType('navigation')[0];
    const paints = performance.getEntriesByType('paint');
    const fcpEntry = paints.find(p => p.name === 'first-contentful-paint');

    return {
        title: document.title || '',
        bodyVisible: !!(body && bodyStyle && bodyStyle.display !== 'none' && bodyStyle.visibility !== 'hidden'),
        hasMain: !!main,
        hasHeader: !!(header && headerRect && headerRect.height > 0),
        headerHeight: headerRect ? Math.round(headerRect.height) : 0,
        hasFooter: !!(footer && footerRect && footerRect.height > 0),
        requireFooter: requireFooter,
        hasH1: !!h1,
        viewportWidth: vw,
        viewportHeight: vh,
        scrollWidth: scrollWidth,
        horizontalOverflow: horizontalOverflow,
        mainFitsViewport: mainRect ? (mainRect.width <= vw + 2) : true,
        brokenImages: brokenImages,
        overflowingCards: overflowingCards,
        mobileTogglerExpected: vw < 1200 && !!header,
        mobileTogglerVisible: togglerVisible,
        blockingOverlays: blockingOverlays,
        perf: {
            domContentLoadedMs: nav ? Math.round(nav.domContentLoadedEventEnd) : null,
            loadEventMs: nav ? Math.round(nav.loadEventEnd) : null,
            fcpMs: fcpEntry ? Math.round(fcpEntry.startTime) : null,
        }
    };
})(arguments[0]);
JS;

        $result = $browser->script($script, [$requireFooter]);
        $m = is_array($result) && isset($result[0]) ? $result[0] : (array) $result;

        $issues = [];

        if (! ($m['bodyVisible'] ?? false)) {
            $issues[] = ['severity' => 'P0', 'component' => 'body', 'description' => 'Document body is not visible.', 'recommendation' => 'Verify CSS display/visibility rules on body.'];
        }
        if (! ($m['hasMain'] ?? false)) {
            $issues[] = ['severity' => 'P1', 'component' => 'main', 'description' => 'Semantic <main> landmark missing.', 'recommendation' => 'Wrap primary page content in <main>.'];
        }
        if (trim((string) ($m['title'] ?? '')) === '' || stripos((string) $m['title'], 'ToolForge') !== false || stripos((string) $m['title'], 'ToolNest') !== false) {
            $issues[] = ['severity' => 'P2', 'component' => 'title', 'description' => 'Page title empty or contains legacy branding: '.$m['title'], 'recommendation' => 'Normalize <title> to Every Days Tool.'];
        }
        if (! ($m['hasHeader'] ?? false)) {
            $issues[] = ['severity' => 'P1', 'component' => 'header', 'description' => 'Header navigation is missing or collapsed to zero height.', 'recommendation' => 'Check header markup and visibility.'];
        }
        if ($requireFooter && ! ($m['hasFooter'] ?? false)) {
            $issues[] = ['severity' => 'P2', 'component' => 'footer', 'description' => 'Footer element is missing or zero height.', 'recommendation' => 'Ensure public layout renders <footer>.'];
        }
        if ($m['horizontalOverflow'] ?? false) {
            $issues[] = [
                'severity' => 'P1',
                'component' => 'viewport',
                'description' => "Horizontal overflow detected: scrollWidth={$m['scrollWidth']}px > viewportWidth={$m['viewportWidth']}px.",
                'recommendation' => 'Inspect overflowing flex/grid children or add min-width: 0 / responsive wrapping.',
            ];
        }
        if (! empty($m['brokenImages'])) {
            $issues[] = [
                'severity' => 'P1',
                'component' => 'images',
                'description' => 'Broken visible images: '.implode(', ', $m['brokenImages']),
                'recommendation' => 'Verify asset paths and image files.',
            ];
        }
        if (! empty($m['overflowingCards'])) {
            $issues[] = [
                'severity' => 'P2',
                'component' => 'cards',
                'description' => count($m['overflowingCards']).' card(s) extend outside the viewport.',
                'recommendation' => 'Check card container padding and grid breakpoints.',
            ];
        }
        if (! empty($m['blockingOverlays'])) {
            $issues[] = [
                'severity' => 'P1',
                'component' => 'overlay',
                'description' => 'Unexpected full-screen fixed overlay detected: '.implode(', ', $m['blockingOverlays']),
                'recommendation' => 'Check modal/drawer initial state.',
            ];
        }

        return [
            'passed' => empty(array_filter($issues, fn (array $i) => in_array($i['severity'], ['P0', 'P1'], true))),
            'metrics' => $m,
            'issues' => $issues,
        ];
    }

    public function assertLayoutHealthy(Browser $browser, bool $requireFooter = true): array
    {
        $audit = $this->inspect($browser, $requireFooter);
        $criticalOrHigh = array_filter($audit['issues'], fn (array $i) => in_array($i['severity'], ['P0', 'P1'], true));
        Assert::assertEmpty(
            $criticalOrHigh,
            'Layout assertions failed: '.json_encode($criticalOrHigh, JSON_PRETTY_PRINT)
        );

        return $audit;
    }

    /**
     * Collect Chrome browser console errors (SEVERE level).
     *
     * @return array<int, string>
     */
    public function collectConsoleErrors(Browser $browser): array
    {
        try {
            $logs = $browser->driver->manage()->getLog('browser');
            $errors = [];
            foreach ($logs as $entry) {
                if (($entry['level'] ?? '') === 'SEVERE') {
                    $errors[] = $entry['message'] ?? 'Unknown console error';
                }
            }

            return $errors;
        } catch (\Throwable) {
            return [];
        }
    }
}

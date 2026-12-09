@props([
    'icon' => null,
    'slug' => null,
    'category' => null,
    'size' => 28,
    'alt' => '',
])

@php
    $slugStr = strtolower((string) $slug);
    $iconStr = strtolower((string) $icon);
    $catStr = strtolower((string) $category);

    $hasWord = static fn (string $haystack, string $word): bool => (bool) preg_match('/(^|-)' . preg_quote($word, '/') . '(-|$)/', $haystack);

    $file = null;

    if ($hasWord($slugStr, 'qr') || $iconStr === 'qr-code') {
        $file = 'tool-qr.svg';
    } elseif ($hasWord($slugStr, 'image') || $hasWord($slugStr, 'media') || in_array($iconStr, ['image', 'image-down', 'file-image'], true)) {
        $file = 'tool-image.svg';
    } elseif ($hasWord($slugStr, 'pdf') || $hasWord($slugStr, 'document') || $hasWord($slugStr, 'markdown') || $hasWord($slugStr, 'word') || in_array($iconStr, ['file-text', 'files', 'file-edit', 'pilcrow'], true)) {
        $file = 'tool-document.svg';
    } elseif ($hasWord($slugStr, 'password') || $hasWord($slugStr, 'hash') || $hasWord($slugStr, 'jwt') || $hasWord($slugStr, 'encrypt') || $hasWord($slugStr, 'ssl') || $hasWord($slugStr, 'security') || in_array($iconStr, ['lock', 'key', 'key-round', 'shield-check', 'shield-alert', 'fingerprint'], true)) {
        $file = 'tool-security.svg';
    } elseif ($hasWord($slugStr, 'folder') || $hasWord($slugStr, 'storage') || $hasWord($slugStr, 'archive') || $hasWord($slugStr, 'bundle') || in_array($iconStr, ['archive', 'hard-drive', 'boxes', 'package'], true)) {
        $file = 'tool-folder.svg';
    } elseif ($hasWord($slugStr, 'chart') || $hasWord($slugStr, 'benchmark') || $hasWord($slugStr, 'comparison') || $hasWord($slugStr, 'analytics') || $hasWord($slugStr, 'margin') || $hasWord($slugStr, 'profit') || in_array($iconStr, ['bar-chart-2', 'trending-up', 'activity'], true)) {
        $file = 'tool-chart.svg';
    } elseif ($hasWord($slugStr, 'clock') || $hasWord($slugStr, 'time') || $hasWord($slugStr, 'timezone') || $hasWord($slugStr, 'cron') || $hasWord($slugStr, 'date') || $hasWord($slugStr, 'age') || in_array($iconStr, ['clock', 'sliders', 'sliders-horizontal'], true)) {
        $file = 'cat-productivity.svg';
    } elseif ($hasWord($slugStr, 'solar') || $hasWord($slugStr, 'battery') || $hasWord($slugStr, 'energy') || $hasWord($slugStr, 'inverter') || $hasWord($slugStr, 'electricity') || in_array($iconStr, ['sun', 'sun-medium', 'battery', 'battery-charging', 'zap'], true)) {
        $file = 'cat-solar.svg';
    } elseif ($hasWord($slugStr, 'india') || $hasWord($slugStr, 'gst') || $hasWord($slugStr, 'sip') || $hasWord($slugStr, 'emi') || $hasWord($slugStr, 'ppf') || $hasWord($slugStr, 'hra') || $hasWord($slugStr, 'epf') || $iconStr === 'indian-rupee') {
        $file = 'cat-india.svg';
    }

    if ($file === null) {
        $categoryMap = [
            'ai-tools' => 'cat-ai.svg',
            'developer-tools' => 'cat-developer.svg',
            'business-tools' => 'cat-business.svg',
            'creator-tools' => 'cat-creator.svg',
            'seo-tools' => 'cat-seo.svg',
            'cloud-finops' => 'cat-cloud.svg',
            'india-calculators' => 'cat-india.svg',
            'solar-energy' => 'cat-solar.svg',
            'productivity-utilities' => 'cat-productivity.svg',
        ];
        $file = $categoryMap[$catStr] ?? $categoryMap[$slugStr] ?? match ($iconStr) {
            'bot', 'cpu', 'database' => 'cat-ai.svg',
            'code-2', 'code', 'braces', 'webhook', 'regex', 'git-branch', 'git-fork', 'container' => 'cat-developer.svg',
            'briefcase', 'store', 'shopping-bag', 'receipt', 'coins', 'credit-card' => 'cat-business.svg',
            'sparkles', 'video', 'megaphone', 'palette' => 'cat-creator.svg',
            'search-check', 'search', 'globe', 'globe-2', 'radar', 'link' => 'cat-seo.svg',
            'cloud', 'cloud-upload', 'server', 'layers' => 'cat-cloud.svg',
            'home', 'car', 'wallet', 'landmark', 'piggy-bank' => 'cat-india.svg',
            default => 'cat-calculators.svg',
        };
    }
@endphp

<img
    src="{{ asset('assets/images/icons/' . $file) }}"
    alt="{{ $alt }}"
    width="{{ $size }}"
    height="{{ $size }}"
    class="tn-illust-icon"
>

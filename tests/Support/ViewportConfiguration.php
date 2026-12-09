<?php

namespace Tests\Support;

class ViewportConfiguration
{
    /**
     * Exact 8 responsive viewports required by the ToolNest QA specification.
     *
     * @return array<string, array{key: string, label: string, width: int, height: int, group: string}>
     */
    public static function all(): array
    {
        return [
            'small_mobile' => [
                'key' => 'small_mobile',
                'label' => 'Small Mobile',
                'width' => 320,
                'height' => 740,
                'group' => 'mobile',
            ],
            'mobile' => [
                'key' => 'mobile',
                'label' => 'Mobile',
                'width' => 375,
                'height' => 812,
                'group' => 'mobile',
            ],
            'large_mobile' => [
                'key' => 'large_mobile',
                'label' => 'Large Mobile',
                'width' => 430,
                'height' => 932,
                'group' => 'mobile',
            ],
            'tablet' => [
                'key' => 'tablet',
                'label' => 'Tablet',
                'width' => 768,
                'height' => 1024,
                'group' => 'tablet',
            ],
            'small_laptop' => [
                'key' => 'small_laptop',
                'label' => 'Small Laptop',
                'width' => 1024,
                'height' => 768,
                'group' => 'desktop',
            ],
            'desktop' => [
                'key' => 'desktop',
                'label' => 'Desktop',
                'width' => 1366,
                'height' => 768,
                'group' => 'desktop',
            ],
            'large_desktop' => [
                'key' => 'large_desktop',
                'label' => 'Large Desktop',
                'width' => 1440,
                'height' => 900,
                'group' => 'desktop',
            ],
            'full_hd' => [
                'key' => 'full_hd',
                'label' => 'Full HD',
                'width' => 1920,
                'height' => 1080,
                'group' => 'desktop',
            ],
        ];
    }

    /**
     * @return array<string, array{key: string, label: string, width: int, height: int, group: string}>
     */
    public static function mobile(): array
    {
        return array_filter(self::all(), fn (array $vp) => $vp['group'] === 'mobile');
    }

    /**
     * @return array<string, array{key: string, label: string, width: int, height: int, group: string}>
     */
    public static function desktop(): array
    {
        return array_filter(self::all(), fn (array $vp) => $vp['group'] === 'desktop');
    }

    public static function get(string $key): array
    {
        $all = self::all();
        if (! isset($all[$key])) {
            throw new \InvalidArgumentException("Unknown viewport key: {$key}");
        }

        return $all[$key];
    }
}

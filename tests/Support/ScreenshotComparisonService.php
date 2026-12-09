<?php

namespace Tests\Support;

use RuntimeException;

class ScreenshotComparisonService
{
    protected string $baseDir;

    public function __construct(?string $baseDir = null)
    {
        $this->baseDir = $baseDir ?? base_path('tests/Browser/Screenshots');
        foreach (['baseline', 'actual', 'diff', 'failures'] as $sub) {
            $dir = $this->baseDir.DIRECTORY_SEPARATOR.$sub;
            if (! is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
        }
    }

    public function baselinePath(string $name): string
    {
        return $this->baseDir.DIRECTORY_SEPARATOR.'baseline'.DIRECTORY_SEPARATOR.$this->normalizeName($name);
    }

    public function actualPath(string $name): string
    {
        return $this->baseDir.DIRECTORY_SEPARATOR.'actual'.DIRECTORY_SEPARATOR.$this->normalizeName($name);
    }

    public function diffPath(string $name): string
    {
        return $this->baseDir.DIRECTORY_SEPARATOR.'diff'.DIRECTORY_SEPARATOR.$this->normalizeName($name);
    }

    public function failurePath(string $name): string
    {
        return $this->baseDir.DIRECTORY_SEPARATOR.'failures'.DIRECTORY_SEPARATOR.$this->normalizeName($name);
    }

    /**
     * Compare an actual screenshot against its baseline using PHP GD.
     * Never automatically approves changed screenshots.
     *
     * @param  array<int, array{x: int, y: int, width: int, height: int}>  $maskRegions
     * @return array{
     *     status: string,
     *     passed: bool,
     *     diff_percentage: float,
     *     changed_pixels: int,
     *     total_pixels: int,
     *     baseline: string,
     *     actual: string,
     *     diff: ?string
     * }
     */
    public function compare(
        string $name,
        float $maxDiffPercentage = 1.0,
        int $channelThreshold = 12,
        array $maskRegions = []
    ): array {
        if (! extension_loaded('gd')) {
            throw new RuntimeException('PHP GD extension is required for screenshot comparison.');
        }

        $baseline = $this->baselinePath($name);
        $actual = $this->actualPath($name);

        if (! is_file($actual)) {
            throw new RuntimeException("Actual screenshot not found: {$actual}");
        }

        if (! is_file($baseline)) {
            return [
                'status' => 'missing_baseline',
                'passed' => false,
                'diff_percentage' => 100.0,
                'changed_pixels' => 0,
                'total_pixels' => 0,
                'baseline' => $baseline,
                'actual' => $actual,
                'diff' => null,
            ];
        }

        $imgA = @imagecreatefrompng($baseline);
        $imgB = @imagecreatefrompng($actual);
        if (! $imgA || ! $imgB) {
            throw new RuntimeException("Unable to load PNG screenshots for {$name}");
        }

        $wA = imagesx($imgA);
        $hA = imagesy($imgA);
        $wB = imagesx($imgB);
        $hB = imagesy($imgB);

        $width = min($wA, $wB);
        $height = min($hA, $hB);
        $maxW = max($wA, $wB);
        $maxH = max($hA, $hB);

        $diffImg = imagecreatetruecolor($maxW, $maxH);
        $bg = imagecolorallocate($diffImg, 248, 250, 252);
        imagefill($diffImg, 0, 0, $bg);
        $highlight = imagecolorallocate($diffImg, 220, 38, 38);

        $totalPixels = $maxW * $maxH;
        $changedPixels = ($maxW * $maxH) - ($width * $height);

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                if ($this->isMasked($x, $y, $maskRegions)) {
                    $c = imagecolorat($imgB, $x, $y);
                    imagesetpixel($diffImg, $x, $y, $c);

                    continue;
                }

                $rgbA = imagecolorat($imgA, $x, $y);
                $rgbB = imagecolorat($imgB, $x, $y);

                $rDiff = abs((($rgbA >> 16) & 0xFF) - (($rgbB >> 16) & 0xFF));
                $gDiff = abs((($rgbA >> 8) & 0xFF) - (($rgbB >> 8) & 0xFF));
                $bDiff = abs(($rgbA & 0xFF) - ($rgbB & 0xFF));

                if ($rDiff > $channelThreshold || $gDiff > $channelThreshold || $bDiff > $channelThreshold) {
                    $changedPixels++;
                    imagesetpixel($diffImg, $x, $y, $highlight);
                } else {
                    imagesetpixel($diffImg, $x, $y, $rgbB);
                }
            }
        }

        $diffPct = $totalPixels > 0 ? round(($changedPixels / $totalPixels) * 100, 4) : 0.0;
        $passed = $diffPct <= $maxDiffPercentage;

        $diffOut = null;
        if (! $passed) {
            $diffOut = $this->diffPath($name);
            imagepng($diffImg, $diffOut);
            copy($actual, $this->failurePath($name));
        }

        imagedestroy($imgA);
        imagedestroy($imgB);
        imagedestroy($diffImg);

        return [
            'status' => $passed ? 'matched' : 'visual_regression_detected',
            'passed' => $passed,
            'diff_percentage' => $diffPct,
            'changed_pixels' => $changedPixels,
            'total_pixels' => $totalPixels,
            'baseline' => $baseline,
            'actual' => $actual,
            'diff' => $diffOut,
        ];
    }

    /**
     * Explicit human/CLI approval workflow: promotes an actual screenshot to baseline.
     */
    public function approveBaseline(string $name): bool
    {
        $actual = $this->actualPath($name);
        $baseline = $this->baselinePath($name);
        if (! is_file($actual)) {
            return false;
        }

        return copy($actual, $baseline);
    }

    protected function normalizeName(string $name): string
    {
        return str_ends_with($name, '.png') ? $name : $name.'.png';
    }

    /**
     * @param  array<int, array{x: int, y: int, width: int, height: int}>  $maskRegions
     */
    protected function isMasked(int $x, int $y, array $maskRegions): bool
    {
        foreach ($maskRegions as $rect) {
            if ($x >= $rect['x'] && $x <= ($rect['x'] + $rect['width']) && $y >= $rect['y'] && $y <= ($rect['y'] + $rect['height'])) {
                return true;
            }
        }

        return false;
    }
}

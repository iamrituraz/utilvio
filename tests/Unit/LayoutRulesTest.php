<?php

namespace Tests\Unit;

use Tests\Support\ScreenshotComparisonService;
use Tests\Support\ViewportConfiguration;
use Tests\TestCase;

class LayoutRulesTest extends TestCase
{
    public function test_all_eight_required_viewports_are_configured(): void
    {
        $viewports = ViewportConfiguration::all();

        $this->assertCount(8, $viewports);
        $this->assertSame(320, $viewports['small_mobile']['width']);
        $this->assertSame(375, $viewports['mobile']['width']);
        $this->assertSame(430, $viewports['large_mobile']['width']);
        $this->assertSame(768, $viewports['tablet']['width']);
        $this->assertSame(1024, $viewports['small_laptop']['width']);
        $this->assertSame(1366, $viewports['desktop']['width']);
        $this->assertSame(1440, $viewports['large_desktop']['width']);
        $this->assertSame(1920, $viewports['full_hd']['width']);
    }

    public function test_gd_screenshot_comparison_detects_identical_and_changed_images(): void
    {
        $tmpDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'tn_gd_test_'.uniqid();
        $service = new ScreenshotComparisonService($tmpDir);

        $img1 = imagecreatetruecolor(40, 40);
        $white = imagecolorallocate($img1, 255, 255, 255);
        imagefill($img1, 0, 0, $white);
        imagepng($img1, $service->baselinePath('sample'));
        imagepng($img1, $service->actualPath('sample'));
        imagedestroy($img1);

        $match = $service->compare('sample', 1.0);
        $this->assertTrue($match['passed']);
        $this->assertSame('matched', $match['status']);
        $this->assertSame(0.0, $match['diff_percentage']);

        // Create a changed image
        $img2 = imagecreatetruecolor(40, 40);
        $blue = imagecolorallocate($img2, 21, 94, 239);
        imagefill($img2, 0, 0, $blue);
        imagepng($img2, $service->actualPath('sample'));
        imagedestroy($img2);

        $diff = $service->compare('sample', 1.0);
        $this->assertFalse($diff['passed']);
        $this->assertSame('visual_regression_detected', $diff['status']);
        $this->assertGreaterThan(50.0, $diff['diff_percentage']);
        $this->assertFileExists($diff['diff']);
    }
}

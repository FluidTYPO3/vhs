<?php
namespace FluidTYPO3\Vhs\ViewHelpers\Media;

/*
 * This file is part of the FluidTYPO3/Vhs project under GPLv2 or later.
 *
 * For the full copyright and license information, please read the
 * LICENSE.md file that was distributed with this source code.
 */

use FluidTYPO3\Vhs\Tests\Fixtures\Classes\RecordingImageConverterTestTrait;
use FluidTYPO3\Vhs\Tests\Unit\ViewHelpers\AbstractViewHelperTestCase;
use FluidTYPO3\Vhs\Utility\VersionUtility;
use TYPO3\CMS\Core\Imaging\ImageResource;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;

/**
 * Class ImageViewHelperTest
 */
class ImageViewHelperTest extends AbstractViewHelperTestCase
{
    use RecordingImageConverterTestTrait;

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testCanvasConversionPassesLiteralArguments(): void
    {
        $directory = $this->setUpRecordingConverter();
        $source = 'Jane\'s "Photo".png';
        $canvasColor = "112233' shade '";
        $transparencyColor = "445566' shade '";
        $resource = [20, 10, 'png', $source];
        if (VersionUtility::isCoreAtLeast14()) {
            $file = $this->createMock(File::class);
            $file->method('getName')->willReturn($source);
            $resource = new ImageResource(20, 10, 'png', $source, originalFile: $file);
        }
        $contentObject = $this->createMock(ContentObjectRenderer::class);
        $contentObject->method('getImgResource')->willReturn($resource);
        $this->simulateRequestWithExtbaseParameters(contentObjectRenderer: $contentObject);

        $viewHelper = new ImageViewHelper();
        $viewHelper->setArguments($this->buildViewHelperArguments($viewHelper, [
            'src' => $source,
            'alt' => 'Photo',
            'canvasWidth' => 28,
            'canvasHeight' => 24,
            'canvasColor' => '#' . $canvasColor,
            'transparencyColor' => '#' . $transparencyColor,
        ]));
        $viewHelper->render();

        $target = $directory . '/typo3temp/assets/vhs-canvas-' . md5($source . $canvasColor . '2824') . '.png';
        $this->assertConverterArguments([
            $source, '-background', '#' . $canvasColor, '-transparent', '#' . $transparencyColor,
            '-gravity', 'center', '-extent', '28x24', $target,
        ]);
    }
}

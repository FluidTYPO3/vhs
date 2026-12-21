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

/**
 * Class PdfThumbnailViewHelperTest
 */
class PdfThumbnailViewHelperTest extends AbstractViewHelperTestCase
{
    use RecordingImageConverterTestTrait;

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testPdfConversionPassesLiteralArguments(): void
    {
        $directory = $this->setUpRecordingConverter();
        $filename = 'Jane\'s "Report".pdf';
        $source = $directory . '/' . $filename;
        touch($source);
        $target = $directory . '/typo3temp/assets/vhs-pdf-Jane\'s "Report"-2-' . filemtime($source) . '.png';
        $background = 'blue "shade" $$';

        $viewHelper = $this->createPartialMock(PdfThumbnailViewHelper::class, ['preprocessImage', 'renderTag']);
        $viewHelper->expects(self::once())->method('preprocessImage')->with($target);
        $viewHelper->method('renderTag')->willReturn('<img>');
        $viewHelper->setArguments([
            'src' => $filename,
            'density' => '120 dpi',
            'rotate' => '-90 degrees',
            'page' => '2',
            'background' => $background,
            'forceOverwrite' => false,
        ]);
        self::assertSame('<img>', $viewHelper->render());

        $this->assertConverterArguments([
            '-colorspace', 'RGB', '-density', '120', '-rotate', '-90', $source . '[1]',
            '-background', $background, '-flatten', $target,
        ]);
    }
}

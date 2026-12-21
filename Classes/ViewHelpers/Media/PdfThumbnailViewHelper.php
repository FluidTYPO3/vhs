<?php
namespace FluidTYPO3\Vhs\ViewHelpers\Media;

/*
 * This file is part of the FluidTYPO3/Vhs project under GPLv2 or later.
 *
 * For the full copyright and license information, please read the
 * LICENSE.md file that was distributed with this source code.
 */

use TYPO3\CMS\Core\Utility\CommandUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Converts the provided PDF file into a PNG thumbnail and renders
 * the according image tag using Fluid's standard image ViewHelper
 * thus implementing its arguments. For PDF documents with multiple
 * pages the first page is rendered by default unless specified.
 */
class PdfThumbnailViewHelper extends ImageViewHelper
{
    public function initializeArguments(): void
    {
        parent::initializeArguments();
        $this->registerArgument('path', 'string', 'DEPRECATED: Use src instead');
        $this->registerArgument('minWidth', 'integer', 'DEPRECATED: Use minW instead');
        $this->registerArgument('minHeight', 'integer', 'DEPRECATED: Use minH instead');
        $this->registerArgument('maxWidth', 'integer', 'DEPRECATED: Use maxW instead');
        $this->registerArgument('maxHeight', 'integer', 'DEPRECATED: Use maxH instead');
        $this->registerArgument(
            'density',
            'integer',
            'Canvas resolution for rendering the PDF in dpi (higher means better quality)',
            false,
            100
        );
        $this->registerArgument(
            'background',
            'string',
            'Fill background of resulting image with this color (for transparent source files)'
        );
        $this->registerArgument(
            'rotate',
            'integer',
            'Number of degress to rotate resulting image by (caution: very slow if not multiple of 90)',
            false,
            0
        );
        $this->registerArgument(
            'page',
            'integer',
            'Optional page number to render as thumbnail for PDF documents with multiple pages',
            false,
            1
        );
        $this->registerArgument(
            'forceOverwrite',
            'boolean',
            'Forcibly overwrite existing converted PDF files',
            false,
            false
        );
    }

    public function render(): string
    {
        /** @var string $srcArgument */
        $srcArgument = $this->arguments['src'];
        $src = GeneralUtility::getFileAbsFileName($srcArgument);
        if (!file_exists($src)) {
            return '';
        }
        /** @var array{density: int|string|null, rotate: int|string|null, page: int|string|null} $viewHelperArguments */
        $viewHelperArguments = $this->arguments;
        $density = (int) $viewHelperArguments['density'];
        $rotate = (int) $viewHelperArguments['rotate'];
        $page = (int) $viewHelperArguments['page'];
        /** @var string|null $background */
        $background = $this->arguments['background'];
        $forceOverwrite = (bool) $this->arguments['forceOverwrite'];
        $filename = basename($src);
        $pageArgument = $page > 0 ? $page - 1 : 0;
        if (isset($GLOBALS['TYPO3_CONF_VARS']['GFX']['processor_colorspace'])) {
            $colorspace = $GLOBALS['TYPO3_CONF_VARS']['GFX']['processor_colorspace'];
        } elseif (isset($GLOBALS['TYPO3_CONF_VARS']['GFX']['colorspace'])) {
            $colorspace = $GLOBALS['TYPO3_CONF_VARS']['GFX']['colorspace'];
        } else {
            $colorspace = 'RGB';
        }
        $tempPath = 'typo3temp/assets/';
        $path = GeneralUtility::getFileAbsFileName(
            $tempPath
            . 'vhs-pdf-'
            . pathinfo($filename, PATHINFO_FILENAME)
            . '-'
            . $page
            . '-'
            . filemtime($src)
            . '.png'
        );
        if (!file_exists($path) || $forceOverwrite) {
            $arguments = '-colorspace ' . CommandUtility::escapeShellArgument((string) $colorspace);
            if ($density > 0) {
                $arguments .= ' -density ' . $density;
            }
            if ($rotate !== 0) {
                $arguments .= ' -rotate ' . $rotate;
            }
            $arguments .= ' ' . CommandUtility::escapeShellArgument($src . '[' . $pageArgument . ']');
            if (null !== $background) {
                $arguments .= ' -background ' . CommandUtility::escapeShellArgument((string) $background) . ' -flatten';
            }
            $arguments .= ' ' . CommandUtility::escapeShellArgument($path);
            $command = CommandUtility::imageMagickCommand('convert', $arguments);
            CommandUtility::exec($command);
        }
        $this->preprocessImage($path);
        return $this->renderTag();
    }
}

<?php
namespace FluidTYPO3\Vhs\Tests\Unit\ViewHelpers\Page\Header;

/*
 * This file is part of the FluidTYPO3/Vhs project under GPLv2 or later.
 *
 * For the full copyright and license information, please read the
 * LICENSE.md file that was distributed with this source code.
 */

use FluidTYPO3\Vhs\Tests\Unit\ViewHelpers\AbstractViewHelperTestCase;
use FluidTYPO3\Vhs\Utility\VersionUtility;
use FluidTYPO3\Vhs\ViewHelpers\Page\Header\CanonicalViewHelper;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Http\Uri;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Core\TypoScript\AST\Node\RootNode;
use TYPO3\CMS\Core\TypoScript\FrontendTypoScript;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;

/**
 * Class CanonicalViewHelperTest
 */
class CanonicalViewHelperTest extends AbstractViewHelperTestCase
{
    public function testRendersCanonicalWithMergedConfigAndPlainFrontendRequest(): void
    {
        if (!VersionUtility::isCoreAtLeast13()) {
            self::markTestSkipped('Merged frontend TypoScript is available on TYPO3 v13 and later.');
        }

        $typoScript = new FrontendTypoScript(new RootNode(), [], [], []);
        $typoScript->setSetupArray(['config.' => ['disableAllHeaderCode' => false]]);
        $typoScript->setConfigArray(['disableAllHeaderCode' => true]);
        $contentObject = $this->createMock(ContentObjectRenderer::class);
        $contentObject->expects(self::exactly(2))->method('typoLink_URL')->with([
            'parameter' => 42,
            'forceAbsoluteUrl' => true,
            'addQueryString' => true,
            'addQueryString.' => ['exclude' => 'id'],
        ])->willReturn('/site/page');
        $request = $GLOBALS['TYPO3_REQUEST']
            ->withoutAttribute('extbase')
            ->withUri(new Uri('https://example.test/site/current'))
            ->withAttribute('currentContentObject', $contentObject)
            ->withAttribute('frontend.typoscript', $typoScript);
        $this->renderingContext->setAttribute(ServerRequestInterface::class, $request);

        $viewHelper = new CanonicalViewHelper();
        $viewHelper->setRenderingContext($this->renderingContext);
        $viewHelper->setArguments(['pageUid' => 42, 'queryStringMethod' => 'GET']);
        $tag = '<link rel="canonical" href="https://example.test/site/page" />';
        self::assertSame($tag, $viewHelper->render());

        $pageRenderer = $this->createMock(PageRenderer::class);
        $pageRenderer->expects(self::once())->method('addHeaderData')->with($tag);
        GeneralUtility::setSingletonInstance(PageRenderer::class, $pageRenderer);
        $typoScript->setConfigArray(['disableAllHeaderCode' => false]);
        self::assertSame('', $viewHelper->render());
    }
}

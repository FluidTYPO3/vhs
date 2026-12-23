<?php
namespace FluidTYPO3\Vhs\Tests\Unit\ViewHelpers\Render;

/*
 * This file is part of the FluidTYPO3/Vhs project under GPLv2 or later.
 *
 * For the full copyright and license information, please read the
 * LICENSE.md file that was distributed with this source code.
 */

use FluidTYPO3\Vhs\Tests\Fixtures\Classes\RenderingContext;
use FluidTYPO3\Vhs\Tests\Unit\ViewHelpers\AbstractViewHelperTestCase;
use FluidTYPO3\Vhs\Utility\VersionUtility;
use FluidTYPO3\Vhs\View\UncacheTemplateView;
use FluidTYPO3\Vhs\ViewHelpers\Render\UncacheViewHelper;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Http\Uri;
use TYPO3\CMS\Core\Security\AllowedCallableAssertion;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Configuration\ConfigurationManagerInterface;
use TYPO3\CMS\Fluid\View\TemplatePaths;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectArrayInternalContentObject;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\Page\PageParts;

/**
 * Class UncacheViewHelperTest
 */
class UncacheViewHelperTest extends AbstractViewHelperTestCase
{
    public function testRegistersPartialForUncachedRendering(): void
    {
        if (!VersionUtility::isCoreAtLeast14()) {
            self::markTestSkipped('The frontend PageParts registry was introduced in TYPO3 v14.');
        }

        $contentObject = $this->createMock(ContentObjectRenderer::class);
        $this->simulateRequestWithExtbaseParameters(contentObjectRenderer: $contentObject);
        $pageParts = new PageParts();
        $request = $GLOBALS['TYPO3_REQUEST']->withAttribute('frontend.page.parts', $pageParts);
        $GLOBALS['TYPO3_REQUEST'] = $request;
        $this->renderingContext->setAttribute(ServerRequestInterface::class, $request);
        GeneralUtility::setSingletonInstance(
            ConfigurationManagerInterface::class,
            $this->createMock(ConfigurationManagerInterface::class)
        );

        $coa = new ContentObjectArrayInternalContentObject();
        $coa->setRequest($request);
        $coa->setContentObjectRenderer($contentObject);
        $contentObject->expects(self::once())->method('cObjGetSingle')->with('COA_INT', self::isType('array'))
            ->willReturnCallback(static fn (string $name, array $conf): string => $coa->render($conf));

        $placeholder = UncacheViewHelper::renderStatic([
            'partial' => 'Example',
            'section' => null,
            'arguments' => ['value' => 'test'],
            'persistPartialPaths' => false,
        ], static fn (): string => '', $this->renderingContext);

        $cachedPageParts = unserialize(serialize($pageParts));
        [$element] = $cachedPageParts->getNotCachedContentElementRegistry();
        self::assertSame('<!--' . $element['substKey'] . '-->', $placeholder);
        self::assertSame('Example', $element['conf']['10.']['partial']);
        self::assertSame(['value' => 'test'], $element['conf']['10.']['arguments']);
        self::assertSame(UncacheTemplateView::class . '->callUserFunction', $element['conf']['10.']['userFunc']);
        self::assertTrue((new AllowedCallableAssertion())->isTrusted([UncacheTemplateView::class, 'callUserFunction']));

        $GLOBALS['TYPO3_REQUEST'] = $request
            ->withUri(new Uri('https://example.test/next-request'))
            ->withAttribute('frontend.page.parts', $cachedPageParts);
        $renderingContext = new RenderingContext();
        $paths = $this->createMock(TemplatePaths::class);
        $paths->method('getPartialIdentifier')->with('Example')->willReturn('Example');
        $paths->method('getPartialSource')->with('Example')->willReturn('{value} <v:uri.request />');
        $renderingContext->setTemplatePaths($paths);
        $view = $this->createPartialMock(UncacheTemplateView::class, [
            'createRenderingContextWithRenderingContextFactory',
        ]);
        $view->method('createRenderingContextWithRenderingContextFactory')->willReturn($renderingContext);

        self::assertSame(
            'test https://example.test/next-request',
            $view->callUserFunction('', $element['conf']['10.'])
        );
    }
}

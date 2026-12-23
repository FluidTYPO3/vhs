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
use FluidTYPO3\Vhs\ViewHelpers\Page\Header\TitleViewHelper;
use PHPUnit\Framework\MockObject\MockObject;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\Controller\TypoScriptFrontendController;

/**
 * Class TitleViewHelperTest
 */
class TitleViewHelperTest extends AbstractViewHelperTestCase
{
    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testDeprecatesOnlyTheIndexedOverrideWhenThePropertyIsUnavailable(): void
    {
        if (VersionUtility::isCoreBelow14()) {
            $controller = $this->createMock(TypoScriptFrontendController::class);
            if (property_exists($controller, 'indexedDocTitle')) {
                self::markTestSkipped('This frontend controller still provides the indexed title property.');
            }
            $GLOBALS['TYPO3_REQUEST'] = $GLOBALS['TYPO3_REQUEST']->withAttribute('frontend.controller', $controller);
        }

        $pageRenderer = $this->mockPageRenderer();
        $pageRenderer->expects(self::exactly(2))->method('setTitle')->with('Example title');
        $deprecations = [];
        set_error_handler(
            static function (int $severity, string $message) use (&$deprecations): bool {
                $deprecations[] = $message;
                return true;
            },
            E_USER_DEPRECATED
        );
        try {
            $this->renderTitle(false);
            self::assertSame([], $deprecations);
            $this->renderTitle(true);
        } finally {
            restore_error_handler();
        }

        self::assertCount(1, $deprecations);
        self::assertStringContainsString('setIndexedDocTitle', $deprecations[0]);
    }

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testSetsTheLegacyIndexedTitleWhenTheControllerProvidesIt(): void
    {
        if (!VersionUtility::isCoreBelow14()) {
            self::markTestSkipped('The legacy frontend controller requires TYPO3 v12 or v13.');
        }

        $controller = new class extends TypoScriptFrontendController {
            public string $indexedDocTitle = '';

            public function __construct()
            {
            }
        };
        $GLOBALS['TYPO3_REQUEST'] = $GLOBALS['TYPO3_REQUEST']->withAttribute('frontend.controller', $controller);
        $pageRenderer = $this->mockPageRenderer();
        $pageRenderer->expects(self::once())->method('setTitle')->with('Example title');

        $this->renderTitle(true);

        self::assertSame('Example title', $controller->indexedDocTitle);
    }

    private function mockPageRenderer(): PageRenderer&MockObject
    {
        // TYPO3 v12 evaluates the renderer's property defaults even when its constructor is disabled.
        SystemEnvironmentBuilder::run(0, SystemEnvironmentBuilder::REQUESTTYPE_CLI);
        $pageRenderer = $this->getMockBuilder(PageRenderer::class)
            ->onlyMethods(['setTitle'])
            ->disableOriginalConstructor()
            ->getMock();
        GeneralUtility::setSingletonInstance(PageRenderer::class, $pageRenderer);
        return $pageRenderer;
    }

    private function renderTitle(bool $setIndexedDocTitle): void
    {
        TitleViewHelper::renderStatic([
            'title' => ' Example  title ',
            'whitespaceString' => ' ',
            'setIndexedDocTitle' => $setIndexedDocTitle,
        ], static fn (): string => '', $this->renderingContext);
    }
}

<?php
namespace FluidTYPO3\Vhs\ViewHelpers\Page;

/*
 * This file is part of the FluidTYPO3/Vhs project under GPLv2 or later.
 *
 * For the full copyright and license information, please read the
 * LICENSE.md file that was distributed with this source code.
 */

use FluidTYPO3\Vhs\Tests\Unit\ViewHelpers\AbstractViewHelperTestCase;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\LanguageAspect;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Configuration\ConfigurationManagerInterface;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3Fluid\Fluid\Core\ViewHelper\TagBuilder;

/**
 * Class LanguageMenuViewHelperTest
 */
class LanguageMenuViewHelperTest extends AbstractViewHelperTestCase
{
    public function testRendersSiteLanguagesAndMarksTheCurrentLanguage(): void
    {
        $site = new Site('example', 42, [
            'base' => 'https://example.test/',
            'languages' => [
                ['languageId' => 0, 'locale' => 'en_US.UTF-8', 'base' => '/', 'navigationTitle' => 'English'],
                ['languageId' => 1, 'locale' => 'da_DK.UTF-8', 'base' => '/da/', 'navigationTitle' => 'Dansk'],
            ],
        ]);
        $context = new Context();
        $context->setAspect('language', new LanguageAspect(1));
        GeneralUtility::setSingletonInstance(Context::class, $context);
        $contentObject = $this->createMock(ContentObjectRenderer::class);
        $contentObject->method('typoLink')->willReturnCallback(
            static fn (string $text, array $config): string => $config['additionalParams'] === '&L=1' ? '/da/' : '/'
        );
        $this->simulateRequestWithExtbaseParameters(contentObjectRenderer: $contentObject);

        $viewHelper = $this->createPartialMock(LanguageMenuViewHelper::class, [
            'getSite',
            'getSystemLanguageUids',
            'getLanguageFlag',
            'getLanguageFlagByIdentifier',
        ]);
        $viewHelper->method('getSite')->willReturn($site);
        $viewHelper->method('getSystemLanguageUids')->willReturn([1]);
        $viewHelper->method('getLanguageFlag')->willReturn('');
        $viewHelper->method('getLanguageFlagByIdentifier')->willReturn('');
        $viewHelper->injectConfigurationManager($this->createMock(ConfigurationManagerInterface::class));
        $viewHelper->setRenderingContext($this->renderingContext);
        $viewHelper->setRenderChildrenClosure(static fn (): string => '');
        $viewHelper->setTagBuilder(new TagBuilder('ul'));
        $viewHelper->setArguments($this->buildViewHelperArguments($viewHelper, ['pageUid' => 42, 'layout' => 'name']));

        $menu = $viewHelper->render();
        self::assertStringContainsString('<a href="/">English</a>', $menu);
        self::assertMatchesRegularExpression('/class="current[^"]*"[^>]*><a href="\/da\/">Dansk<\/a>/', $menu);
    }
}

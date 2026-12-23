<?php
namespace FluidTYPO3\Vhs\ViewHelpers\Page\Header;

/*
 * This file is part of the FluidTYPO3/Vhs project under GPLv2 or later.
 *
 * For the full copyright and license information, please read the
 * LICENSE.md file that was distributed with this source code.
 */

use FluidTYPO3\Vhs\Traits\PageRendererTrait;
use FluidTYPO3\Vhs\Traits\TagViewHelperCompatibility;
use FluidTYPO3\Vhs\Utility\ContextUtility;
use FluidTYPO3\Vhs\Utility\RequestResolver;
use FluidTYPO3\Vhs\Utility\VersionUtility;
use GuzzleHttp\Psr7\UriResolver;
use TYPO3\CMS\Core\Http\Uri;
use TYPO3\CMS\Core\TypoScript\FrontendTypoScript;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractTagBasedViewHelper;

/**
 * Returns the current canonical url in a link tag.
 */
class CanonicalViewHelper extends AbstractTagBasedViewHelper
{
    use PageRendererTrait;
    use TagViewHelperCompatibility;

    /**
     * @var string
     */
    protected $tagName = 'link';

    public function initializeArguments(): void
    {
        parent::initializeArguments();
        $this->registerUniversalTagAttributes();
        $this->registerArgument('pageUid', 'integer', 'The page uid to check', false, 0);
        $this->registerArgument(
            'queryStringMethod',
            'string',
            'From which place to add parameters. Values: "GET", "POST" and "GET,POST". See ' .
            'https://docs.typo3.org/typo3cms/TyposcriptReference/Functions/Typolink/Index.html, addQueryString.method',
            false,
            'GET'
        );
        $this->registerArgument(
            'normalWhenNoLanguage',
            'boolean',
            'DEPRECATED: Visibility is now handled by core\'s typolink function.'
        );
    }

    public function render(): string
    {
        if (ContextUtility::isBackend()) {
            return '';
        }

        /** @var int $pageUid */
        $pageUid = $this->arguments['pageUid'];
        $pageUid = (int) $pageUid;
        if (0 === $pageUid) {
            $pageUid = RequestResolver::getPageUid();
        }

        /** @var string $queryStringMethod */
        $queryStringMethod = $this->arguments['queryStringMethod'];
        if (!in_array($queryStringMethod, ['GET', 'POST', 'GET,POST'], true)) {
            throw new \InvalidArgumentException(
                'The parameter "queryStringMethods" must be one of "GET", "POST" or "GET,POST".',
                1475337546
            );
        }

        $request = RequestResolver::resolveRequestFromRenderingContext($this->renderingContext);
        $contentObject = $request->getAttribute('currentContentObject');
        if (!$contentObject instanceof ContentObjectRenderer) {
            /** @var ContentObjectRenderer $contentObject */
            $contentObject = GeneralUtility::makeInstance(ContentObjectRenderer::class);
            $contentObject->setRequest($request);
        }

        $uri = $contentObject->typoLink_URL([
            'parameter' => $pageUid,
            'forceAbsoluteUrl' => true,
            'addQueryString' => true,
            'addQueryString.' => ['exclude' => 'id'],
        ]);

        if (empty($uri)) {
            return '';
        }

        $uri = (string) UriResolver::resolve($request->getUri(), new Uri($uri));

        $this->tag->addAttribute('rel', 'canonical');
        $this->tag->addAttribute('href', $uri, false);

        $renderedTag = $this->tag->render();

        if (VersionUtility::isCoreAtLeast13()) {
            /** @var FrontendTypoScript|null $typoScript */
            $typoScript = $request->getAttribute('frontend.typoscript');
            $config = $typoScript?->getConfigArray() ?? [];
        } else {
            /** @var array $config */
            $config = RequestResolver::getTypoScriptFrontendController()?->config['config'] ?? [];
        }

        if (!empty($config['disableAllHeaderCode'])) {
            return $renderedTag;
        }

        static::getPageRenderer()->addHeaderData($renderedTag);
        return '';
    }
}

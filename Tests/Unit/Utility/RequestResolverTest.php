<?php
namespace FluidTYPO3\Vhs\Tests\Unit\Utility;

/*
 * This file is part of the FluidTYPO3/Vhs project under GPLv2 or later.
 *
 * For the full copyright and license information, please read the
 * LICENSE.md file that was distributed with this source code.
 */

use FluidTYPO3\Vhs\Tests\Unit\AbstractTestCase;
use FluidTYPO3\Vhs\Utility\RequestResolver;
use FluidTYPO3\Vhs\Utility\VersionUtility;
use TYPO3\CMS\Frontend\ContentObject\LoadRegisterContentObject;
use TYPO3\CMS\Frontend\ContentObject\RegisterStack;
use TYPO3\CMS\Frontend\ContentObject\RestoreRegisterContentObject;

class RequestResolverTest extends AbstractTestCase
{
    public function testRegisterValuesFollowTheTypoScriptStack(): void
    {
        if (!VersionUtility::isCoreAtLeast14()) {
            self::markTestSkipped('The request register stack was introduced in TYPO3 v14.');
        }

        $stack = new RegisterStack();
        $request = $GLOBALS['TYPO3_REQUEST']->withAttribute('frontend.register.stack', $stack);
        $GLOBALS['TYPO3_REQUEST'] = $request;
        RequestResolver::setRegisterValue('label', 'outer');

        $load = new LoadRegisterContentObject();
        $load->setRequest($request);
        $load->render(['label' => 'inner']);
        self::assertSame('inner', RequestResolver::getRegisterValue('label'));

        RequestResolver::setRegisterValue('label', false);
        self::assertFalse($stack->current()->get('label'));

        $restore = new RestoreRegisterContentObject();
        $restore->setRequest($request);
        $restore->render();
        self::assertSame('outer', RequestResolver::getRegisterValue('label'));
        self::assertNull(RequestResolver::getRegisterValue('missing'));
    }
}

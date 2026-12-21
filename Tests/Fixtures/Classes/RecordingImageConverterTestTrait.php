<?php
namespace FluidTYPO3\Vhs\Tests\Fixtures\Classes;

/*
 * This file is part of the FluidTYPO3/Vhs project under GPLv2 or later.
 *
 * For the full copyright and license information, please read the
 * LICENSE.md file that was distributed with this source code.
 */

use TYPO3\CMS\Core\Core\ApplicationContext;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Utility\GeneralUtility;

trait RecordingImageConverterTestTrait
{
    private ?string $conversionDirectory = null;

    private function setUpRecordingConverter(): string
    {
        if (PHP_OS_FAMILY === 'Windows') {
            self::markTestSkipped('The recording converter requires a POSIX shell.');
        }

        $directory = sys_get_temp_dir() . '/vhs images ' . bin2hex(random_bytes(8));
        mkdir($directory, 0700);
        $this->conversionDirectory = $directory;
        $converter = $directory . '/convert';
        file_put_contents($converter, <<<'SH'
#!/bin/sh
printf '%s\0' "$@" > "$0.args"
SH
        );
        chmod($converter, 0700);

        Environment::initialize(
            new ApplicationContext('Testing'),
            true,
            false,
            $directory,
            $directory,
            $directory,
            $directory,
            $directory . '/index.php',
            'linux'
        );
        $GLOBALS['TYPO3_CONF_VARS']['GFX'] = [
            'processor' => 'ImageMagick',
            'processor_path' => $directory . '/',
            'processor_colorspace' => 'RGB',
            'processor_stripColorProfileByDefault' => false,
            'processor_interlace' => '',
        ];

        return $directory;
    }

    protected function tearDown(): void
    {
        if ($this->conversionDirectory !== null) {
            GeneralUtility::rmdir($this->conversionDirectory, true);
        }
        parent::tearDown();
    }

    private function assertConverterArguments(array $expected): void
    {
        $record = $this->conversionDirectory . '/convert.args';
        self::assertFileExists($record);
        $arguments = explode("\0", substr(file_get_contents($record), 0, -1));
        self::assertSame($expected, array_slice($arguments, -count($expected)));
    }
}

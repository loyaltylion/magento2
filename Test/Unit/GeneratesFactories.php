<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Test\Unit;

use Magento\Framework\Code\Generator\Io;
use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\TestFramework\Unit\Autoloader\FactoryGenerator;
use Magento\Framework\TestFramework\Unit\Autoloader\GeneratedClassesAutoloader;

/**
 * Generates a factory a test mocks. Magento does so in a store, and nothing does where the tests run without one,
 * as in CI.
 */
trait GeneratesFactories
{
    private static function generateFactory(string $factory): void
    {
        if (!class_exists($factory)) {
            $directory = sys_get_temp_dir() . '/loyaltylion-generated-' . getmypid();
            (new GeneratedClassesAutoloader([new FactoryGenerator()], new Io(new File(), $directory)))->load($factory);
        }
    }
}

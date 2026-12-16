<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Test\Unit\Model;

use Loyaltylion\Core\Model\Config;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use PHPUnit\Framework\TestCase;

class ConfigTest extends TestCase
{
    public function testAWebsitesSettingsKnowWhichWebsiteTheyAreFor(): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('isSetFlag')->willReturn(false);
        $config = new Config($scopeConfig, $this->createMock(EncryptorInterface::class));

        $this->assertSame(2, $config->forWebsite('2')->websiteId);
        $this->assertNull($config->forWebsite()->websiteId);
    }
}

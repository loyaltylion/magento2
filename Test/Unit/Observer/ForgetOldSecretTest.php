<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Test\Unit\Observer;

use Loyaltylion\Core\Model\Config;
use Loyaltylion\Core\Model\Connection;
use Loyaltylion\Core\Model\OldSecret;
use Loyaltylion\Core\Observer\ForgetOldSecret;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Store\Api\Data\WebsiteInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

class ForgetOldSecretTest extends TestCase
{
    public function testTheSecretOfAWebsiteNamedByItsCodeIsForgottenOnceItsSettingsAreComplete(): void
    {
        $website = $this->createMock(WebsiteInterface::class);
        $website->method('getId')->willReturn(3);
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getWebsite')->with('base')->willReturn($website);
        $config = $this->createMock(Config::class);
        $config->method('forWebsite')->with(3)->willReturn(new Connection(
            15,
            'token',
            'pat_key',
            'sdk-secret',
            'api.example.com',
            'sdk.example.com',
            'sdk-static.example.com',
            'platform.example.com',
            false,
            true,
            true
        ));
        $oldSecret = $this->createMock(OldSecret::class);

        $oldSecret->expects($this->once())->method('forget')->with(3);

        (new ForgetOldSecret($config, $oldSecret, $storeManager))->execute(
            new Observer(['event' => new Event(['website' => 'base'])])
        );
    }
}

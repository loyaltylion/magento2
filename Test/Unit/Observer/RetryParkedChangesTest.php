<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Test\Unit\Observer;

use Loyaltylion\Core\Model\Outbox\Outbox;
use Loyaltylion\Core\Observer\RetryParkedChanges;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Store\Api\Data\WebsiteInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

class RetryParkedChangesTest extends TestCase
{
    public function testSavingAWebsitesSettingsQueuesAgainItsChangesRefusedForAnythingButThemselves(): void
    {
        $website = $this->createMock(WebsiteInterface::class);
        $website->method('getId')->willReturn(3);
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getWebsite')->with('base')->willReturn($website);
        $outbox = $this->createMock(Outbox::class);

        $outbox->expects($this->once())->method('retryParked')->with(3, false);

        (new RetryParkedChanges($outbox, $storeManager))->execute(
            new Observer(['event' => new Event(['website' => 'base'])])
        );
    }
}

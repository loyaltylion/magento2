<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Test\Unit\Model\Admin;

use Loyaltylion\Core\Model\Admin\UnsentChangesNotice;
use Loyaltylion\Core\Model\Outbox\Outbox;
use Magento\Framework\AuthorizationInterface;
use Magento\Store\Api\Data\WebsiteInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class UnsentChangesNoticeTest extends TestCase
{
    /** @var Outbox&MockObject */
    private $outbox;

    private UnsentChangesNotice $notice;

    protected function setUp(): void
    {
        $websites = [];
        foreach ([1 => 'Main Website', 2 => 'Wholesale'] as $id => $name) {
            $website = $this->createMock(WebsiteInterface::class);
            $website->method('getId')->willReturn($id);
            $website->method('getName')->willReturn($name);
            $websites[] = $website;
        }
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getWebsites')->willReturn($websites);
        $authorization = $this->createMock(AuthorizationInterface::class);
        $authorization->method('isAllowed')->willReturn(true);
        $this->outbox = $this->createMock(Outbox::class);

        $this->notice = new UnsentChangesNotice($this->outbox, $storeManager, $authorization);
    }

    public function testNothingIsShownWhileEveryChangeIsOnItsWay(): void
    {
        $this->outbox->method('isRefused')->willReturn(false);
        $this->outbox->method('countParked')->willReturn(0);

        $this->assertFalse($this->notice->isDisplayed());
    }

    public function testItNamesTheRefusedWebsiteAndCountsWhatWaitsAndWhatWasTurnedDown(): void
    {
        $this->outbox->method('isRefused')->willReturnCallback(static fn (int $websiteId) => $websiteId === 2);
        $this->outbox->method('countParked')->willReturn(4);
        $this->outbox->method('countWaiting')->with([2])->willReturn(37);

        $this->assertTrue($this->notice->isDisplayed());
        $text = (string) $this->notice->getText();
        $this->assertStringContainsString('for Wholesale,', $text);
        $this->assertStringNotContainsString('Main Website', $text);
        $this->assertStringContainsString('37', $text);
        $this->assertStringContainsString('4 of the changes', $text);
    }
}

<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Test\Unit\Model\Admin;

use Loyaltylion\Core\Model\Admin\CronNotice;
use Loyaltylion\Core\Model\Outbox\Outbox;
use Loyaltylion\Core\Model\Outbox\SendJob;
use Magento\Framework\AuthorizationInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CronNoticeTest extends TestCase
{
    /** @var Outbox&MockObject */
    private $outbox;

    /** @var SendJob&MockObject */
    private $sendJob;

    private CronNotice $notice;

    protected function setUp(): void
    {
        $this->outbox = $this->createMock(Outbox::class);
        $this->sendJob = $this->createMock(SendJob::class);
        $authorization = $this->createMock(AuthorizationInterface::class);
        $authorization->method('isAllowed')->willReturn(true);

        $this->notice = new CronNotice($this->outbox, $this->sendJob, $authorization);
    }

    public function testItAsksForTheCronGroupWhileCronLeavesOutTheJobThatSendsWhatWaits(): void
    {
        $this->outbox->method('oldestDueAt')->willReturn('2026-12-11 20:47:38');
        $this->sendJob->method('isLeftOut')->with('2026-12-11 20:47:38')->willReturn(true);

        $this->assertTrue($this->notice->isDisplayed());
        $this->assertStringContainsString('cron:run --group=loyaltylion', (string) $this->notice->getText());
    }

    public function testNothingIsShownWhileTheJobRuns(): void
    {
        $this->outbox->method('oldestDueAt')->willReturn('2026-12-11 20:47:38');
        $this->sendJob->method('isLeftOut')->willReturn(false);

        $this->assertFalse($this->notice->isDisplayed());
    }

    public function testNothingIsShownWhileNothingWaitsToBeSent(): void
    {
        $this->outbox->method('oldestDueAt')->willReturn(null);
        $this->sendJob->expects($this->never())->method('isLeftOut');

        $this->assertFalse($this->notice->isDisplayed());
    }
}

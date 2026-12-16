<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Test\Unit\Model\Outbox;

use Loyaltylion\Core\Model\Outbox\SendJob;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class SendJobTest extends TestCase
{
    /** @var AdapterInterface&MockObject */
    private $db;

    /** @var array<int, array<int, array{0: string, 1: mixed}>> each select's where clauses */
    private array $selects = [];

    private SendJob $sendJob;

    protected function setUp(): void
    {
        $this->db = $this->createMock(AdapterInterface::class);
        $this->db->method('select')->willReturnCallback(function () {
            $index = count($this->selects);
            $this->selects[$index] = [];
            $select = $this->createMock(Select::class);
            $select->method('from')->willReturnSelf();
            $select->method('limit')->willReturnSelf();
            $select->method('where')->willReturnCallback(function ($condition, $value = null) use ($select, $index) {
                $this->selects[$index][] = [$condition, $value];

                return $select;
            });

            return $select;
        });
        $resource = $this->createMock(ResourceConnection::class);
        $resource->method('getConnection')->willReturn($this->db);
        $resource->method('getTableName')->willReturnArgument(0);
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturnCallback(
            static fn (string $path) => $path === 'system/cron/loyaltylion/schedule_lifetime' ? '2' : null
        );

        $this->sendJob = new SendJob($resource, $scopeConfig);
    }

    public function testTheJobIsNotLeftOutWhenItRanAfterTheRowBecameReady(): void
    {
        $this->db->method('fetchOne')->willReturn('1');

        $this->assertFalse($this->sendJob->isLeftOut('2026-12-11 20:47:38'));
        $this->assertContains(['executed_at >= ?', '2026-12-11 20:47:38'], $this->selects[0]);
    }

    public function testTheJobIsLeftOutWhenOtherJobsRanLaterThanItCouldHaveStarted(): void
    {
        $this->db->method('fetchOne')->willReturnOnConsecutiveCalls(false, '1');

        $this->assertTrue($this->sendJob->isLeftOut('2026-12-11 20:47:38'));
        // Due each minute, and Magento starts a run up to the group's schedule_lifetime late.
        $this->assertContains(
            ['executed_at >= DATE_ADD(?, INTERVAL 3 MINUTE)', '2026-12-11 20:47:38'],
            $this->selects[1]
        );
    }

    public function testTheJobIsNotLeftOutWhileCronRunsNothingAtAll(): void
    {
        $this->db->method('fetchOne')->willReturn(false);

        $this->assertFalse($this->sendJob->isLeftOut('2026-12-11 20:47:38'));
    }
}

<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Test\Unit\Setup;

use Loyaltylion\Core\Model\Heartbeat;
use Loyaltylion\Core\Model\Outbox\CustomerChanges;
use Loyaltylion\Core\Model\Outbox\Outbox;
use Loyaltylion\Core\Setup\RecurringData;
use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class RecurringDataTest extends TestCase
{
    public function testAnUpgradeQueuesAgainEveryParkedChange(): void
    {
        $outbox = $this->createMock(Outbox::class);

        $outbox->expects($this->once())->method('retryParked')->with(null, true);

        $this->upgrade($outbox, $this->createMock(CustomerChanges::class));
    }

    public function testAnUpgradeSetsUpTheTriggersThatNoteCustomerChanges(): void
    {
        $customerChanges = $this->createMock(CustomerChanges::class);

        $customerChanges->expects($this->once())->method('subscribe');

        $this->upgrade($this->createMock(Outbox::class), $customerChanges);
    }

    private function upgrade(Outbox $outbox, CustomerChanges $customerChanges): void
    {
        (new RecurringData(
            $this->createMock(Heartbeat::class),
            $outbox,
            $customerChanges,
            $this->createMock(LoggerInterface::class)
        ))->install(
            $this->createMock(ModuleDataSetupInterface::class),
            $this->createMock(ModuleContextInterface::class)
        );
    }
}

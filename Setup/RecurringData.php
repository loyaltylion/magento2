<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Setup;

use Loyaltylion\Core\Model\Heartbeat;
use Loyaltylion\Core\Model\Outbox\CustomerChanges;
use Loyaltylion\Core\Model\Outbox\Outbox;
use Magento\Framework\Setup\InstallDataInterface;
use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Psr\Log\LoggerInterface;

/**
 * Runs at the end of every setup:upgrade. It sets up the triggers that note
 * changes to customers, or puts them back if a step of the upgrade or
 * anything else removed them. It queues again every parked change,
 * since a new version of the module may send an order or customer differently
 * or put right what it was refused for. It then reports in to LoyaltyLion, so a
 * store that has just installed or updated the module is offered what the new
 * version can do straight away rather than after the next hourly report.
 */
class RecurringData implements InstallDataInterface
{
    public function __construct(
        private readonly Heartbeat $heartbeat,
        private readonly Outbox $outbox,
        private readonly CustomerChanges $customerChanges,
        private readonly LoggerInterface $logger
    ) {
    }

    public function install(ModuleDataSetupInterface $setup, ModuleContextInterface $context): void
    {
        $this->customerChanges->subscribe();
        $this->outbox->retryParked();

        try {
            $this->heartbeat->send();
        } catch (\Throwable $e) {
            // The hourly report follows, and an upgrade must not fail because LoyaltyLion could not be reached.
            $this->logger->warning('[LoyaltyLion] The module could not report in after the upgrade: ' . $e->getMessage());
        }
    }
}

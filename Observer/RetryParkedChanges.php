<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Observer;

use Loyaltylion\Core\Model\Outbox\Outbox;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Queues again a website's parked changes once an admin saves its LoyaltyLion
 * settings, in case they put right what the changes were refused for. Changes
 * LoyaltyLion refused for their own order or customer stay parked, since new
 * settings send the same order or customer.
 */
class RetryParkedChanges implements ObserverInterface
{
    public function __construct(
        private readonly Outbox $outbox,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    public function execute(Observer $observer): void
    {
        // Magento passes the scope as it was asked for, which can be the
        // website's id or its code.
        $website = (string) $observer->getEvent()->getData('website');
        if ($website === '') {
            return;
        }

        $this->outbox->retryParked((int) $this->storeManager->getWebsite($website)->getId(), verdictsToo: false);
    }
}

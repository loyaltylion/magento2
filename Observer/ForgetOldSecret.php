<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Observer;

use Loyaltylion\Core\Model\Config;
use Loyaltylion\Core\Model\OldSecret;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Removes module 1.x's site secret once an admin has saved a website's new
 * connection settings in full.
 */
class ForgetOldSecret implements ObserverInterface
{
    public function __construct(
        private readonly Config $config,
        private readonly OldSecret $oldSecret,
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
        $websiteId = (int) $this->storeManager->getWebsite($website)->getId();

        $connection = $this->config->forWebsite($websiteId);
        if ($connection->sendsChanges() && $connection->hasSdkToken) {
            $this->oldSecret->forget($websiteId);
        }
    }
}

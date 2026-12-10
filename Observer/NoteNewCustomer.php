<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Notes on a customer being saved whether the save creates them. Magento
 * clears the model's own answer once the row is written, before
 * `customer_save_after` runs.
 */
class NoteNewCustomer implements ObserverInterface
{
    public const CREATED_BY_THIS_SAVE = 'loyaltylion_created_by_this_save';

    public function execute(Observer $observer): void
    {
        $customer = $observer->getEvent()->getCustomer();
        $customer->setData(self::CREATED_BY_THIS_SAVE, $customer->isObjectNew());
    }
}

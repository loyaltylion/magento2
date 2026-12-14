<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Plugin;

use Loyaltylion\Core\Model\Outbox\CustomerChanges;
use Magento\Framework\Mview\View\CollectionInterface;
use Magento\Framework\Mview\ViewInterface;

/**
 * Keeps the module's customer changes view in the list Magento rebuilds a
 * table's triggers from. That list is built so that it can leave out a view no
 * indexer uses, depending on how many views come before it in the store's
 * module order. A trigger on `customer_entity` rebuilt without the view, as
 * switching the customer grid's indexer mode does, would stop noting customer
 * changes for LoyaltyLion until the next setup:upgrade.
 */
class KeepCustomerChangesView
{
    public function __construct(private readonly CustomerChanges $customerChanges)
    {
    }

    /**
     * @param ViewInterface[] $views
     * @param string $mode
     * @return ViewInterface[]
     */
    public function afterGetViewsByStateMode(CollectionInterface $subject, array $views, $mode): array
    {
        foreach ($views as $view) {
            if ($view->getId() === CustomerChanges::VIEW_ID) {
                return $views;
            }
        }

        try {
            $view = $this->customerChanges->view();
        } catch (\InvalidArgumentException $e) {
            return $views;
        }
        if ($view->getState()->getMode() === $mode) {
            $views[] = $view;
        }

        return $views;
    }
}

<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Observer;

use Loyaltylion\Core\Model\Rule\Condition\Tier;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Offers the LoyaltyLion tier condition in the cart price rule editor.
 */
class AddTierRuleCondition implements ObserverInterface
{
    public function execute(Observer $observer): void
    {
        $additional = $observer->getEvent()->getData('additional');
        $conditions = (array) $additional->getConditions();
        $conditions[] = [
            'label' => __('LoyaltyLion'),
            'value' => [
                [
                    'value' => Tier::class . '|' . Tier::ATTRIBUTE,
                    'label' => __('LoyaltyLion tier ID'),
                ],
            ],
        ];
        $additional->setConditions($conditions);
    }
}

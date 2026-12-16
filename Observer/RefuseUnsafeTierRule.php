<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Observer;

use Loyaltylion\Core\Model\Tier\RuleShape;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\AbstractModel;

/**
 * Refuses to save a cart price rule that would be switched on with the LoyaltyLion tier condition in any shape but
 * the one `RuleShape` checks. The admin's Save, the REST API and code that saves the rule model all reach
 * Magento's `salesrule_rule_save_before`, after the rule's conditions are serialized for storage.
 *
 * A save that leaves the rule switched off goes through, and so does one that changes nothing the shape depends
 * on: Magento saves every rule an order used to count its uses, and switches off rules whose product attribute
 * is deleted, and neither may fail over a shape that is already stored.
 */
class RefuseUnsafeTierRule implements ObserverInterface
{
    public function __construct(private readonly RuleShape $shape)
    {
    }

    public function execute(Observer $observer): void
    {
        $rule = $observer->getEvent()->getData('rule');
        if (!$rule instanceof AbstractModel || !$rule->getData('is_active')) {
            return;
        }

        $problem = $this->shape->problem(
            $rule->getData('conditions_serialized'),
            $rule->getData('actions_serialized')
        );
        if ($problem !== null && !$this->keepsStoredShape($rule)) {
            throw new LocalizedException($problem);
        }
    }

    private function keepsStoredShape(AbstractModel $rule): bool
    {
        if ($rule->getOrigData('rule_id') === null || !$rule->getOrigData('is_active')) {
            return false;
        }

        foreach (['conditions_serialized', 'actions_serialized'] as $field) {
            if (!$this->same((string) $rule->getData($field), (string) $rule->getOrigData($field))) {
                return false;
            }
        }

        return true;
    }

    // Compares the decoded conditions rather than their text, so a value written back as 1 instead of "1" still
    // counts as unchanged.
    private function same(string $saved, string $stored): bool
    {
        $savedConditions = json_decode($saved, true);
        $storedConditions = json_decode($stored, true);
        if ($savedConditions === null || $storedConditions === null) {
            return $saved === $stored;
        }

        return $savedConditions == $storedConditions;
    }
}

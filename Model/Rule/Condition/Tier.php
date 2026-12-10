<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Model\Rule\Condition;

use Loyaltylion\Core\Model\Tier\Entitlements;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\Escaper;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Module\ModuleListInterface;
use Magento\Quote\Model\Quote;
use Magento\Rule\Model\Condition\AbstractCondition;
use Magento\Rule\Model\Condition\Context;

/**
 * Cart price rule condition that holds when the cart's customer has a LoyaltyLion tier entitlement on the cart's
 * website for one of the tiers it lists. It says no to anything it can't prove: a guest, no entitlement, a module
 * Magento doesn't have enabled, or any error.
 *
 * It is safe only in the rule shape `RuleShape` checks, beside a condition that is never true, because Magento
 * drops a condition whose class is gone and applies the rest of the rule.
 */
class Tier extends AbstractCondition
{
    public const ATTRIBUTE = 'loyaltylion_tier_id';
    public const IS_ONE_OF = '()';
    private const MODULE = 'Loyaltylion_Core';

    // Takes nothing beyond what every condition takes, so that building it can't fail. Its other dependencies are
    // resolved inside validate()'s try block, where one that can't be built, as with stale compiled code, is a "no"
    // rather than a cart that can't be shown.
    public function __construct(Context $context, array $data = [])
    {
        parent::__construct($context, $data);
        $this->setType(self::class);
        $this->setAttribute(self::ATTRIBUTE);
        $this->setOperator(self::IS_ONE_OF);
    }

    public function loadAttributeOptions()
    {
        $this->setAttributeOption([self::ATTRIBUTE => __('LoyaltyLion tier ID')]);
        return $this;
    }

    public function loadOperatorOptions()
    {
        $this->setOperatorOption([self::IS_ONE_OF => __('is one of')]);
        $this->setOperatorByInputType(['string' => [self::IS_ONE_OF]]);
        return $this;
    }

    public function getInputType()
    {
        return 'string';
    }

    public function getValueElementType()
    {
        return 'text';
    }

    public function getAttributeElement()
    {
        $element = parent::getAttributeElement();
        $element->setShowAsText(true);
        return $element;
    }

    public function asHtml()
    {
        $note = __(
            'Keep "Subtotal less than 0" as the only other line in this group. It switches the discount off for everyone if the LoyaltyLion module stops running.'
        );

        return parent::asHtml()
            . '<div class="loyaltylion-tier-note"><small>'
            . ObjectManager::getInstance()->get(Escaper::class)->escapeHtml((string) $note)
            . '</small></div>';
    }

    /**
     * Compares the ids as exact text. Magento's own "is one of" compares numbers loosely and text without regard
     * to case.
     *
     * @param AbstractModel $model the quote's address, or the quote
     * @return bool
     */
    public function validate(AbstractModel $model)
    {
        try {
            return $this->entitled($model);
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function entitled(AbstractModel $model): bool
    {
        if ($this->getOperator() !== self::IS_ONE_OF) {
            return false;
        }
        $tierIds = array_filter(
            array_map('trim', explode(',', (string) $this->getValue())),
            static fn (string $tierId) => $tierId !== ''
        );
        if (!$tierIds) {
            return false;
        }

        $quote = $model instanceof Quote ? $model : $model->getQuote();
        if (!$quote instanceof Quote || (int) $quote->getCustomerId() < 1) {
            return false;
        }

        $objectManager = ObjectManager::getInstance();
        // A disabled module's classes still load, so Magento still builds this condition. The list is read from
        // app/etc/config.php, not from a cache that may still hold the module after it was disabled.
        if (!$objectManager->get(ModuleListInterface::class)->has(self::MODULE)) {
            return false;
        }

        $tierId = $objectManager->get(Entitlements::class)->tierOf(
            (int) $quote->getCustomerId(),
            (int) $quote->getStore()->getWebsiteId()
        );

        return $tierId !== null && in_array($tierId, $tierIds, true);
    }
}

<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Model\Tier;

use Loyaltylion\Core\Model\Rule\Condition\Tier;
use Magento\Framework\Phrase;
use Magento\SalesRule\Model\Rule\Condition\Address;
use Magento\SalesRule\Model\Rule\Condition\Combine;

/**
 * Whether a cart price rule carries the LoyaltyLion tier condition in the one shape that gives no discount when
 * Magento can't load the condition's class:
 *
 *     If ALL of these conditions are TRUE:
 *         ...any conditions of the merchant's own...
 *         If ANY of these conditions are TRUE:
 *             LoyaltyLion tier ID is one of 12, 15
 *             Subtotal less than 0
 *
 * Magento drops a condition it can't load and keeps its siblings. Without the tier condition the inner group holds
 * only a condition that is never true, so the rule matches nobody. A native condition in the same group as the tier
 * condition without the never-true one would stay, and the rule would discount everyone it matches.
 */
class RuleShape
{
    /**
     * Why the rule's tier condition is not in the safe shape, or null when it is or the rule has none.
     *
     * @param string|null $conditions the rule's conditions as Magento stores them
     * @param string|null $actions the rule's conditions on items as Magento stores them
     */
    public function problem(?string $conditions, ?string $actions): ?Phrase
    {
        if ($this->mentionsTier((string) $actions)) {
            return __(
                'The LoyaltyLion tier condition can\'t decide which items get the discount. Use it in the rule\'s conditions only.'
            );
        }
        if (!$this->mentionsTier((string) $conditions)) {
            return null;
        }

        $root = json_decode((string) $conditions, true);
        if (is_array($root) && $this->isSafe($root)) {
            return null;
        }

        return __(
            'Put the LoyaltyLion tier condition in its own "If ANY of these conditions are TRUE" group, with only "Subtotal less than 0" beside it and your other conditions outside the group. That line switches the discount off for everyone if the LoyaltyLion module stops running.'
        );
    }

    private function mentionsTier(string $serialized): bool
    {
        // Stored as JSON, so its backslashes are doubled. Class names are not case-sensitive in PHP.
        return stripos(str_replace('\\\\', '\\', $serialized), ltrim(Tier::class, '\\')) !== false;
    }

    private function isSafe(array $root): bool
    {
        if (!$this->isGroup($root, 'all')) {
            return false;
        }

        $guarded = 0;
        foreach ($root['conditions'] ?? [] as $condition) {
            if (!is_array($condition)) {
                return false;
            }
            if ($this->isGuardedTier($condition)) {
                $guarded++;
            } elseif ($this->holdsTier($condition)) {
                return false;
            }
        }

        return $guarded === 1;
    }

    private function isGuardedTier(array $group): bool
    {
        if (!$this->isGroup($group, 'any')) {
            return false;
        }
        $children = array_values($group['conditions'] ?? []);
        if (count($children) !== 2 || !is_array($children[0]) || !is_array($children[1])) {
            return false;
        }

        return ($this->isTier($children[0]) && $this->isNeverTrue($children[1]))
            || ($this->isNeverTrue($children[0]) && $this->isTier($children[1]));
    }

    /**
     * A group whose children must all be true, or any of them, as opposed to all or any of them false.
     */
    private function isGroup(array $condition, string $aggregator): bool
    {
        return $this->isType($condition, Combine::class)
            && ($condition['aggregator'] ?? null) === $aggregator
            && (string) ($condition['value'] ?? '') === '1';
    }

    private function isTier(array $condition): bool
    {
        return $this->isType($condition, Tier::class) && empty($condition['conditions']);
    }

    private function isNeverTrue(array $condition): bool
    {
        return $this->isType($condition, Address::class)
            && ($condition['attribute'] ?? null) === 'base_subtotal'
            && ($condition['operator'] ?? null) === '<'
            && is_numeric($condition['value'] ?? null)
            && (float) $condition['value'] <= 0;
    }

    private function holdsTier(array $condition): bool
    {
        if ($this->isType($condition, Tier::class)) {
            return true;
        }
        foreach ($condition['conditions'] ?? [] as $child) {
            if (!is_array($child) || $this->holdsTier($child)) {
                return true;
            }
        }

        return false;
    }

    private function isType(array $condition, string $class): bool
    {
        return is_string($condition['type'] ?? null)
            && strcasecmp(ltrim($condition['type'], '\\'), $class) === 0;
    }
}

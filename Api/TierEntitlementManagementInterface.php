<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Api;

/**
 * Lets LoyaltyLion say which tier each member's discount follows on a website. A LoyaltyLion tier condition in a
 * cart price rule holds only for a member whose entitlement names one of its tiers.
 */
interface TierEntitlementManagementInterface
{
    /**
     * Give members their tier on the website, or take it away with a null tier id. An entitlement stays until
     * LoyaltyLion writes or removes it. A customer id the store doesn't have is reported, not refused.
     *
     * @param int $websiteId
     * @param \Loyaltylion\Core\Api\Data\TierEntitlementInterface[] $entries
     * @return \Loyaltylion\Core\Api\Data\TierEntitlementOutcomeInterface[]
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @throws \Magento\Framework\Exception\InputException
     */
    public function write(int $websiteId, array $entries): array;
}

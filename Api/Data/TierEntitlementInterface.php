<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Api\Data;

/**
 * One member's tier in a write of tier entitlements.
 */
interface TierEntitlementInterface
{
    /**
     * The Magento customer id.
     *
     * @return int|null
     */
    public function getCustomerId(): ?int;

    /**
     * @param int $customerId
     * @return $this
     */
    public function setCustomerId(int $customerId): self;

    /**
     * The LoyaltyLion tier id the member's discount follows, or null to take their entitlement away.
     *
     * @return string|null
     */
    public function getTierId(): ?string;

    /**
     * @param string|null $tierId
     * @return $this
     */
    public function setTierId(?string $tierId): self;
}

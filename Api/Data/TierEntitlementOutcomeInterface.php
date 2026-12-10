<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Api\Data;

/**
 * What a write of tier entitlements did for one member.
 */
interface TierEntitlementOutcomeInterface
{
    /** The member's entitlement holds the tier sent */
    public const STATUS_WRITTEN = 'written';

    /** The member has no entitlement on the website now */
    public const STATUS_REMOVED = 'removed';

    /** The store has no customer with this id, so nothing was written for it */
    public const STATUS_UNKNOWN_CUSTOMER = 'unknown_customer';

    /**
     * @return int
     */
    public function getCustomerId(): int;

    /**
     * One of written, removed or unknown_customer.
     *
     * @return string
     */
    public function getStatus(): string;
}

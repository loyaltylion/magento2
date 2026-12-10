<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Model\Tier;

use Loyaltylion\Core\Api\Data\TierEntitlementOutcomeInterface;

class EntitlementOutcome implements TierEntitlementOutcomeInterface
{
    public function __construct(
        private readonly int $customerId,
        private readonly string $status
    ) {
    }

    public function getCustomerId(): int
    {
        return $this->customerId;
    }

    public function getStatus(): string
    {
        return $this->status;
    }
}

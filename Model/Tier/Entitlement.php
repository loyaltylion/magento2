<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Model\Tier;

use Loyaltylion\Core\Api\Data\TierEntitlementInterface;

class Entitlement implements TierEntitlementInterface
{
    private ?int $customerId = null;
    private ?string $tierId = null;

    public function getCustomerId(): ?int
    {
        return $this->customerId;
    }

    public function setCustomerId(int $customerId): self
    {
        $this->customerId = $customerId;
        return $this;
    }

    public function getTierId(): ?string
    {
        return $this->tierId;
    }

    public function setTierId(?string $tierId): self
    {
        $this->tierId = $tierId;
        return $this;
    }
}

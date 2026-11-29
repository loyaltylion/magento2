<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Model;

use Loyaltylion\Core\Api\Data\LoyaltyPageInterface;

class LoyaltyPage implements LoyaltyPageInterface
{
    public function __construct(
        private readonly bool $enabled,
        private readonly string $urlKey,
        private readonly string $url,
        private readonly string $status
    ) {
    }

    public function getEnabled(): bool
    {
        return $this->enabled;
    }

    public function getUrlKey(): string
    {
        return $this->urlKey;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function getStatus(): string
    {
        return $this->status;
    }
}

<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Cron;

use Loyaltylion\Core\Model\Outbox\CustomerChanges;

class QueueCustomerChanges
{
    public function __construct(private readonly CustomerChanges $customerChanges)
    {
    }

    public function execute(): void
    {
        $this->customerChanges->queue();
    }
}

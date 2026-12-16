<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Model\Outbox;

use Loyaltylion\Core\Model\Config;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Model\CustomerRegistry;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Mview\ActionInterface;
use Psr\Log\LoggerInterface;

/**
 * Queues the customers the triggers of CustomerChanges saw change, except one
 * whose current state LoyaltyLion already has, such as a customer an admin's
 * save queued and the outbox has sent since. The rows are bulk rows, so an
 * import's thousands of customers never hold up an order.
 */
class QueueChangedCustomers implements ActionInterface
{
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly CustomerRegistry $registry,
        private readonly CustomerState $customerState,
        private readonly SentCustomers $sentCustomers,
        private readonly Config $config,
        private readonly Queue $queue,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @param int[] $ids customer ids
     */
    public function execute($ids): void
    {
        foreach ($ids as $id) {
            // The repository keeps every customer it loads for the rest of the
            // process. A copy an earlier job loaded may be older than the
            // change, and an import can bring thousands of customers.
            $this->registry->remove($id);
            try {
                $customer = $this->customers->getById((int) $id);
                if (!$this->config->forWebsite($customer->getWebsiteId())->queuesChanges()) {
                    continue;
                }
                if ($this->sentCustomers->has((int) $id, $this->customerState->of($customer))) {
                    continue;
                }
                $this->queue->add(Outbox::CUSTOMER, $id, $customer->getWebsiteId(), bulk: true);
            } catch (NoSuchEntityException $e) {
                // Deleted since the change was noted, so there is nothing to send.
                continue;
            } catch (\Throwable $e) {
                // One customer the store can't read must not hold up the others.
                $this->logger->error(
                    sprintf('[LoyaltyLion] customer %d could not be queued: %s', $id, $e->getMessage())
                );
            } finally {
                $this->registry->remove($id);
            }
        }
    }
}

<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Plugin;

use Loyaltylion\Core\Model\Outbox\Outbox;
use Loyaltylion\Core\Model\Outbox\Queue;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Customer\Model\AccountConfirmation;

/**
 * Notes a shopper's own registration, which is what a "create an account" rule
 * rewards. It is declared for the storefront and GraphQL only: a customer an
 * admin, an import or another system creates has not signed up for anything.
 *
 * LoyaltyLion gives a new account the points its email address already earned
 * as a guest. Where the store asks new accounts to confirm their email, the
 * registration is therefore noted only once the shopper has confirmed, so
 * nobody collects another person's points by registering their address.
 */
class QueueRegistration
{
    public function __construct(
        private readonly Queue $queue,
        private readonly AccountConfirmation $confirmation
    ) {
    }

    /**
     * Every way of registering goes through this method, createAccount included.
     *
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterCreateAccountWithPasswordHash(
        AccountManagementInterface $subject,
        CustomerInterface $customer
    ): CustomerInterface {
        $awaitsConfirmation = $customer->getConfirmation() && $this->confirmation->isConfirmationRequired(
            $customer->getWebsiteId(),
            $customer->getId(),
            $customer->getEmail()
        );
        if (!$awaitsConfirmation) {
            $this->register($customer);
        }

        return $customer;
    }

    /**
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterActivate(AccountManagementInterface $subject, CustomerInterface $customer): CustomerInterface
    {
        $this->register($customer);

        return $customer;
    }

    /**
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterActivateById(
        AccountManagementInterface $subject,
        CustomerInterface $customer
    ): CustomerInterface {
        $this->register($customer);

        return $customer;
    }

    private function register(CustomerInterface $customer): void
    {
        $this->queue->add(Outbox::CUSTOMER_REGISTERED, $customer->getId(), $customer->getWebsiteId());
    }
}

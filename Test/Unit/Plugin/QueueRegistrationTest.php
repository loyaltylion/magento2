<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Test\Unit\Plugin;

use Loyaltylion\Core\Model\Outbox\Outbox;
use Loyaltylion\Core\Model\Outbox\Queue;
use Loyaltylion\Core\Plugin\QueueRegistration;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Customer\Model\AccountConfirmation;
use PHPUnit\Framework\TestCase;

class QueueRegistrationTest extends TestCase
{
    public function testARegistrationThatNeedsNoConfirmationIsQueued(): void
    {
        $queue = $this->createMock(Queue::class);

        $queue->expects($this->once())->method('add')->with(Outbox::CUSTOMER_REGISTERED, 7, 1);

        $this->plugin($queue, true)->afterCreateAccountWithPasswordHash($this->accounts(), $this->customer(null));
    }

    public function testARegistrationWaitingForItsEmailToBeConfirmedIsNotQueued(): void
    {
        $queue = $this->createMock(Queue::class);

        $queue->expects($this->never())->method('add');

        $this->plugin($queue, true)->afterCreateAccountWithPasswordHash($this->accounts(), $this->customer('key'));
    }

    public function testAnUnconfirmedRegistrationIsQueuedWhereTheStoreNoLongerAsksForConfirmation(): void
    {
        $queue = $this->createMock(Queue::class);

        $queue->expects($this->once())->method('add')->with(Outbox::CUSTOMER_REGISTERED, 7, 1);

        $this->plugin($queue, false)->afterCreateAccountWithPasswordHash($this->accounts(), $this->customer('key'));
    }

    public function testConfirmingAnAccountQueuesItsRegistration(): void
    {
        $queue = $this->createMock(Queue::class);

        $queue->expects($this->exactly(2))->method('add')->with(Outbox::CUSTOMER_REGISTERED, 7, 1);

        $plugin = $this->plugin($queue, true);
        $plugin->afterActivate($this->accounts(), $this->customer(null));
        $plugin->afterActivateById($this->accounts(), $this->customer(null));
    }

    private function plugin(Queue $queue, bool $storeAsksForConfirmation): QueueRegistration
    {
        $confirmation = $this->createMock(AccountConfirmation::class);
        $confirmation->method('isConfirmationRequired')->willReturn($storeAsksForConfirmation);

        return new QueueRegistration($queue, $confirmation);
    }

    private function accounts(): AccountManagementInterface
    {
        return $this->createMock(AccountManagementInterface::class);
    }

    private function customer(?string $confirmation): CustomerInterface
    {
        $customer = $this->createMock(CustomerInterface::class);
        $customer->method('getId')->willReturn(7);
        $customer->method('getWebsiteId')->willReturn(1);
        $customer->method('getEmail')->willReturn('shopper@example.com');
        $customer->method('getConfirmation')->willReturn($confirmation);

        return $customer;
    }
}

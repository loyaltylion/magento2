<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Test\Unit\Model\Outbox;

use Loyaltylion\Core\Model\Config;
use Loyaltylion\Core\Model\Connection;
use Loyaltylion\Core\Model\Outbox\CustomerState;
use Loyaltylion\Core\Model\Outbox\Outbox;
use Loyaltylion\Core\Model\Outbox\Queue;
use Loyaltylion\Core\Model\Outbox\QueueChangedCustomers;
use Loyaltylion\Core\Model\Outbox\SentCustomers;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Customer\Model\CustomerRegistry;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class QueueChangedCustomersTest extends TestCase
{
    /** Customer 6 is on website 2, which isn't connected; customer 5 has been deleted. */
    private const WEBSITE_OF_CUSTOMER = [6 => 2, 7 => 1];

    public function testOnlyCustomersStillInTheStoreOnAConnectedWebsiteAreQueued(): void
    {
        $queue = $this->createMock(Queue::class);

        $queue->expects($this->once())->method('add')->with(Outbox::CUSTOMER, 7, 1, null, true);

        $this->action($queue, $this->createMock(SentCustomers::class))->execute([5, 6, 7]);
    }

    public function testACustomerLoyaltyLionAlreadyHasInTheirCurrentStateIsNotQueued(): void
    {
        $queue = $this->createMock(Queue::class);
        $sentCustomers = $this->createMock(SentCustomers::class);
        $sentCustomers->method('has')->with(7, ['id' => 7])->willReturn(true);

        $queue->expects($this->never())->method('add');

        $this->action($queue, $sentCustomers)->execute([7]);
    }

    private function action(Queue $queue, SentCustomers $sentCustomers): QueueChangedCustomers
    {
        $customers = $this->createMock(CustomerRepositoryInterface::class);
        $customers->method('getById')->willReturnCallback(function (int $id) {
            if (!isset(self::WEBSITE_OF_CUSTOMER[$id])) {
                throw new NoSuchEntityException();
            }
            $customer = $this->createMock(CustomerInterface::class);
            $customer->method('getId')->willReturn($id);
            $customer->method('getWebsiteId')->willReturn(self::WEBSITE_OF_CUSTOMER[$id]);

            return $customer;
        });
        $customerState = $this->createMock(CustomerState::class);
        $customerState->method('of')->willReturnCallback(static fn ($customer) => ['id' => $customer->getId()]);
        $config = $this->createMock(Config::class);
        $connected = new Connection(15, 'token', 'pat_key', 'secret', 'api', 'sdk', 'static', 'platform');
        $notConnected = new Connection(null, null, null, null, 'api', 'sdk', 'static', 'platform');
        $config->method('forWebsite')->willReturnCallback(
            static fn ($websiteId) => (int) $websiteId === 1 ? $connected : $notConnected
        );

        return new QueueChangedCustomers(
            $customers,
            $this->createMock(CustomerRegistry::class),
            $customerState,
            $sentCustomers,
            $config,
            $queue,
            $this->createMock(LoggerInterface::class)
        );
    }
}

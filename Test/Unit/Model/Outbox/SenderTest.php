<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Test\Unit\Model\Outbox;

use Loyaltylion\Core\Model\Api\Client;
use Loyaltylion\Core\Model\Api\Response;
use Loyaltylion\Core\Model\Config;
use Loyaltylion\Core\Model\Connection;
use Loyaltylion\Core\Model\Outbox\CustomerState;
use Loyaltylion\Core\Model\Outbox\OrderState;
use Loyaltylion\Core\Model\Outbox\Outbox;
use Loyaltylion\Core\Model\Outbox\Sender;
use Loyaltylion\Core\Model\Outbox\SentCustomers;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Lock\LockManagerInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class SenderTest extends TestCase
{
    /** @var Outbox&MockObject */
    private $outbox;

    /** @var Client&MockObject */
    private $client;

    /** @var LoggerInterface&MockObject */
    private $logger;

    /** @var CustomerState&MockObject */
    private $customerState;

    /** @var SentCustomers&MockObject */
    private $sentCustomers;

    /** @var int[] the order ids sent, in order */
    private array $sent = [];

    private int $now = 1000;

    /** @var array<int, int> the signed-in customer of each order; every other order is a guest's */
    private array $orderCustomers = [];

    /** How long LoyaltyLion takes to answer each send */
    private int $secondsPerSend = 0;

    private Sender $sender;

    protected function setUp(): void
    {
        $this->outbox = $this->createMock(Outbox::class);
        $this->client = $this->createMock(Client::class);
        $clock = $this->createMock(DateTime::class);
        $clock->method('gmtTimestamp')->willReturnCallback(fn () => $this->now);

        $config = $this->createMock(Config::class);
        $config->method('forWebsite')->willReturn(
            new Connection(15, 'token', 'pat_key', 'secret', 'api.example.com', 'sdk', 'static', 'platform')
        );
        $orders = $this->createMock(OrderRepositoryInterface::class);
        $orders->method('get')->willReturnCallback(function ($id) {
            $order = $this->createMock(OrderInterface::class);
            $order->method('getEntityId')->willReturn($id);

            return $order;
        });
        $orderState = $this->createMock(OrderState::class);
        $orderState->method('of')->willReturnCallback(fn ($order) => array_filter([
            'entity_id' => $order->getEntityId(),
            'customer_id' => $this->orderCustomers[$order->getEntityId()] ?? null,
        ]));
        $lock = $this->createMock(LockManagerInterface::class);
        $lock->method('lock')->willReturn(true);
        $this->logger = $this->createMock(LoggerInterface::class);
        $customers = $this->createMock(CustomerRepositoryInterface::class);
        $customers->method('getById')->willReturn($this->createMock(CustomerInterface::class));
        $this->customerState = $this->createMock(CustomerState::class);
        $this->sentCustomers = $this->createMock(SentCustomers::class);

        $this->sender = new Sender(
            $this->outbox,
            $config,
            $this->client,
            $orders,
            $customers,
            $orderState,
            $this->customerState,
            $this->sentCustomers,
            $lock,
            $this->logger,
            $clock
        );
    }

    public function testAWebsiteWhoseProgramHasNotLaunchedIsHeldWithoutHoldingUpTheNext(): void
    {
        $this->due([1 => [11, 12], 2 => [21]]);
        $this->answers([11 => 202, 21 => 200]);

        $this->outbox->expects($this->once())->method('holdWebsite')->with(1, $this->anything(), $this->anything());

        $this->sender->send();

        $this->assertSame([11, 21], $this->sent);
    }

    public function testAWebsiteWhoseKeyIsRefusedIsHeldWithoutHoldingUpTheNext(): void
    {
        $this->due([1 => [11, 12], 2 => [21]]);
        $this->answers([11 => 401, 21 => 200]);

        $this->outbox->expects($this->once())->method('holdWebsite')->with(1, $this->anything(), $this->anything());

        $this->sender->send();

        $this->assertSame([11, 21], $this->sent);
    }

    public function testARefusedSiteIdIsLoggedAndHeldInLoyaltyLionsOwnWords(): void
    {
        $this->due([1 => [11, 12]]);
        $this->answers([11 => 403], '{"error":{"message":"This API key cannot write to that site"}}');

        $reason = '403 This API key cannot write to that site';
        $this->outbox->expects($this->once())->method('hold')->with($this->anything(), $this->anything(), $reason);
        $this->outbox->expects($this->once())->method('holdWebsite')->with(1, $this->anything(), $reason);
        $this->logger->expects($this->once())->method('error')
            ->with($this->logicalAnd($this->stringContains($reason), $this->logicalNot($this->stringContains('pat_key'))));

        $this->sender->send();
    }

    public function testARunStopsWhenLoyaltyLionCannotBeReachedTwiceRunning(): void
    {
        $this->due([1 => [11, 12, 13], 2 => [21]]);
        $this->answers([11 => 0, 12 => 0]);

        $this->sender->send();

        $this->assertSame([11, 12], $this->sent);
    }

    public function testAWebsiteWithMoreThanItCanSendLeavesTheNextItsShareOfTheRun(): void
    {
        $this->due([1 => [11, 12, 13, 14, 15], 2 => [21]]);
        $this->answers([]);
        $this->secondsPerSend = 10;

        $this->sender->send();

        $this->assertSame([11, 12, 21], $this->sent);
    }

    public function testARunStopsSendingOnceItsTimeIsUp(): void
    {
        $this->due([1 => [11, 12], 2 => [21]]);
        $this->answers([]);
        $this->secondsPerSend = 40;

        $this->sender->send();

        $this->assertSame([11], $this->sent);
    }

    /**
     * @param array<int, int[]> $orderIdsByWebsite
     */
    public function testACustomerLoyaltyLionAcceptsIsRecordedInTheStateItWasSentIn(): void
    {
        $this->outbox->method('dueWebsites')->willReturn([1]);
        $this->outbox->method('due')->willReturn([
            ['id' => 1, 'kind' => Outbox::CUSTOMER, 'entity_id' => 7, 'website_id' => 1, 'version' => 1, 'attempts' => 0],
        ]);
        $this->answers([]);
        $this->customerState->method('of')->willReturn(['id' => 7, 'tags' => ['vip']]);

        $this->sentCustomers->expects($this->once())->method('record')->with(7, ['id' => 7, 'tags' => ['vip']]);

        $this->sender->send();
    }

    public function testACustomerLoyaltyLionDoesNotKnowYetIsNotRecordedAsSent(): void
    {
        $this->outbox->method('dueWebsites')->willReturn([1]);
        $this->outbox->method('due')->willReturn([
            ['id' => 1, 'kind' => Outbox::CUSTOMER, 'entity_id' => 7, 'website_id' => 1, 'version' => 1, 'attempts' => 0],
        ]);
        $this->answers([], '{"outcome":"not_found"}');
        $this->customerState->method('of')->willReturn(['id' => 7, 'tags' => ['vip']]);

        $this->sentCustomers->expects($this->never())->method('record');

        $this->sender->send();
    }

    public function testAnOrderQueuesItsCustomerWhenLoyaltyLionHasNeverTakenTheirState(): void
    {
        $this->due([1 => [11]]);
        $this->answers([]);
        $this->orderCustomers = [11 => 7];
        $this->sentCustomers->method('wasSent')->with(7)->willReturn(false);

        $this->outbox->expects($this->once())->method('add')->with(Outbox::CUSTOMER, 7, 1);

        $this->sender->send();
    }

    public function testAnOrderQueuesNothingForACustomerLoyaltyLionHasTaken(): void
    {
        $this->due([1 => [11]]);
        $this->answers([]);
        $this->orderCustomers = [11 => 7];
        $this->sentCustomers->method('wasSent')->with(7)->willReturn(true);

        $this->outbox->expects($this->never())->method('add');

        $this->sender->send();
    }

    public function testAGuestsOrderQueuesNoCustomer(): void
    {
        $this->due([1 => [11]]);
        $this->answers([]);

        $this->sentCustomers->expects($this->never())->method('wasSent');
        $this->outbox->expects($this->never())->method('add');

        $this->sender->send();
    }

    private function due(array $orderIdsByWebsite): void
    {
        $this->outbox->method('dueWebsites')->willReturn(array_keys($orderIdsByWebsite));
        $this->outbox->method('due')->willReturnCallback(static fn ($websiteId) => array_map(
            static fn ($id) => [
                'id' => $id,
                'kind' => Outbox::ORDER,
                'entity_id' => $id,
                'website_id' => $websiteId,
                'version' => 1,
                'attempts' => 0,
            ],
            $orderIdsByWebsite[$websiteId]
        ));
    }

    /**
     * @param array<int, int> $statusByOrderId every other order is accepted
     * @param string $body what LoyaltyLion answers each order with
     */
    private function answers(array $statusByOrderId, string $body = ''): void
    {
        $this->client->method('send')->willReturnCallback(
            function ($connection, $method, $path) use ($statusByOrderId, $body) {
                $id = (int) basename($path);
                $this->sent[] = $id;
                $this->now += $this->secondsPerSend;

                return new Response($statusByOrderId[$id] ?? 200, $body);
            }
        );
    }
}

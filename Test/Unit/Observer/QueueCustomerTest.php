<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Test\Unit\Observer;

use Loyaltylion\Core\Model\Outbox\Outbox;
use Loyaltylion\Core\Model\Outbox\Queue;
use Loyaltylion\Core\Observer\NoteNewCustomer;
use Loyaltylion\Core\Observer\QueueCustomer;
use Magento\Framework\DataObject;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use PHPUnit\Framework\TestCase;

class QueueCustomerTest extends TestCase
{
    public function testASaveThatCreatesTheCustomerQueuesNothing(): void
    {
        $queue = $this->createMock(Queue::class);

        $queue->expects($this->never())->method('add');

        (new QueueCustomer($queue))->execute($this->saved([NoteNewCustomer::CREATED_BY_THIS_SAVE => true]));
    }

    public function testASaveThatChangesTheCustomerQueuesThem(): void
    {
        $queue = $this->createMock(Queue::class);

        $queue->expects($this->once())->method('add')->with(Outbox::CUSTOMER, 7, 1);

        (new QueueCustomer($queue))->execute($this->saved([NoteNewCustomer::CREATED_BY_THIS_SAVE => false]));
    }

    private function saved(array $data): Observer
    {
        $customer = new DataObject($data + ['id' => 7, 'website_id' => 1]);

        return new Observer(['event' => new Event(['customer' => $customer])]);
    }
}

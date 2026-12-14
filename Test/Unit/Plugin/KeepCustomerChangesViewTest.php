<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Test\Unit\Plugin;

use Loyaltylion\Core\Model\Outbox\CustomerChanges;
use Loyaltylion\Core\Plugin\KeepCustomerChangesView;
use Magento\Framework\Mview\View\CollectionInterface;
use Magento\Framework\Mview\View\StateInterface;
use Magento\Framework\Mview\ViewInterface;
use PHPUnit\Framework\TestCase;

class KeepCustomerChangesViewTest extends TestCase
{
    public function testTheViewIsAddedToTheEnabledViewsWhenMagentosListLeavesItOut(): void
    {
        $customerGrid = $this->view('customer_dummy');
        $ours = $this->view(CustomerChanges::VIEW_ID);
        $customerChanges = $this->createMock(CustomerChanges::class);
        $customerChanges->method('view')->willReturn($ours);

        $views = (new KeepCustomerChangesView($customerChanges))->afterGetViewsByStateMode(
            $this->createMock(CollectionInterface::class),
            [$customerGrid],
            StateInterface::MODE_ENABLED
        );

        $this->assertSame([$customerGrid, $ours], $views);
    }

    private function view(string $id): ViewInterface
    {
        $state = $this->createMock(StateInterface::class);
        $state->method('getMode')->willReturn(StateInterface::MODE_ENABLED);
        $view = $this->createMock(ViewInterface::class);
        $view->method('getId')->willReturn($id);
        $view->method('getState')->willReturn($state);

        return $view;
    }
}

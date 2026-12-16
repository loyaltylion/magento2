<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Test\Unit\Model\Outbox;

use Loyaltylion\Core\Model\Outbox\CustomerChanges;
use Loyaltylion\Core\Test\Unit\GeneratesFactories;
use Magento\Framework\Mview\View;
use Magento\Framework\Mview\View\ChangelogInterface;
use Magento\Framework\Mview\View\ChangelogTableNotExistsException;
use Magento\Framework\Mview\View\StateInterface;
use Magento\Framework\Mview\ViewFactory;
use Magento\Framework\Phrase;
use PHPUnit\Framework\TestCase;

class CustomerChangesTest extends TestCase
{
    use GeneratesFactories;

    private array $done = [];

    public static function setUpBeforeClass(): void
    {
        self::generateFactory(ViewFactory::class);
    }

    public function testUnsubscribingDropsTheChangelogOnceTheTriggersAreGone(): void
    {
        $this->unsubscribe(tableExists: true);

        $this->assertSame(['triggers', 'changelog', 'record'], $this->done);
    }

    public function testUnsubscribingRemovesTheRecordWhereMagentoDroppedTheChangelogItself(): void
    {
        $this->unsubscribe(tableExists: false);

        $this->assertSame(['triggers', 'record'], $this->done);
    }

    private function unsubscribe(bool $tableExists): void
    {
        $changelog = $this->createMock(ChangelogInterface::class);
        $changelog->method('drop')->willReturnCallback(function () use ($tableExists): void {
            if (!$tableExists) {
                throw new ChangelogTableNotExistsException(new Phrase('Table does not exist'));
            }
            $this->done[] = 'changelog';
        });
        $state = $this->createMock(StateInterface::class);
        $state->method('delete')->willReturnCallback(function () use ($state): StateInterface {
            $this->done[] = 'record';

            return $state;
        });
        $view = $this->createMock(View::class);
        $view->method('load')->willReturnSelf();
        $view->method('getChangelog')->willReturn($changelog);
        $view->method('getState')->willReturn($state);
        $view->method('unsubscribe')->willReturnCallback(function () use ($view): View {
            $this->done[] = 'triggers';

            return $view;
        });
        $views = $this->createMock(ViewFactory::class);
        $views->method('create')->willReturn($view);

        (new CustomerChanges($views))->unsubscribe();
    }
}

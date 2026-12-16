<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Model\Outbox;

use Magento\Framework\Mview\View\ChangelogTableNotExistsException;
use Magento\Framework\Mview\ViewFactory;
use Magento\Framework\Mview\ViewInterface;

/**
 * The customers whose row or text attributes were written, as triggers on
 * those tables note them (the Mview view in etc/mview.xml). The triggers hear
 * of a change however it was made, including an import or direct SQL, which
 * raise no event for QueueCustomer to hear.
 *
 * No indexer uses the view, so the store's indexer modes don't change it and
 * Magento's indexer cron leaves it alone: the module subscribes it on every
 * setup:upgrade and its own cron job processes it.
 */
class CustomerChanges
{
    /** As in etc/mview.xml */
    public const VIEW_ID = 'loyaltylion_customer_changes';

    public function __construct(private readonly ViewFactory $views)
    {
    }

    /**
     * Creates the changelog table and the triggers, or creates the triggers
     * again if something dropped them. Changes noted but not yet queued stay.
     */
    public function subscribe(): void
    {
        $view = $this->view();
        $view->unsubscribe(false);
        $view->subscribe();
    }

    /**
     * Queues the customers changed since the last run, then clears the changes it has queued.
     */
    public function queue(): void
    {
        $view = $this->view();
        $view->update();
        $view->clearChangelog();
    }

    /**
     * Drops the triggers, the changelog table and Magento's record of the view.
     */
    public function unsubscribe(): void
    {
        $view = $this->view();
        $view->unsubscribe();
        try {
            // Before 2.4.8, Magento's unsubscribe leaves the table.
            $view->getChangelog()->drop();
        } catch (ChangelogTableNotExistsException $e) { // phpcs:ignore Magento2.CodeAnalysis.EmptyBlock.DetectedCatch
            // Magento has dropped it already.
        }
        $view->getState()->delete();
    }

    /**
     * @throws \InvalidArgumentException when the store's configuration has no such view, as while the module is off
     */
    public function view(): ViewInterface
    {
        return $this->views->create()->load(self::VIEW_ID);
    }
}

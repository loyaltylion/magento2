<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Observer;

use Loyaltylion\Core\Model\Outbox\Outbox;
use Loyaltylion\Core\Model\Outbox\Queue;
use Loyaltylion\Core\Model\Reward\FreeProduct;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Gives back the claim of a reward line that leaves the cart, and tells
 * LoyaltyLion when it was a seamless free product, so the
 * shopper gets their points back without waiting for the claim to expire. A
 * cart Magento removes as it expires takes its lines with it unannounced, and
 * those claims come back when they expire.
 */
class ReleaseRemovedRewardLine implements ObserverInterface
{
    public function __construct(
        private readonly FreeProduct $freeProduct,
        private readonly Queue $queue
    ) {
    }

    public function execute(Observer $observer): void
    {
        $item = $observer->getEvent()->getData('item');
        $this->freeProduct->releaseClaimOf($item);
        $session = $this->freeProduct->sessionOf($item);
        $quote = $item->getQuote();

        if ($session === null || !$quote || !$quote->getCustomerId()) {
            return;
        }

        $this->queue->add(
            Outbox::CART_SESSION_RELEASED,
            $item->getId(),
            $quote->getStore()->getWebsiteId(),
            ['customer_id' => (int) $quote->getCustomerId(), 'session' => $session]
        );
    }
}

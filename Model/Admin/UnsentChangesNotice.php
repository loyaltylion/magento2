<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Model\Admin;

use Loyaltylion\Core\Model\Outbox\Outbox;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Notification\MessageInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Tells an admin who may change the LoyaltyLion settings about changes that
 * aren't reaching LoyaltyLion: those held because LoyaltyLion refuses a
 * website's Site ID or API key, and those it refused and the module won't send
 * again on its own.
 */
class UnsentChangesNotice implements MessageInterface
{
    /** @var array{refused: array<int, string>, parked: int}|null */
    private ?array $unsent = null;

    public function __construct(
        private readonly Outbox $outbox,
        private readonly StoreManagerInterface $storeManager,
        private readonly AuthorizationInterface $authorization
    ) {
    }

    public function getIdentity()
    {
        return 'loyaltylion_changes_not_sent';
    }

    public function isDisplayed()
    {
        if (!$this->authorization->isAllowed('Loyaltylion_Core::config')) {
            return false;
        }
        $unsent = $this->unsent();

        return $unsent['refused'] !== [] || $unsent['parked'] > 0;
    }

    public function getText()
    {
        $unsent = $this->unsent();
        $text = [];
        if ($unsent['refused'] !== []) {
            $text[] = __(
                'LoyaltyLion is refusing the Site ID or API key for %1, so changes are waiting to be sent to '
                . 'LoyaltyLion (%2 so far). Check both under Stores > Configuration > LoyaltyLion, and they\'ll be '
                . 'sent once LoyaltyLion accepts them.',
                implode(', ', array_values($unsent['refused'])),
                $this->outbox->countWaiting(array_keys($unsent['refused']))
            );
        }
        if ($unsent['parked'] > 0) {
            $text[] = __(
                'LoyaltyLion turned down %1 of the changes sent to it, so they won\'t be sent again on their own. '
                . 'Ask LoyaltyLion support why (var/log/system.log has the reason), then run '
                . 'bin/magento loyaltylion:outbox:retry-parked to send them again.',
                $unsent['parked']
            );
        }

        return implode(' ', array_map('strval', $text));
    }

    public function getSeverity()
    {
        return self::SEVERITY_MAJOR;
    }

    /**
     * Read once a request: Magento asks whether to show the notice on every
     * admin page.
     *
     * @return array{refused: array<int, string>, parked: int} refused website names by id
     */
    private function unsent(): array
    {
        if ($this->unsent === null) {
            $refused = [];
            foreach ($this->storeManager->getWebsites() as $website) {
                if ($this->outbox->isRefused((int) $website->getId())) {
                    $refused[(int) $website->getId()] = (string) $website->getName();
                }
            }
            $this->unsent = ['refused' => $refused, 'parked' => $this->outbox->countParked()];
        }

        return $this->unsent;
    }
}

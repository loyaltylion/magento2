<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Model\Admin;

use Loyaltylion\Core\Model\Outbox\Outbox;
use Loyaltylion\Core\Model\Outbox\SendJob;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Notification\MessageInterface;

/**
 * Tells an admin who may change the LoyaltyLion settings that the store's cron
 * runs other jobs but not the one that sends orders and customers to
 * LoyaltyLion, while something waits to be sent.
 */
class CronNotice implements MessageInterface
{
    private ?bool $displayed = null;

    public function __construct(
        private readonly Outbox $outbox,
        private readonly SendJob $sendJob,
        private readonly AuthorizationInterface $authorization
    ) {
    }

    public function getIdentity()
    {
        return 'loyaltylion_send_job_not_running';
    }

    public function isDisplayed()
    {
        if (!$this->authorization->isAllowed('Loyaltylion_Core::config')) {
            return false;
        }
        // Magento asks on every admin page.
        if ($this->displayed === null) {
            $dueSince = $this->outbox->oldestDueAt();
            $this->displayed = $dueSince !== null && $this->sendJob->isLeftOut($dueSince);
        }

        return $this->displayed;
    }

    public function getText()
    {
        return __(
            'Orders and customers are waiting to be sent to LoyaltyLion because your store\'s cron doesn\'t run the '
            . 'loyaltylion cron group. Add bin/magento cron:run --group=loyaltylion to your crontab, every minute, '
            . 'or run bin/magento cron:run without --group, which runs every group.'
        );
    }

    public function getSeverity()
    {
        return self::SEVERITY_MAJOR;
    }
}

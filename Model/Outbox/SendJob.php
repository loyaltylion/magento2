<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Model\Outbox;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;

/**
 * The cron job that sends the outbox, as Magento's cron_schedule table records
 * it. The job is in the module's own cron group, which a crontab that runs
 * only named groups, such as `cron:run --group=default`, never runs.
 */
class SendJob
{
    /** As in etc/crontab.xml */
    private const CODE = 'loyaltylion_send_outbox';
    private const GROUP = 'loyaltylion';
    private const EVERY_MINUTES = 1;

    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    /**
     * Whether cron has run the store's other jobs but not this one since a
     * row became ready to send. This job is due each minute and Magento may
     * start a run up to its group's schedule_lifetime late, so only another
     * job run after both have passed shows the store's cron left it out.
     *
     * @param string $dueSince UTC, when the row became ready to send
     */
    public function isLeftOut(string $dueSince): bool
    {
        $db = $this->db();
        $ranSince = $db->select()
            ->from($this->table(), [new \Zend_Db_Expr('1')])
            ->where('job_code = ?', self::CODE)
            ->where('executed_at >= ?', $dueSince)
            ->limit(1);
        if ($db->fetchOne($ranSince)) {
            return false;
        }

        $lateBy = self::EVERY_MINUTES + (int) $this->scopeConfig->getValue(
            'system/cron/' . self::GROUP . '/schedule_lifetime'
        );
        $othersRan = $db->select()
            ->from($this->table(), [new \Zend_Db_Expr('1')])
            ->where('job_code <> ?', self::CODE)
            ->where(sprintf('executed_at >= DATE_ADD(?, INTERVAL %d MINUTE)', $lateBy), $dueSince)
            ->limit(1);

        return (bool) $db->fetchOne($othersRan);
    }

    private function db(): AdapterInterface
    {
        return $this->resource->getConnection();
    }

    private function table(): string
    {
        return $this->resource->getTableName('cron_schedule');
    }
}

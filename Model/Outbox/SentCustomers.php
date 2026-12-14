<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Model\Outbox;

use Magento\Framework\App\ResourceConnection;

/**
 * The state each customer was last sent to LoyaltyLion in, kept as a hash.
 * The triggers of CustomerChanges note every write to a customer, an admin's
 * save included, which has already queued the customer itself. Checking here
 * keeps that save from being sent twice.
 */
class SentCustomers
{
    private const TABLE = 'loyaltylion_sent_customer';

    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * @param array $state as CustomerState gives it, and as it was sent
     */
    public function record(int $customerId, array $state): void
    {
        $this->resource->getConnection()->insertOnDuplicate(
            $this->resource->getTableName(self::TABLE),
            ['customer_id' => $customerId, 'state_hash' => self::hash($state)],
            ['state_hash']
        );
    }

    /**
     * @param array $state as CustomerState gives it now
     */
    public function has(int $customerId, array $state): bool
    {
        $db = $this->resource->getConnection();
        $select = $db->select()
            ->from($this->resource->getTableName(self::TABLE), ['state_hash'])
            ->where('customer_id = ?', $customerId);

        return $db->fetchOne($select) === self::hash($state);
    }

    /**
     * Whether LoyaltyLion has taken any state of the customer.
     */
    public function wasSent(int $customerId): bool
    {
        $db = $this->resource->getConnection();
        $select = $db->select()
            ->from($this->resource->getTableName(self::TABLE), [new \Zend_Db_Expr('1')])
            ->where('customer_id = ?', $customerId);

        return (bool) $db->fetchOne($select);
    }

    private static function hash(array $state): string
    {
        return hash('sha256', (string) json_encode($state));
    }
}

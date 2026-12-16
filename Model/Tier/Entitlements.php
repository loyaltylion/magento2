<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Model\Tier;

use Magento\Framework\App\ResourceConnection;

/**
 * The `loyaltylion_tier_entitlement` table: which LoyaltyLion tier each member's discount follows on a website. Only
 * the module's REST route writes it, so no customer API, GraphQL mutation or form reaches it.
 */
class Entitlements
{
    private const TABLE = 'loyaltylion_tier_entitlement';

    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * The tier id of the customer's entitlement on the website, or null when they have none.
     */
    public function tierOf(int $customerId, int $websiteId): ?string
    {
        $connection = $this->resource->getConnection();
        $tierId = $connection->fetchOne(
            $connection->select()
                ->from($this->resource->getTableName(self::TABLE), ['tier_id'])
                ->where('customer_id = ?', $customerId)
                ->where('website_id = ?', $websiteId)
        );

        return $tierId === false || $tierId === null ? null : (string) $tierId;
    }

    /**
     * The ids among these that belong to a customer the store has.
     *
     * @param int[] $customerIds
     * @return int[]
     */
    public function knownCustomers(array $customerIds): array
    {
        if (!$customerIds) {
            return [];
        }

        $connection = $this->resource->getConnection();

        return array_map('intval', $connection->fetchCol(
            $connection->select()
                ->from($this->resource->getTableName('customer_entity'), ['entity_id'])
                ->where('entity_id IN (?)', $customerIds)
        ));
    }

    /**
     * Gives each customer their tier on the website, and takes the entitlement away from each customer whose tier is
     * null. All in one transaction.
     *
     * @param int $websiteId
     * @param array<int, string|null> $tiers tier id by customer id
     */
    public function write(int $websiteId, array $tiers): void
    {
        $connection = $this->resource->getConnection();
        $table = $this->resource->getTableName(self::TABLE);

        $connection->beginTransaction();
        try {
            $removed = array_keys(array_filter($tiers, static fn (?string $tierId) => $tierId === null));
            if ($removed) {
                $connection->delete($table, ['website_id = ?' => $websiteId, 'customer_id IN (?)' => $removed]);
            }

            $rows = [];
            foreach ($tiers as $customerId => $tierId) {
                if ($tierId !== null) {
                    $rows[] = [
                        'customer_id' => $customerId,
                        'website_id' => $websiteId,
                        'tier_id' => $tierId,
                    ];
                }
            }
            if ($rows) {
                $connection->insertOnDuplicate($table, $rows, ['tier_id']);
            }

            $connection->commit();
        } catch (\Throwable $e) {
            $connection->rollBack();
            throw $e;
        }
    }
}

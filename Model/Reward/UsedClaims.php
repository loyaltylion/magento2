<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Model\Reward;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;

/**
 * The claims a cart here has placed an order with, or is placing one with.
 * LoyaltyLion marks a claim used when the order reaches it, which the outbox
 * can take a while over, and until then it still answers that the claim is
 * available.
 */
class UsedClaims
{
    private const TABLE = 'loyaltylion_used_claim';

    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * Takes a claim for the cart about to place an order with it, and says
     * whether the cart has it. The table's primary key decides between two
     * carts that submit at once.
     *
     * @param string $claim "kind:id", as a reward line carries it
     */
    public function take(string $claim, int $quoteId): bool
    {
        $this->db()->insertArray(
            $this->table(),
            ['claim', 'quote_id'],
            [[$claim, $quoteId]],
            AdapterInterface::INSERT_IGNORE
        );

        return !$this->takenByAnotherCart($claim, $quoteId);
    }

    public function takenByAnotherCart(string $claim, int $quoteId): bool
    {
        $select = $this->db()->select()->from($this->table(), ['quote_id'])->where('claim = ?', $claim);
        $owner = $this->db()->fetchOne($select);

        return $owner !== false && (int) $owner !== $quoteId;
    }

    /**
     * Gives back what a cart took and placed no order with.
     *
     * @param string|null $claim only this claim, or every claim of the cart
     */
    public function release(int $quoteId, ?string $claim = null): void
    {
        $where = ['quote_id = ?' => $quoteId];
        if ($claim !== null) {
            $where['claim = ?'] = $claim;
        }
        $this->db()->delete($this->table(), $where);
    }

    private function db(): AdapterInterface
    {
        return $this->resource->getConnection();
    }

    private function table(): string
    {
        return $this->resource->getTableName(self::TABLE);
    }
}

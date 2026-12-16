<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Api;

use Loyaltylion\Core\Api\Data\LoyaltyPageInterface;

/**
 * Lets LoyaltyLion turn on a website's loyalty page at the address the
 * merchant chose in LoyaltyLion, and read back where it is, so the merchant
 * sets it up in one place.
 */
interface LoyaltyPageManagementInterface
{
    /**
     * Turn the website's loyalty page on or off at an address. A page that
     * would be turned on at an address something else already answers at is
     * left as it was, with status address_taken.
     *
     * @param int $websiteId
     * @param bool $enabled
     * @param string $urlKey
     * @return \Loyaltylion\Core\Api\Data\LoyaltyPageInterface
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @throws \Magento\Framework\Exception\InputException
     */
    public function save(int $websiteId, bool $enabled, string $urlKey): LoyaltyPageInterface;

    /**
     * The website's loyalty page as shoppers get it now.
     *
     * @param int $websiteId
     * @return \Loyaltylion\Core\Api\Data\LoyaltyPageInterface
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function get(int $websiteId): LoyaltyPageInterface;
}

<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Model\Tier;

use Loyaltylion\Core\Api\Data\TierEntitlementInterface;
use Loyaltylion\Core\Api\Data\TierEntitlementOutcomeInterface;
use Loyaltylion\Core\Api\TierEntitlementManagementInterface;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\StoreManagerInterface;

class EntitlementManagement implements TierEntitlementManagementInterface
{
    /** Entries in one call, so one call stays one quick statement */
    public const MAX_ENTRIES = 1000;

    /** The column's length */
    private const MAX_TIER_ID_LENGTH = 64;

    public function __construct(
        private readonly Entitlements $entitlements,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    public function write(int $websiteId, array $entries): array
    {
        // Website 0 is Magento's admin, which has no storefront.
        if ($websiteId === 0) {
            throw new NoSuchEntityException(__('The website that was requested does not exist.'));
        }
        // Throws for a website this store doesn't have, which answers 404.
        $this->storeManager->getWebsite($websiteId);

        if (count($entries) > self::MAX_ENTRIES) {
            throw new InputException(__('Send at most %1 entries at a time.', self::MAX_ENTRIES));
        }

        $tiers = $this->tiersByCustomer($entries);
        $known = array_flip($this->entitlements->knownCustomers(array_keys($tiers)));
        $written = array_intersect_key($tiers, $known);
        if ($written) {
            $this->entitlements->write($websiteId, $written);
        }

        $outcomes = [];
        foreach ($tiers as $customerId => $tierId) {
            if (!isset($known[$customerId])) {
                $outcomes[] = new EntitlementOutcome($customerId, TierEntitlementOutcomeInterface::STATUS_UNKNOWN_CUSTOMER);
            } elseif ($tierId === null) {
                $outcomes[] = new EntitlementOutcome($customerId, TierEntitlementOutcomeInterface::STATUS_REMOVED);
            } else {
                $outcomes[] = new EntitlementOutcome($customerId, TierEntitlementOutcomeInterface::STATUS_WRITTEN);
            }
        }

        return $outcomes;
    }

    /**
     * Refuses the whole call for an entry that can't be read one way only, so nothing is written from it.
     *
     * @param TierEntitlementInterface[] $entries
     * @return array<int, string|null> tier id by customer id, in the order sent
     * @throws InputException
     */
    private function tiersByCustomer(array $entries): array
    {
        $tiers = [];
        foreach ($entries as $entry) {
            $customerId = (int) $entry->getCustomerId();
            if ($customerId < 1) {
                throw new InputException(__('Each entry needs a customer_id.'));
            }
            if (array_key_exists($customerId, $tiers)) {
                throw new InputException(__('Customer %1 is in more than one entry.', $customerId));
            }

            $tierId = $entry->getTierId();
            if ($tierId !== null) {
                $tierId = trim($tierId);
                // The rule's condition lists its tier ids separated by commas.
                if ($tierId === '' || strlen($tierId) > self::MAX_TIER_ID_LENGTH || str_contains($tierId, ',')) {
                    throw new InputException(__('Customer %1 has a tier_id that can\'t be a tier\'s id.', $customerId));
                }
            }
            $tiers[$customerId] = $tierId;
        }

        return $tiers;
    }
}

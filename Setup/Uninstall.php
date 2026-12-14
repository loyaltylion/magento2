<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Setup;

use Loyaltylion\Core\Model\Outbox\CustomerChanges;
use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\SchemaSetupInterface;
use Magento\Framework\Setup\UninstallInterface;
use Magento\Integration\Api\IntegrationServiceInterface;
use Magento\Integration\Api\OauthServiceInterface;

/**
 * Removes what the module keeps in the store when `bin/magento module:uninstall`
 * removes its data: the outbox, the record of used rewards, the members' tier entitlements, the state each customer
 * was last sent in, the triggers that note changes to customers with their changelog, the settings of this
 * version and of 1.x, its scheduled jobs and the LoyaltyLion integration with its access. The
 * `loyaltylion_tier` and `loyaltylion_tags` customer attributes go when Magento reverts the patches that added them.
 */
class Uninstall implements UninstallInterface
{
    /** The name in etc/integration.xml */
    private const INTEGRATION = 'LoyaltyLion';

    public function __construct(
        private readonly IntegrationServiceInterface $integrations,
        private readonly OauthServiceInterface $oauth,
        private readonly CustomerChanges $customerChanges
    ) {
    }

    /**
     * @inheritdoc
     */
    public function uninstall(SchemaSetupInterface $setup, ModuleContextInterface $context): void
    {
        $setup->startSetup();
        $connection = $setup->getConnection();

        $connection->dropTable($setup->getTable('loyaltylion_outbox'));
        $connection->dropTable($setup->getTable('loyaltylion_used_claim'));
        $connection->dropTable($setup->getTable('loyaltylion_tier_entitlement'));
        $connection->dropTable($setup->getTable('loyaltylion_sent_customer'));
        $this->removeCustomerChanges();
        foreach (['loyaltylion/%', 'loyaltylion_core/%', 'system/cron/loyaltylion/%'] as $path) {
            $connection->delete($setup->getTable('core_config_data'), ['path LIKE ?' => $path]);
        }
        $connection->delete($setup->getTable('cron_schedule'), ['job_code LIKE ?' => 'loyaltylion\_%']);

        $this->removeIntegration();

        $setup->endSetup();
    }

    /**
     * Removes the triggers and their changelog through Magento, which drops
     * the triggers first: a trigger left writing to a dropped table would fail
     * every save of a customer.
     */
    private function removeCustomerChanges(): void
    {
        try {
            $this->customerChanges->unsubscribe();
        } catch (\InvalidArgumentException $e) {
            // Without the view's configuration Magento can't tell the module's statements in the triggers from
            // others', so the changelog table stays for them to write to.
            return;
        }
    }

    /**
     * Deletes the integration as Magento's admin does: the integration, then
     * the OAuth consumer that holds its tokens.
     */
    private function removeIntegration(): void
    {
        $integration = $this->integrations->findByName(self::INTEGRATION);
        if (!$integration->getId()) {
            return;
        }

        $removed = $this->integrations->delete((int) $integration->getId());
        if (!empty($removed['consumer_id'])) {
            $this->oauth->deleteConsumer((int) $removed['consumer_id']);
        }
    }
}

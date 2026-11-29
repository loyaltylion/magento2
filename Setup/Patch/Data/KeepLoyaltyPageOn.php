<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Setup\Patch\Data;

use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * The loyalty page used to be on unless a website turned it off, and is now
 * off until LoyaltyLion or the merchant turns it on. This keeps it on where a
 * store already connected was showing it: a connection setting with no
 * loyalty page setting of its own, at the website or above it, means the page
 * was on by default. A fresh install has no connection yet and changes
 * nothing, and a website that turned the page off keeps it off.
 */
class KeepLoyaltyPageOn implements DataPatchInterface
{
    private const LOYALTY_PAGE = 'loyaltylion/storefront/loyalty_page';

    /** Set on a connected website by this version and by 1.x */
    private const CONNECTION = [
        'loyaltylion/connection/site_token',
        'loyaltylion_core/general/token',
    ];

    public function __construct(
        private readonly ModuleDataSetupInterface $moduleDataSetup
    ) {
    }

    /**
     * @inheritdoc
     */
    public function apply(): self
    {
        $connection = $this->moduleDataSetup->getConnection();
        $table = $this->moduleDataSetup->getTable('core_config_data');
        $rows = $connection->fetchAll(
            $connection->select()
                ->from($table, ['scope', 'scope_id', 'path', 'value'])
                ->where('path IN (?)', [...self::CONNECTION, self::LOYALTY_PAGE])
                ->where('scope IN (?)', ['default', 'websites'])
        );

        $connected = [];
        $set = [];
        foreach ($rows as $row) {
            $scope = $row['scope'] . ':' . (int) $row['scope_id'];
            if ($row['path'] === self::LOYALTY_PAGE) {
                $set[$scope] = true;
            } elseif (trim((string) $row['value']) !== '') {
                $connected[$scope] = [$row['scope'], (int) $row['scope_id']];
            }
        }

        foreach ($connected as $scope => [$scopeType, $scopeId]) {
            // A website without a setting of its own reads the default one.
            if (isset($set[$scope]) || isset($set['default:0'])) {
                continue;
            }
            $connection->insert($table, [
                'scope' => $scopeType,
                'scope_id' => $scopeId,
                'path' => self::LOYALTY_PAGE,
                'value' => '1',
            ]);
        }

        return $this;
    }

    /**
     * @inheritdoc
     */
    public static function getDependencies(): array
    {
        return [];
    }

    /**
     * @inheritdoc
     */
    public function getAliases(): array
    {
        return [];
    }
}

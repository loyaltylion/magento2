<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Test\Unit\Setup\Patch\Data;

use Loyaltylion\Core\Setup\Patch\Data\KeepLoyaltyPageOn;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use PHPUnit\Framework\TestCase;

class KeepLoyaltyPageOnTest extends TestCase
{
    private array $inserted = [];

    public function testKeepsThePageOnForAConnectedWebsiteThatNeverSetIt(): void
    {
        $this->apply([
            $this->row('websites', 1, 'loyaltylion/connection/site_token', 'token'),
            $this->row('websites', 2, 'loyaltylion_core/general/token', 'old-token'),
            $this->row('websites', 3, 'loyaltylion/connection/site_token', ''),
        ]);

        $this->assertSame([
            ['scope' => 'websites', 'scope_id' => 1, 'path' => 'loyaltylion/storefront/loyalty_page', 'value' => '1'],
            ['scope' => 'websites', 'scope_id' => 2, 'path' => 'loyaltylion/storefront/loyalty_page', 'value' => '1'],
        ], $this->inserted);
    }

    public function testLeavesAPageTheWebsiteOrTheDefaultTurnedOffAsItIs(): void
    {
        $this->apply([
            $this->row('websites', 1, 'loyaltylion/connection/site_token', 'token'),
            $this->row('websites', 1, 'loyaltylion/storefront/loyalty_page', '0'),
        ]);
        $this->apply([
            $this->row('websites', 2, 'loyaltylion/connection/site_token', 'token'),
            $this->row('default', 0, 'loyaltylion/storefront/loyalty_page', '0'),
        ]);

        $this->assertSame([], $this->inserted);
    }

    public function testChangesNothingOnAStoreNotConnectedYet(): void
    {
        $this->apply([]);

        $this->assertSame([], $this->inserted);
    }

    private function apply(array $rows): void
    {
        $select = $this->createMock(Select::class);
        $select->method('from')->willReturnSelf();
        $select->method('where')->willReturnSelf();

        $connection = $this->createMock(AdapterInterface::class);
        $connection->method('select')->willReturn($select);
        $connection->method('fetchAll')->willReturn($rows);
        $connection->method('insert')->willReturnCallback(function (string $table, array $row): int {
            $this->inserted[] = $row;

            return 1;
        });

        $setup = $this->createMock(ModuleDataSetupInterface::class);
        $setup->method('getConnection')->willReturn($connection);
        $setup->method('getTable')->willReturnArgument(0);

        (new KeepLoyaltyPageOn($setup))->apply();
    }

    private function row(string $scope, int $scopeId, string $path, string $value): array
    {
        return ['scope' => $scope, 'scope_id' => (string) $scopeId, 'path' => $path, 'value' => $value];
    }
}

<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Test\Unit\Model\Tier;

use Loyaltylion\Core\Api\Data\TierEntitlementOutcomeInterface;
use Loyaltylion\Core\Model\Tier\Entitlement;
use Loyaltylion\Core\Model\Tier\EntitlementManagement;
use Loyaltylion\Core\Model\Tier\Entitlements;
use Magento\Framework\Exception\InputException;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class EntitlementManagementTest extends TestCase
{
    private Entitlements&MockObject $entitlements;

    public function testWritesKnownCustomersAndReportsUnknownOnes(): void
    {
        $this->entitlements->method('knownCustomers')->with([7, 8, 9])->willReturn([7, 9]);
        $this->entitlements->expects($this->once())->method('write')->with(1, [7 => '12', 9 => null]);

        $outcomes = $this->management()->write(1, [
            $this->entry(7, ' 12 '),
            $this->entry(8, '12'),
            $this->entry(9, null),
        ]);

        $this->assertSame(
            [
                [7, TierEntitlementOutcomeInterface::STATUS_WRITTEN],
                [8, TierEntitlementOutcomeInterface::STATUS_UNKNOWN_CUSTOMER],
                [9, TierEntitlementOutcomeInterface::STATUS_REMOVED],
            ],
            array_map(
                static fn ($outcome) => [$outcome->getCustomerId(), $outcome->getStatus()],
                $outcomes
            )
        );
    }

    public function testRefusesTheWholeCallForAnEntryThatCantBeReadOneWayOnly(): void
    {
        $this->entitlements->method('knownCustomers')->willReturn([7, 8]);
        $this->entitlements->expects($this->never())->method('write');

        foreach ([
            [$this->entry(7, '12'), $this->entry(7, null)],
            [$this->entry(7, '12'), $this->entry(8, '12,15')],
            [$this->entry(7, '12'), $this->entry(8, ' ')],
            [$this->entry(7, '12'), new Entitlement()],
        ] as $entries) {
            try {
                $this->management()->write(1, $entries);
                $this->fail('Accepted ' . json_encode(array_map(fn ($e) => [$e->getCustomerId(), $e->getTierId()], $entries)));
            } catch (InputException $e) {
                $this->addToAssertionCount(1);
            }
        }
    }

    protected function setUp(): void
    {
        $this->entitlements = $this->createMock(Entitlements::class);
    }

    private function management(): EntitlementManagement
    {
        return new EntitlementManagement($this->entitlements, $this->createMock(StoreManagerInterface::class));
    }

    private function entry(int $customerId, ?string $tierId): Entitlement
    {
        return (new Entitlement())->setCustomerId($customerId)->setTierId($tierId);
    }
}

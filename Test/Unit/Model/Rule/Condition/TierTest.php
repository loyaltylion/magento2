<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Test\Unit\Model\Rule\Condition;

use Loyaltylion\Core\Model\Rule\Condition\Tier;
use Loyaltylion\Core\Model\Tier\Entitlements;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\Module\ModuleListInterface;
use Magento\Framework\ObjectManagerInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use Magento\Rule\Model\Condition\Context;
use Magento\Store\Model\Store;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class TierTest extends TestCase
{
    private bool $moduleEnabled = true;
    private Entitlements&MockObject $entitlements;

    public function testMatchesAMemberWithAnEntitlementToOneOfTheListedTiers(): void
    {
        $this->entitlements->method('tierOf')->with(18, 2)->willReturn('15');

        $this->assertTrue($this->condition('12, 15')->validate($this->cart(18)));
    }

    public function testDoesNotMatchAMemberEntitledToAnotherTier(): void
    {
        $this->entitlements->method('tierOf')->willReturn('150');

        $this->assertFalse($this->condition('12, 15')->validate($this->cart(18)));
    }

    public function testDoesNotMatchAMemberWithNoEntitlement(): void
    {
        $this->entitlements->method('tierOf')->willReturn(null);

        $this->assertFalse($this->condition('12,,15')->validate($this->cart(18)));
    }

    public function testNeverMatchesAGuest(): void
    {
        $this->entitlements->expects($this->never())->method('tierOf');

        $this->assertFalse($this->condition('12, 15')->validate($this->cart(null)));
    }

    public function testSaysNoWhileMagentoHasTheModuleDisabled(): void
    {
        $this->moduleEnabled = false;
        $this->entitlements->method('tierOf')->willReturn('15');

        $this->assertFalse($this->condition('15')->validate($this->cart(18)));
    }

    public function testSaysNoWhenTheEntitlementCantBeRead(): void
    {
        $this->entitlements->method('tierOf')->willThrowException(new \Zend_Db_Statement_Exception('no table'));

        $this->assertFalse($this->condition('15')->validate($this->cart(18)));
    }

    protected function setUp(): void
    {
        $this->entitlements = $this->createMock(Entitlements::class);
        $modules = $this->createMock(ModuleListInterface::class);
        $modules->method('has')->willReturnCallback(
            fn (string $name) => $this->moduleEnabled && $name === 'Loyaltylion_Core'
        );

        $objectManager = $this->createMock(ObjectManagerInterface::class);
        $objectManager->method('get')->willReturnMap([
            [ModuleListInterface::class, $modules],
            [Entitlements::class, $this->entitlements],
        ]);
        ObjectManager::setInstance($objectManager);
    }

    private function condition(string $tierIds): Tier
    {
        $condition = new Tier($this->createMock(Context::class));
        $condition->loadArray([
            'type' => Tier::class,
            'attribute' => Tier::ATTRIBUTE,
            'operator' => Tier::IS_ONE_OF,
            'value' => $tierIds,
        ]);

        return $condition;
    }

    private function cart(?int $customerId): Address
    {
        $store = $this->createMock(Store::class);
        $store->method('getWebsiteId')->willReturn(2);
        $quote = $this->getMockBuilder(Quote::class)->disableOriginalConstructor()->onlyMethods(['getStore'])
            ->getMock();
        $quote->method('getStore')->willReturn($store);
        $quote->setData('customer_id', $customerId);

        $address = $this->getMockBuilder(Address::class)->disableOriginalConstructor()->onlyMethods(['getQuote'])
            ->getMock();
        $address->method('getQuote')->willReturn($quote);

        return $address;
    }
}

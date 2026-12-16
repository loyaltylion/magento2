<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Test\Unit\Model\Outbox;

use Loyaltylion\Core\Model\Outbox\CustomerState;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Api\AttributeInterface;
use PHPUnit\Framework\TestCase;

class CustomerStateTest extends TestCase
{
    public function testTagsAreSplitOnCommasTrimmedAndBlanksDropped(): void
    {
        $state = (new CustomerState())->of($this->customer(' vip , early adopter,, ,wholesale,'));

        $this->assertSame(['vip', 'early adopter', 'wholesale'], $state['tags']);
    }

    public function testACustomerWithoutTagsIsSentAnEmptyList(): void
    {
        $state = (new CustomerState())->of($this->customer(null));

        $this->assertSame([], $state['tags']);
    }

    private function customer(?string $tags): CustomerInterface
    {
        $customer = $this->createMock(CustomerInterface::class);
        $customer->method('getId')->willReturn(7);
        $customer->method('getEmail')->willReturn('shopper@example.com');
        $customer->method('getCustomAttribute')->willReturnCallback(function ($code) use ($tags) {
            if ($code !== 'loyaltylion_tags' || $tags === null) {
                return null;
            }
            $attribute = $this->createMock(AttributeInterface::class);
            $attribute->method('getValue')->willReturn($tags);

            return $attribute;
        });

        return $customer;
    }
}

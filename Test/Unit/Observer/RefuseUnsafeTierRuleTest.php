<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Test\Unit\Observer;

use Loyaltylion\Core\Model\Rule\Condition\Tier;
use Loyaltylion\Core\Model\Tier\RuleShape;
use Loyaltylion\Core\Observer\RefuseUnsafeTierRule;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\AbstractModel;
use Magento\SalesRule\Model\Rule\Condition\Combine;
use PHPUnit\Framework\TestCase;

class RefuseUnsafeTierRuleTest extends TestCase
{
    public function testRefusesANewRuleSwitchedOnInAnUnsafeShape(): void
    {
        $this->expectException(LocalizedException::class);

        $this->save($this->rule(['is_active' => 1, 'conditions_serialized' => $this->flat('12')]));
    }

    public function testRefusesSwitchingOnAStoredRuleInAnUnsafeShape(): void
    {
        $this->expectException(LocalizedException::class);

        $this->save($this->rule(
            ['is_active' => 1, 'conditions_serialized' => $this->flat('12')],
            ['rule_id' => 49, 'is_active' => 0, 'conditions_serialized' => $this->flat('12')]
        ));
    }

    public function testRefusesChangingTheConditionsOfAnActiveRuleInAnUnsafeShape(): void
    {
        $this->expectException(LocalizedException::class);

        $this->save($this->rule(
            ['is_active' => 1, 'conditions_serialized' => $this->flat('15')],
            ['rule_id' => 49, 'is_active' => 1, 'conditions_serialized' => $this->flat('12')]
        ));
    }

    public function testLetsMagentoResaveAStoredActiveRuleWithItsConditionsAsTheyWere(): void
    {
        $stored = ['rule_id' => 49, 'is_active' => 1, 'conditions_serialized' => $this->flat('12'), 'times_used' => 3];
        $resaved = str_replace('"value":"1"', '"value":1', $this->flat('12'));

        $this->save($this->rule(['is_active' => '1', 'conditions_serialized' => $resaved, 'times_used' => 4], $stored));
        $this->addToAssertionCount(1);
    }

    public function testLetsARuleThatStaysSwitchedOffThrough(): void
    {
        $this->save($this->rule(['is_active' => 0, 'conditions_serialized' => $this->flat('15')]));
        $this->addToAssertionCount(1);
    }

    private function save(AbstractModel $rule): void
    {
        (new RefuseUnsafeTierRule(new RuleShape()))->execute(new Observer(['event' => new Event(['rule' => $rule])]));
    }

    private function rule(array $saved, array $stored = []): AbstractModel
    {
        $rule = $this->getMockBuilder(AbstractModel::class)->disableOriginalConstructor()->onlyMethods([])
            ->getMock();
        foreach ($stored as $key => $value) {
            $rule->setOrigData($key, $value);
        }
        $rule->setData($stored ? $saved + ['rule_id' => $stored['rule_id']] : $saved);

        return $rule;
    }

    private function flat(string $tierIds): string
    {
        return json_encode([
            'type' => Combine::class, 'aggregator' => 'all', 'value' => '1',
            'conditions' => [['type' => Tier::class, 'attribute' => Tier::ATTRIBUTE, 'operator' => '()', 'value' => $tierIds]],
        ]);
    }
}

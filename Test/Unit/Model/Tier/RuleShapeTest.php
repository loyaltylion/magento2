<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Test\Unit\Model\Tier;

use Loyaltylion\Core\Model\Rule\Condition\Tier;
use Loyaltylion\Core\Model\Tier\RuleShape;
use Magento\SalesRule\Model\Rule\Condition\Address;
use Magento\SalesRule\Model\Rule\Condition\Combine;
use Magento\SalesRule\Model\Rule\Condition\Product;
use Magento\SalesRule\Model\Rule\Condition\Product\Found;
use PHPUnit\Framework\TestCase;

class RuleShapeTest extends TestCase
{
    public function testAcceptsTheGuardedGroupWithTheMerchantsConditionsBesideIt(): void
    {
        $this->assertNull($this->problem($this->allOf([$this->guarded()])));
        $this->assertNull($this->problem($this->allOf([$this->minSpend(), $this->guarded(), $this->found()])));
        $this->assertNull($this->problem($this->allOf([$this->anyOf([$this->neverTrue(), $this->tier()])])));
    }

    public function testIgnoresARuleWithoutTheTierCondition(): void
    {
        $this->assertNull($this->problem($this->allOf([$this->minSpend()])));
        $this->assertNull($this->problem(null));
    }

    public function testRefusesTheTierConditionWithoutTheNeverTrueLineBesideIt(): void
    {
        $this->assertNotNull($this->problem($this->allOf([$this->tier()])));
        $this->assertNotNull($this->problem($this->allOf([$this->minSpend(), $this->tier()])));
        $this->assertNotNull($this->problem($this->allOf([$this->anyOf([$this->tier(), $this->minSpend()])])));
    }

    public function testRefusesANativeConditionInsideTheGuardedGroup(): void
    {
        $this->assertNotNull($this->problem($this->anyOf([$this->allOf([$this->tier(), $this->minSpend()]), $this->neverTrue()])));
        $this->assertNotNull($this->problem($this->allOf([$this->anyOf([$this->tier(), $this->neverTrue(), $this->minSpend()])])));
        $this->assertNotNull($this->problem($this->allOf([$this->anyOf([$this->allOf([$this->tier(), $this->minSpend()]), $this->neverTrue()])])));
    }

    public function testRefusesGroupsThatInvertOrRepeat(): void
    {
        $falseGroup = $this->guarded();
        $falseGroup['value'] = '0';
        $this->assertNotNull($this->problem($this->allOf([$falseGroup])));

        $root = $this->allOf([$this->guarded()]);
        $root['value'] = null;
        $this->assertNotNull($this->problem($root));

        $this->assertNotNull($this->problem($this->allOf([$this->guarded(), $this->guarded()])));
        $this->assertNotNull($this->problem($this->anyOf([$this->guarded()])));
    }

    public function testRefusesATierConditionHiddenInANativeConditionOrAnotherSpelling(): void
    {
        $found = $this->found();
        $found['conditions'][] = $this->tier();
        $this->assertNotNull($this->problem($this->allOf([$this->guarded(), $found])));

        $tier = $this->tier();
        $tier['type'] = '\\' . strtolower(Tier::class);
        $this->assertNotNull($this->problem($this->allOf([$tier])));
    }

    public function testRefusesTheTierConditionAmongTheItemConditions(): void
    {
        $actions = json_encode([
            'type' => Product\Combine::class, 'aggregator' => 'all', 'value' => '1', 'conditions' => [$this->tier()],
        ]);

        $this->assertNotNull((new RuleShape())->problem(json_encode($this->allOf([$this->guarded()])), $actions));
    }

    private function problem(?array $conditions): ?string
    {
        $problem = (new RuleShape())->problem($conditions === null ? null : json_encode($conditions), null);

        return $problem === null ? null : (string) $problem;
    }

    private function guarded(): array
    {
        return $this->anyOf([$this->tier(), $this->neverTrue()]);
    }

    private function allOf(array $conditions): array
    {
        return ['type' => Combine::class, 'aggregator' => 'all', 'value' => '1', 'conditions' => $conditions];
    }

    private function anyOf(array $conditions): array
    {
        return ['type' => Combine::class, 'aggregator' => 'any', 'value' => '1', 'conditions' => $conditions];
    }

    private function tier(): array
    {
        return ['type' => Tier::class, 'attribute' => Tier::ATTRIBUTE, 'operator' => '()', 'value' => '12, 15'];
    }

    private function neverTrue(): array
    {
        return ['type' => Address::class, 'attribute' => 'base_subtotal', 'operator' => '<', 'value' => '0'];
    }

    private function minSpend(): array
    {
        return ['type' => Address::class, 'attribute' => 'base_subtotal', 'operator' => '>=', 'value' => '50'];
    }

    private function found(): array
    {
        return [
            'type' => Found::class, 'aggregator' => 'all', 'value' => '1',
            'conditions' => [['type' => Product::class, 'attribute' => 'sku', 'operator' => '==', 'value' => 'X']],
        ];
    }
}

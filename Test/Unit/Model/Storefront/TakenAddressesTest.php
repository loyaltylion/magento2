<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Test\Unit\Model\Storefront;

use Loyaltylion\Core\Model\Storefront\TakenAddresses;
use Magento\Cms\Model\ResourceModel\Page as CmsPages;
use Magento\Framework\App\Route\ConfigInterface as RouteConfig;
use Magento\Store\Model\Website;
use Magento\UrlRewrite\Model\UrlFinderInterface;
use Magento\UrlRewrite\Service\V1\Data\UrlRewrite;
use PHPUnit\Framework\TestCase;

class TakenAddressesTest extends TestCase
{
    public function testACmsPageOrUrlRewriteInAnyOfTheWebsitesStoreViewsTakesTheAddress(): void
    {
        $this->assertTrue($this->addresses(cmsPageIn: 3)->has($this->website([2, 3]), 'rewards'));
        $this->assertTrue($this->addresses(rewriteIn: 2)->has($this->website([2, 3]), 'rewards'));
        $this->assertFalse($this->addresses(cmsPageIn: 4, rewriteIn: 4)->has($this->website([2, 3]), 'rewards'));
    }

    public function testAModulesRouteTakesEveryAddressUnderItsFrontName(): void
    {
        $this->assertTrue($this->addresses(frontName: 'customer')->has($this->website([2]), 'customer/rewards'));
        $this->assertFalse($this->addresses(frontName: 'customer')->has($this->website([2]), 'rewards'));
    }

    private function addresses(?int $cmsPageIn = null, ?int $rewriteIn = null, ?string $frontName = null): TakenAddresses
    {
        $cmsPages = $this->createMock(CmsPages::class);
        $cmsPages->method('checkIdentifier')->willReturnCallback(
            fn (string $identifier, int $storeId) => $storeId === $cmsPageIn ? 7 : false
        );

        $urlFinder = $this->createMock(UrlFinderInterface::class);
        $urlFinder->method('findOneByData')->willReturnCallback(
            fn (array $data) => $data[UrlRewrite::STORE_ID] === $rewriteIn ? $this->createMock(UrlRewrite::class) : null
        );

        $routes = $this->createMock(RouteConfig::class);
        $routes->method('getRouteByFrontName')->willReturnCallback(
            fn (string $name) => $name === $frontName ? $name : false
        );

        return new TakenAddresses($cmsPages, $urlFinder, $routes);
    }

    private function website(array $storeIds): Website
    {
        $website = $this->createMock(Website::class);
        $website->method('getStoreIds')->willReturn($storeIds);

        return $website;
    }
}

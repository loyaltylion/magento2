<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Test\Unit\Model;

use Loyaltylion\Core\Api\Data\LoyaltyPageInterface;
use Loyaltylion\Core\Model\LoyaltyPageManagement;
use Loyaltylion\Core\Model\Storefront\TakenAddresses;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Store\Model\Website;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class LoyaltyPageManagementTest extends TestCase
{
    private const ENABLED = 'loyaltylion/storefront/loyalty_page';
    private const URL_KEY = 'loyaltylion/storefront/loyalty_page_url_key';

    /** What the storefront reads, by config path */
    private array $settings = [];
    /** Whether a saved value reaches what the storefront reads, which a file under app/etc stops */
    private bool $locked = false;
    private bool $addressTaken = false;

    private WriterInterface&MockObject $writer;
    private TypeListInterface&MockObject $caches;

    public function testTurnsThePageOnAtAFreeAddressAndEmptiesThePageCache(): void
    {
        $this->settings = [self::ENABLED => '0', self::URL_KEY => 'loyalty'];
        $this->caches->expects($this->exactly(2))->method('cleanType');

        $page = $this->management()->save(1, true, '/rewards/');

        $this->assertSame(LoyaltyPageInterface::STATUS_ON, $page->getStatus());
        $this->assertTrue($page->getEnabled());
        $this->assertSame('rewards', $page->getUrlKey());
        $this->assertSame('https://shop.example.com/rewards', $page->getUrl());
    }

    public function testLeavesThePageAsItWasWhenSomethingElseHasTheAddress(): void
    {
        $this->settings = [self::ENABLED => '0', self::URL_KEY => 'loyalty'];
        $this->addressTaken = true;
        $this->writer->expects($this->never())->method('save');

        $page = $this->management()->save(1, true, 'rewards');

        $this->assertSame(LoyaltyPageInterface::STATUS_ADDRESS_TAKEN, $page->getStatus());
        $this->assertFalse($page->getEnabled());
        $this->assertSame('loyalty', $page->getUrlKey());
    }

    public function testTheSamePageSentAgainWritesNothingAndKeepsThePageCache(): void
    {
        $this->settings = [self::ENABLED => '1', self::URL_KEY => 'rewards'];
        $this->writer->expects($this->never())->method('save');
        $this->caches->expects($this->never())->method('cleanType');

        $this->assertSame(LoyaltyPageInterface::STATUS_ON, $this->management()->save(1, true, 'rewards')->getStatus());
    }

    public function testReportsLockedWhenAFileUnderAppEtcHoldsTheSetting(): void
    {
        $this->settings = [self::ENABLED => '0', self::URL_KEY => 'loyalty'];
        $this->locked = true;

        $page = $this->management()->save(1, true, 'rewards');

        $this->assertSame(LoyaltyPageInterface::STATUS_LOCKED, $page->getStatus());
        $this->assertFalse($page->getEnabled());
    }

    public function testReadingAPageSomethingElseAnswersInPlaceOfReportsItsAddressTaken(): void
    {
        $this->settings = [self::ENABLED => '1', self::URL_KEY => 'rewards'];
        $this->addressTaken = true;

        $this->assertSame(LoyaltyPageInterface::STATUS_ADDRESS_TAKEN, $this->management()->get(1)->getStatus());

        $this->settings[self::ENABLED] = '0';

        $this->assertSame(LoyaltyPageInterface::STATUS_OFF, $this->management()->get(1)->getStatus());
    }

    protected function setUp(): void
    {
        $this->writer = $this->createMock(WriterInterface::class);
        $this->writer->method('save')->willReturnCallback(function (string $path, string $value): void {
            if (!$this->locked) {
                $this->settings[$path] = $value;
            }
        });
        $this->caches = $this->createMock(TypeListInterface::class);
    }

    private function management(): LoyaltyPageManagement
    {
        $config = $this->createMock(ReinitableConfigInterface::class);
        $config->method('getValue')->willReturnCallback(fn (string $path) => $this->settings[$path] ?? null);
        $config->method('isSetFlag')->willReturnCallback(fn (string $path) => (bool) ($this->settings[$path] ?? false));

        $store = $this->createMock(Store::class);
        $store->method('isFrontUrlSecure')->willReturn(true);
        $store->method('getBaseUrl')->willReturn('https://shop.example.com/');

        $website = $this->createMock(Website::class);
        $website->method('getId')->willReturn(1);
        $website->method('getDefaultStore')->willReturn($store);

        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getWebsite')->with(1)->willReturn($website);

        $takenAddresses = $this->createMock(TakenAddresses::class);
        $takenAddresses->method('has')->willReturnCallback(fn () => $this->addressTaken);

        return new LoyaltyPageManagement($this->writer, $config, $storeManager, $this->caches, $takenAddresses);
    }
}

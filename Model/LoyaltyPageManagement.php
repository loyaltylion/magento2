<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Model;

use Loyaltylion\Core\Api\Data\LoyaltyPageInterface;
use Loyaltylion\Core\Api\LoyaltyPageManagementInterface;
use Loyaltylion\Core\Model\Storefront\Placements;
use Loyaltylion\Core\Model\Storefront\TakenAddresses;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Store\Model\Website;

class LoyaltyPageManagement implements LoyaltyPageManagementInterface
{
    private const ENABLED_PATH = 'loyaltylion/storefront/loyalty_page';
    private const URL_KEY_PATH = 'loyaltylion/storefront/loyalty_page_url_key';
    /** Path segments of letters, digits, hyphens and underscores, as `Controller\Router` compares them */
    private const URL_KEY = '#^[A-Za-z0-9][A-Za-z0-9_-]*(/[A-Za-z0-9_-]+)*$#';

    public function __construct(
        private readonly WriterInterface $writer,
        private readonly ReinitableConfigInterface $config,
        private readonly StoreManagerInterface $storeManager,
        private readonly TypeListInterface $caches,
        private readonly TakenAddresses $takenAddresses
    ) {
    }

    public function save(int $websiteId, bool $enabled, string $urlKey): LoyaltyPageInterface
    {
        $website = $this->website($websiteId);
        $key = trim($urlKey, "/ \t\n\r");
        if (!preg_match(self::URL_KEY, $key)) {
            throw new InputException(__('"%1" can\'t be a page\'s address.', $urlKey));
        }

        if ($enabled && $this->takenAddresses->has($website, $key)) {
            return $this->page($website, LoyaltyPageInterface::STATUS_ADDRESS_TAKEN);
        }

        $wanted = [$enabled, $key];
        // Sending the same page again, as Luna does on every save, must not
        // empty the store's page cache.
        if ($this->current($website) !== $wanted) {
            $id = (int) $website->getId();
            $this->writer->save(self::ENABLED_PATH, $enabled ? '1' : '0', ScopeInterface::SCOPE_WEBSITES, $id);
            $this->writer->save(self::URL_KEY_PATH, $key, ScopeInterface::SCOPE_WEBSITES, $id);

            // Cached pages carry the menu link and the page itself at the old address.
            $this->caches->cleanType('config');
            $this->caches->cleanType('full_page');
            $this->storeManager->reinitStores();
            $this->config->reinit();

            // A value set in app/etc/env.php or config.php wins over the one just saved.
            if ($this->current($website) !== $wanted) {
                return $this->page($website, LoyaltyPageInterface::STATUS_LOCKED);
            }
        }

        return $this->page($website, $enabled ? LoyaltyPageInterface::STATUS_ON : LoyaltyPageInterface::STATUS_OFF);
    }

    public function get(int $websiteId): LoyaltyPageInterface
    {
        $website = $this->website($websiteId);
        [$enabled, $key] = $this->current($website);

        if (!$enabled) {
            return $this->page($website, LoyaltyPageInterface::STATUS_OFF);
        }

        return $this->page(
            $website,
            $this->takenAddresses->has($website, $key)
                ? LoyaltyPageInterface::STATUS_ADDRESS_TAKEN
                : LoyaltyPageInterface::STATUS_ON
        );
    }

    private function website(int $websiteId): Website
    {
        // Website 0 is Magento's admin, which has no storefront.
        if ($websiteId === 0) {
            throw new NoSuchEntityException(__('The website that was requested does not exist.'));
        }

        // Throws for a website this store doesn't have, which answers 404.
        /** @var Website $website */
        $website = $this->storeManager->getWebsite($websiteId);

        return $website;
    }

    /**
     * Whether the page is on, and its address, as the storefront reads them.
     *
     * @return array{0: bool, 1: string}
     */
    private function current(Website $website): array
    {
        $id = (int) $website->getId();
        $key = trim((string) $this->config->getValue(self::URL_KEY_PATH, ScopeInterface::SCOPE_WEBSITES, $id), '/ ');

        return [
            $this->config->isSetFlag(self::ENABLED_PATH, ScopeInterface::SCOPE_WEBSITES, $id),
            $key === '' ? Placements::DEFAULT_URL_KEY : $key,
        ];
    }

    private function page(Website $website, string $status): LoyaltyPageInterface
    {
        [$enabled, $key] = $this->current($website);
        $store = $website->getDefaultStore();
        if ($store === null) {
            throw new NoSuchEntityException(__('The website has no store view.'));
        }

        return new LoyaltyPage(
            $enabled,
            $key,
            $store->getBaseUrl(UrlInterface::URL_TYPE_LINK, $store->isFrontUrlSecure()) . $key,
            $status
        );
    }
}
